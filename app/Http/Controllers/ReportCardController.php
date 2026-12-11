<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\ReportCard;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Support\FormOptions;
use App\Support\Reports\MonthlyReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Monthly report cards (K-025, K-086–K-089): drafts built live from the
 * LMS data, a note and next-month target from the teacher, finalized by the
 * head (content frozen), then sent to the guardian as a signed link.
 */
class ReportCardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_if($user->student === null, 403);

            return Inertia::render('report-cards/student', [
                'reports' => $user->student->reportCards()
                    ->where('status', '!=', 'draf')
                    ->get()
                    ->map(fn (ReportCard $card) => [
                        'id' => $card->id,
                        'period' => MonthlyReport::label($card->period),
                        'classroom' => $card->data['student']['classroom'] ?? null,
                        'attendance' => $card->data['attendance']['rate'] ?? null,
                        'finalizedAt' => $card->finalized_at?->translatedFormat('j M Y'),
                    ]),
            ]);
        }

        $classrooms = FormOptions::openClassrooms();
        $classroomId = $request->validate(['kelas' => ['nullable', 'integer']])['kelas'] ?? ($classrooms[0]['value'] ?? null);
        $classroom = $classroomId ? Classroom::query()->with('batch')->find($classroomId) : null;
        $periods = $classroom ? MonthlyReport::periods($classroom) : [];
        $period = $this->period($request->query('bulan'), $periods);

        $rows = collect();

        if ($classroom && $period) {
            $cards = ReportCard::query()
                ->with('finalizer:id,name')
                ->where('classroom_id', $classroom->id)
                ->whereDate('period', $period->toDateString())
                ->get()
                ->keyBy('student_id');

            $rows = $this->roster($classroom, $period)->map(function (Student $student) use ($cards) {
                /** @var ReportCard|null $card */
                $card = $cards[$student->id] ?? null;

                return [
                    'studentId' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'card' => $card ? [
                        'id' => $card->id,
                        'status' => $card->status,
                        'hasNote' => filled($card->teacher_note) && filled($card->next_target),
                        'finalizedAt' => $card->finalized_at?->translatedFormat('j M'),
                        'finalizedBy' => $card->finalizer?->name,
                        'sentAt' => $card->sent_at?->translatedFormat('j M'),
                        'viewedAt' => $card->viewed_at?->translatedFormat('j M H:i'),
                        'share' => $card->status === 'draf' ? null : $this->share($card, $student),
                    ] : null,
                ];
            })->values();
        }

        return Inertia::render('report-cards/index', [
            'classrooms' => $classrooms,
            'classroomId' => $classroom ? (string) $classroom->id : null,
            'classroomName' => $classroom?->name,
            'periods' => $periods,
            'period' => $period?->format('Y-m'),
            'periodLabel' => $period ? MonthlyReport::label($period) : null,
            'rows' => $rows,
            'can' => [
                'write' => $user->hasRole(UserRole::Pimpinan, UserRole::Admin, UserRole::Guru),
                'finalize' => $user->hasRole(UserRole::Pimpinan),
            ],
        ]);
    }

    /**
     * Create the missing drafts for every student of the class in that month.
     */
    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'period' => ['required', 'date_format:Y-m'],
        ]);

        $classroom = Classroom::query()->with('batch')->findOrFail($data['classroom_id']);
        $period = $this->period($data['period'], MonthlyReport::periods($classroom));

        if (! $period) {
            throw ValidationException::withMessages(['period' => 'Bulan di luar masa pelatihan kelas ini.']);
        }

        $created = 0;

        foreach ($this->roster($classroom, $period) as $student) {
            $card = ReportCard::query()->firstOrCreate(
                ['student_id' => $student->id, 'period' => $period->toDateString()],
                [
                    'enrollment_id' => $student->getAttribute('enrollment_id'),
                    'classroom_id' => $classroom->id,
                    'status' => 'draf',
                ],
            );

            $created += (int) $card->wasRecentlyCreated;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $created > 0
            ? "{$created} draf rapor {$classroom->name} ".MonthlyReport::label($period).' dibuat.'
            : 'Semua siswa sudah punya rapor bulan ini.']);

        return to_route('report-cards.index', ['kelas' => $classroom->id, 'bulan' => $period->format('Y-m')]);
    }

    public function show(Request $request, ReportCard $reportCard): Response
    {
        $user = $request->user();
        $this->authorizeView($user, $reportCard);
        $reportCard->load(['student.guardians', 'classroom.batch', 'finalizer:id,name']);

        AuditLog::record('report_card.viewed', $reportCard);

        $isStaff = ! $user->hasRole(UserRole::Siswa);
        $siblings = $isStaff ? ReportCard::query()
            ->join('students', 'students.id', '=', 'report_cards.student_id')
            ->where('report_cards.classroom_id', $reportCard->classroom_id)
            ->whereDate('report_cards.period', $reportCard->period->toDateString())
            ->orderBy('students.full_name')
            ->pluck('report_cards.id')
            ->values() : collect();
        $position = $siblings->search($reportCard->id);

        return Inertia::render('report-cards/show', [
            'institution' => $this->institution(),
            'card' => $this->card($reportCard),
            'report' => $this->content($reportCard),
            'share' => $isStaff && $reportCard->status !== 'draf' ? $this->share($reportCard, $reportCard->student) : null,
            'nav' => $isStaff ? [
                'prev' => $position > 0 ? $siblings[$position - 1] : null,
                'next' => $position !== false && $position < $siblings->count() - 1 ? $siblings[$position + 1] : null,
                'position' => $position === false ? null : $position + 1,
                'total' => $siblings->count(),
            ] : null,
            'can' => [
                'write' => $reportCard->status === 'draf' && $user->hasRole(UserRole::Pimpinan, UserRole::Admin, UserRole::Guru),
                'finalize' => $reportCard->status === 'draf' && $user->hasRole(UserRole::Pimpinan),
                'reopen' => $reportCard->status !== 'draf' && $user->hasRole(UserRole::Pimpinan),
            ],
        ]);
    }

    public function update(Request $request, ReportCard $reportCard): RedirectResponse
    {
        $this->ensureDraft($reportCard);

        $data = $request->validate([
            'teacher_note' => ['nullable', 'string', 'max:2000'],
            'next_target' => ['nullable', 'string', 'max:1000'],
            'next' => ['nullable', 'integer'],
        ], [], ['teacher_note' => 'catatan guru', 'next_target' => 'target bulan depan']);

        $reportCard->update([
            'teacher_note' => $data['teacher_note'] ?? null,
            'next_target' => $data['next_target'] ?? null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catatan rapor '.$reportCard->student->full_name.' disimpan.']);

        $next = isset($data['next']) ? ReportCard::query()->whereKey($data['next'])->where('classroom_id', $reportCard->classroom_id)->value('id') : null;

        return to_route('report-cards.show', $next ?? $reportCard->id);
    }

    /**
     * Freeze the content as it is now (K-025). Requires the teacher's note
     * and next-month target.
     */
    public function finalize(Request $request, ReportCard $reportCard): RedirectResponse
    {
        $this->ensureDraft($reportCard);

        if (blank($reportCard->teacher_note) || blank($reportCard->next_target)) {
            throw ValidationException::withMessages(['teacher_note' => 'Isi catatan guru dan target bulan depan sebelum rapor difinalkan.']);
        }

        $this->freeze($reportCard, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rapor '.$reportCard->student->full_name.' difinalkan. Isinya kini tidak berubah.']);

        return to_route('report-cards.show', $reportCard->id);
    }

    /**
     * Finalize every draft of the class and month that has a note and a target.
     */
    public function finalizeClass(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'period' => ['required', 'date_format:Y-m'],
        ]);

        $period = CarbonImmutable::createFromFormat('!Y-m', $data['period']);
        $drafts = ReportCard::query()
            ->with('student', 'classroom.batch', 'classroom.homeroomTeacher:id,name')
            ->where('classroom_id', $data['classroom_id'])
            ->whereDate('period', $period->toDateString())
            ->where('status', 'draf')
            ->get();

        $ready = $drafts->filter(fn (ReportCard $card) => filled($card->teacher_note) && filled($card->next_target));
        $ready->each(fn (ReportCard $card) => $this->freeze($card, $request->user()));
        $skipped = $drafts->count() - $ready->count();

        Inertia::flash('toast', [
            'type' => $skipped > 0 ? 'warning' : 'success',
            'message' => "{$ready->count()} rapor difinalkan.".($skipped > 0 ? " {$skipped} belum punya catatan guru atau target, jadi dilewati." : ''),
        ]);

        return to_route('report-cards.index', ['kelas' => $data['classroom_id'], 'bulan' => $data['period']]);
    }

    /**
     * Back to draft for a correction (head only). The link already sent shows
     * "being revised" until the report is finalized again.
     */
    public function reopen(Request $request, ReportCard $reportCard): RedirectResponse
    {
        abort_if($reportCard->status === 'draf', 422);

        $reportCard->update(['status' => 'draf', 'data' => null, 'finalized_by' => null, 'finalized_at' => null]);
        AuditLog::record('report_card.reopened', $reportCard);

        Inertia::flash('toast', ['type' => 'warning', 'message' => 'Rapor dibuka lagi sebagai draf. Finalkan ulang setelah diperbaiki.']);

        return to_route('report-cards.show', $reportCard->id);
    }

    /**
     * Mark as sent when staff open the WhatsApp message (K-034: sent by hand).
     */
    public function markSent(Request $request, ReportCard $reportCard): RedirectResponse
    {
        abort_if($reportCard->status === 'draf', 422);

        $reportCard->update(['status' => 'terkirim', 'sent_at' => now()]);
        AuditLog::record('report_card.sent', $reportCard);

        return back();
    }

    public function print(Request $request, ReportCard $reportCard): Response
    {
        $this->authorizeView($request->user(), $reportCard);
        $reportCard->load(['student', 'classroom.batch', 'finalizer:id,name']);

        return $this->printPage($reportCard, false);
    }

    /**
     * The guardian's view: a signed link, no login (K-088).
     */
    public function guardian(Request $request, ReportCard $reportCard): Response
    {
        $reportCard->load(['student', 'classroom.batch', 'finalizer:id,name']);

        if ($reportCard->status !== 'draf') {
            if ($reportCard->viewed_at === null) {
                $reportCard->update(['viewed_at' => now()]);
            }

            AuditLog::record('report_card.guardian_viewed', $reportCard);
        }

        return $this->printPage($reportCard, true);
    }

    private function printPage(ReportCard $reportCard, bool $guardian): Response
    {
        return Inertia::render('report-cards/print', [
            'institution' => $this->institution(),
            'card' => $this->card($reportCard),
            'report' => $guardian && $reportCard->status === 'draf' ? null : $this->content($reportCard),
            'guardian' => $guardian,
        ]);
    }

    /**
     * @return array{name: string, legalName: mixed, address: mixed, license: mixed}
     */
    private function institution(): array
    {
        return [
            'name' => (string) Setting::get('institution.name', 'LPK Saitama'),
            'legalName' => Setting::get('institution.legal_name'),
            'address' => Setting::get('institution.address'),
            'license' => Setting::get('institution.license'),
        ];
    }

    private function freeze(ReportCard $reportCard, User $by): void
    {
        $reportCard->update([
            'status' => 'final',
            'data' => MonthlyReport::build($reportCard->student, $reportCard->period, $reportCard->classroom),
            'finalized_by' => $by->id,
            'finalized_at' => now(),
        ]);

        AuditLog::record('report_card.finalized', $reportCard);
    }

    /**
     * @return array<string, mixed>
     */
    private function content(ReportCard $reportCard): array
    {
        return $reportCard->status === 'draf' || $reportCard->data === null
            ? MonthlyReport::build($reportCard->student, $reportCard->period, $reportCard->classroom)
            : $reportCard->data;
    }

    /**
     * @return array<string, mixed>
     */
    private function card(ReportCard $reportCard): array
    {
        return [
            'id' => $reportCard->id,
            'status' => $reportCard->status,
            'studentId' => $reportCard->student_id,
            'studentName' => $reportCard->student->full_name,
            'classroomId' => $reportCard->classroom_id,
            'classroom' => $reportCard->classroom?->name,
            'period' => $reportCard->period->format('Y-m'),
            'periodLabel' => MonthlyReport::label($reportCard->period),
            'teacherNote' => $reportCard->teacher_note,
            'nextTarget' => $reportCard->next_target,
            'finalizedBy' => $reportCard->finalizer?->name,
            'finalizedAt' => $reportCard->finalized_at?->translatedFormat('j F Y'),
            'sentAt' => $reportCard->sent_at?->translatedFormat('j M Y H:i'),
            'viewedAt' => $reportCard->viewed_at?->translatedFormat('j M Y H:i'),
        ];
    }

    /**
     * Signed guardian link and a ready WhatsApp message (K-034, K-088).
     *
     * @return array{url: string, expires: string, whatsapp: string, guardian: string|null, phone: string|null}
     */
    private function share(ReportCard $reportCard, Student $student): array
    {
        $days = (int) config('lms.report_link_days', 90);
        $expires = now()->addDays($days);
        $url = URL::temporarySignedRoute('report-cards.guardian', $expires, ['reportCard' => $reportCard->id]);

        /** @var Guardian|null $guardian */
        $guardian = $student->guardians->sortByDesc('is_primary')->first(fn (Guardian $guardian) => filled($guardian->phone))
            ?? $student->guardians->sortByDesc('is_primary')->first();
        $phone = self::waNumber($guardian?->phone);
        $institution = (string) Setting::get('institution.name', 'LPK Saitama');

        $message = implode("\n", [
            'Yth. Bapak/Ibu '.($guardian?->name ?? 'wali siswa').',',
            '',
            "Berikut rapor bulanan {$student->full_name} (NIS {$student->nis}) di {$institution} untuk bulan ".MonthlyReport::label($reportCard->period).'.',
            'Silakan buka tautan ini (berlaku sampai '.$expires->translatedFormat('j F Y').'):',
            $url,
            '',
            'Terima kasih.',
        ]);

        return [
            'url' => $url,
            'expires' => $expires->translatedFormat('j F Y'),
            'whatsapp' => 'https://wa.me/'.($phone ?? '').'?text='.rawurlencode($message),
            'guardian' => $guardian?->name,
            'phone' => $guardian?->phone,
        ];
    }

    /**
     * Indonesian number in the international form wa.me expects (62…).
     */
    public static function waNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '62') => $digits,
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };
    }

    /**
     * Students enrolled in the class at any point of the month, with the
     * enrollment id on each.
     *
     * @return Collection<int, Student>
     */
    private function roster(Classroom $classroom, CarbonImmutable $period): Collection
    {
        $enrollments = Enrollment::query()
            ->where('classroom_id', $classroom->id)
            ->whereDate('enrolled_on', '<=', $period->endOfMonth()->toDateString())
            ->where(fn (Builder $query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $period->toDateString()))
            ->pluck('id', 'student_id');

        return Student::query()
            ->whereIn('id', $enrollments->keys())
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name'])
            ->each(fn (Student $student) => $student->setAttribute('enrollment_id', $enrollments[$student->id]));
    }

    /**
     * @param  list<array{value: string, label: string}>  $periods
     */
    private function period(?string $value, array $periods): ?CarbonImmutable
    {
        $allowed = array_column($periods, 'value');
        $value = in_array($value, $allowed, true) ? $value : MonthlyReport::defaultPeriod($periods);

        return $value ? CarbonImmutable::createFromFormat('!Y-m', $value) : null;
    }

    private function authorizeView(User $user, ReportCard $reportCard): void
    {
        if ($user->hasRole(UserRole::Siswa)) {
            abort_unless($user->student?->id === $reportCard->student_id && $reportCard->status !== 'draf', 403);
        }
    }

    private function ensureDraft(ReportCard $reportCard): void
    {
        if ($reportCard->status !== 'draf') {
            throw ValidationException::withMessages(['teacher_note' => 'Rapor sudah final. Minta pimpinan membukanya lagi untuk revisi.']);
        }
    }
}
