<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\DisciplineRecord;
use App\Models\DisciplineRule;
use App\Models\Student;
use App\Models\User;
use App\Models\WarningLetter;
use App\Support\Attendance\Roster;
use App\Support\Discipline\DisciplineLedger;
use App\Support\FormOptions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Discipline points and warning letters (K-026, K-082–K-085). Teachers and
 * the dorm supervisor record from the catalog; crossing a threshold
 * proposes an SP that the head of the LPK approves.
 */
class DisciplineController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_if($user->student === null, 403);

            return $this->studentPage($user->student, false);
        }

        $filters = $request->validate([
            'kelas' => ['nullable', 'string', 'max:20'],
            'tab' => ['nullable', Rule::in(['saldo', 'sp', 'catatan'])],
        ]);

        $start = DisciplineLedger::startPoints();
        $students = $this->students($user)
            ->with(['currentEnrollment.classroom:id,name', 'warningLetters'])
            ->withSum('disciplineRecords as points_delta', 'points')
            ->withMax('disciplineRecords as last_record_on', 'occurred_on')
            ->get();

        $visibleIds = $students->pluck('id');
        $byClass = $filters['kelas'] ?? '';

        $rows = $students
            ->filter(fn (Student $student) => match ($byClass) {
                '' => true,
                'asrama' => $student->lives_in_dorm,
                default => (string) $student->currentEnrollment?->classroom_id === $byClass,
            })
            ->map(function (Student $student) use ($start) {
                $points = $start + (int) $student->points_delta;

                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'classroom' => $student->currentEnrollment?->classroom?->name,
                    'classroomId' => $student->currentEnrollment?->classroom_id,
                    'livesInDorm' => $student->lives_in_dorm,
                    'points' => $points,
                    'standing' => DisciplineLedger::standing($points),
                    'lastRecord' => $student->last_record_on ? CarbonImmutable::parse($student->last_record_on)->translatedFormat('j M') : null,
                    'letters' => $student->warningLetters
                        ->where('status', '!=', 'ditolak')
                        ->map(fn (WarningLetter $letter) => ['level' => $letter->level, 'status' => $letter->status])
                        ->values(),
                ];
            })
            ->sortBy([['points', 'asc'], ['name', 'asc']])
            ->values();

        $letters = WarningLetter::query()
            ->with(['student:id,nis,full_name', 'student.currentEnrollment.classroom:id,name', 'proposer:id,name', 'approver:id,name'])
            ->whereIn('student_id', $visibleIds)
            ->orderByRaw("case when status = 'diajukan' then 0 else 1 end")
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        $records = DisciplineRecord::query()
            ->with(['student:id,nis,full_name', 'rule:id,name,type', 'recorder:id,name'])
            ->whereIn('student_id', $visibleIds)
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        return Inertia::render('discipline/index', [
            'filters' => ['kelas' => $byClass, 'tab' => $filters['tab'] ?? 'saldo'],
            'students' => $rows,
            'letters' => $letters->map(fn (WarningLetter $letter) => $this->letter($letter))->values(),
            'records' => $records->map(fn (DisciplineRecord $record) => [
                'id' => $record->id,
                'date' => $record->occurred_on->translatedFormat('j M Y'),
                'studentId' => $record->student_id,
                'student' => $record->student->full_name,
                'nis' => $record->student->nis,
                'rule' => $record->rule->name,
                'type' => $record->rule->type,
                'points' => $record->points,
                'note' => $record->note,
                'recorder' => $record->recorder?->name,
                'canDelete' => $this->canDelete($user, $record),
            ])->values(),
            'summary' => [
                'start' => $start,
                'thresholds' => DisciplineLedger::thresholds(),
                'atThreshold' => $rows->whereNotNull('standing.level')->count(),
                'pending' => $letters->where('status', 'diajukan')->count(),
                'students' => $rows->count(),
            ],
            'options' => [
                'classrooms' => FormOptions::openClassrooms(),
                'rules' => $this->ruleOptions($user),
                'students' => $students->sortBy('full_name')->map(fn (Student $student) => [
                    'value' => (string) $student->id,
                    'points' => $start + (int) $student->points_delta,
                    'label' => $student->full_name,
                    'nis' => $student->nis,
                    'classroomId' => $student->currentEnrollment?->classroom_id,
                    'classroom' => $student->currentEnrollment?->classroom?->name,
                    'livesInDorm' => $student->lives_in_dorm,
                ])->values(),
                'today' => now()->toDateString(),
            ],
            'can' => [
                'decide' => $user->hasRole(UserRole::Pimpinan),
                'manageCatalog' => $user->hasRole(UserRole::Pimpinan, UserRole::Admin),
                'dormOnly' => $user->hasRole(UserRole::PembimbingAsrama),
            ],
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        abort_if($request->user()->hasRole(UserRole::PembimbingAsrama) && ! $student->lives_in_dorm, 403);

        return $this->studentPage($student, true);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'discipline_rule_id' => ['required', Rule::exists('discipline_rules', 'id')->where('is_active', true)],
            'student_ids' => ['required', 'array', 'min:1', 'max:60'],
            'student_ids.*' => ['integer'],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa.',
            'occurred_on.before_or_equal' => 'Tanggal kejadian tidak boleh setelah hari ini.',
        ], ['discipline_rule_id' => 'jenis catatan', 'occurred_on' => 'tanggal']);

        $rule = DisciplineRule::query()->findOrFail($data['discipline_rule_id']);
        abort_unless(in_array($rule->applies_to, DisciplineLedger::scopesFor($user), true), 403);

        $students = $this->students($user)->whereIn('id', $data['student_ids'])->get();
        abort_if($students->count() !== count(array_unique($data['student_ids'])), 403);

        $proposals = DB::transaction(function () use ($students, $rule, $data, $user) {
            $proposals = [];

            foreach ($students as $student) {
                $student->disciplineRecords()->create([
                    'discipline_rule_id' => $rule->id,
                    'occurred_on' => $data['occurred_on'],
                    'points' => $rule->points,
                    'note' => $data['note'] ?? null,
                    'recorded_by' => $user->id,
                ]);
                AuditLog::record('discipline.recorded', $student, [
                    'rule' => $rule->name,
                    'points' => $rule->points,
                    'date' => $data['occurred_on'],
                ]);

                if ($letter = DisciplineLedger::propose($student, $user)) {
                    $proposals[] = $student->full_name.' ('.$letter->level.')';
                }
            }

            return $proposals;
        });

        $points = ($rule->points > 0 ? '+' : '−').abs($rule->points);
        $message = "{$rule->name} dicatat untuk {$students->count()} siswa ({$points} poin).";

        if ($proposals !== []) {
            $message .= ' Usulan SP dibuat untuk '.implode(', ', $proposals).', menunggu persetujuan pimpinan.';
        }

        Inertia::flash('toast', ['type' => $proposals !== [] ? 'warning' : 'success', 'message' => $message]);

        return back();
    }

    public function destroy(Request $request, DisciplineRecord $record): RedirectResponse
    {
        abort_unless($this->canDelete($request->user(), $record), 403);

        AuditLog::record('discipline.record_deleted', $record->student, [
            'rule' => $record->rule->name,
            'points' => $record->points,
            'occurred_on' => $record->occurred_on->toDateString(),
        ]);

        $record->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catatan poin dihapus.']);

        return back();
    }

    private function studentPage(Student $student, bool $isStaff): Response
    {
        $start = DisciplineLedger::startPoints();
        $student->loadMissing(['currentEnrollment.classroom:id,name', 'currentEnrollment.batch']);

        // The relation lists newest first; the balance is summed oldest first.
        $records = $student->disciplineRecords()
            ->with(['rule:id,name,type', 'recorder:id,name'])
            ->reorder('occurred_on')
            ->orderBy('id')
            ->get();

        $balance = $start;
        $timeline = [];
        $points = [['date' => 'Awal', 'value' => $start]];

        foreach ($records as $record) {
            $balance += $record->points;
            $timeline[] = [
                'id' => $record->id,
                'date' => $record->occurred_on->translatedFormat('j M Y'),
                'rule' => $record->rule->name,
                'type' => $record->rule->type,
                'points' => $record->points,
                'balance' => $balance,
                'note' => $record->note,
                'recorder' => $record->recorder?->name,
            ];
            $label = $record->occurred_on->translatedFormat('j M');

            // One point per day: the balance at the end of that day.
            if (end($points)['date'] === $label) {
                $points[array_key_last($points)]['value'] = $balance;
            } else {
                $points[] = ['date' => $label, 'value' => $balance];
            }
        }

        return Inertia::render('discipline/show', [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'classroom' => $student->currentEnrollment?->classroom?->name,
                'batch' => $student->currentEnrollment?->batch->displayName(),
                'livesInDorm' => $student->lives_in_dorm,
            ],
            'isStaff' => $isStaff,
            'start' => $start,
            'points' => $balance,
            'standing' => DisciplineLedger::standing($balance),
            'thresholds' => DisciplineLedger::thresholds(),
            'chart' => $points,
            'timeline' => array_reverse($timeline),
            'letters' => $student->warningLetters()
                ->with(['proposer:id,name', 'approver:id,name', 'student:id,nis,full_name', 'student.currentEnrollment.classroom:id,name'])
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (WarningLetter $letter) => $this->letter($letter))
                ->values(),
            // Staff can record for this student straight from the page.
            'options' => $isStaff ? [
                'rules' => $this->ruleOptions(request()->user()),
                'student' => [
                    'value' => (string) $student->id,
                    'label' => $student->full_name,
                    'nis' => $student->nis,
                    'points' => $balance,
                    'classroomId' => $student->currentEnrollment?->classroom_id,
                    'classroom' => $student->currentEnrollment?->classroom?->name,
                    'livesInDorm' => $student->lives_in_dorm,
                ],
                'today' => now()->toDateString(),
            ] : null,
            'can' => [
                'decide' => request()->user()->hasRole(UserRole::Pimpinan),
                'print' => $isStaff,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function letter(WarningLetter $letter): array
    {
        return [
            'id' => $letter->id,
            'studentId' => $letter->student_id,
            'student' => $letter->student->full_name,
            'nis' => $letter->student->nis,
            'classroom' => $letter->student->currentEnrollment?->classroom?->name,
            'level' => $letter->level,
            'points' => $letter->points_at_issue,
            'reason' => $letter->reason,
            'status' => $letter->status,
            'statusLabel' => match ($letter->status) {
                'diajukan' => 'Menunggu persetujuan',
                'disetujui' => 'Disetujui',
                default => 'Ditolak',
            },
            'proposedBy' => $letter->proposer?->name ?? 'Sistem',
            'proposedAt' => $letter->created_at?->translatedFormat('j M Y'),
            'decidedBy' => $letter->approver?->name,
            'decidedAt' => $letter->decided_at?->translatedFormat('j M Y'),
            'decisionNote' => $letter->decision_note,
            'issuedOn' => $letter->issued_on?->translatedFormat('j F Y'),
        ];
    }

    /**
     * Students still in training. The dorm supervisor sees dorm residents only.
     *
     * @return Builder<Student>
     */
    private function students(User $user): Builder
    {
        return Student::query()
            ->whereIn('lifecycle_status', Roster::STUDYING)
            ->whereHas('enrollments', fn (Builder $query) => $query->where('status', 'aktif'))
            ->when($user->hasRole(UserRole::PembimbingAsrama), fn (Builder $query) => $query->where('lives_in_dorm', true));
    }

    /**
     * @return list<array{value: string, label: string, type: string, points: int, appliesTo: string, severity: string|null}>
     */
    private function ruleOptions(User $user): array
    {
        return DisciplineRule::query()
            ->where('is_active', true)
            ->whereIn('applies_to', DisciplineLedger::scopesFor($user))
            ->orderBy('type')
            ->orderBy('points')
            ->get()
            ->map(fn (DisciplineRule $rule) => [
                'value' => (string) $rule->id,
                'label' => $rule->name,
                'type' => $rule->type,
                'points' => $rule->points,
                'appliesTo' => $rule->applies_to,
                'severity' => $rule->severity,
            ])
            ->all();
    }

    private function canDelete(User $user, DisciplineRecord $record): bool
    {
        return $user->hasRole(UserRole::Pimpinan, UserRole::Admin) || $record->recorded_by === $user->id;
    }
}
