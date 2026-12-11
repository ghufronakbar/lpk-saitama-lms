<?php

namespace App\Http\Controllers;

use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\User;
use App\Support\FormOptions;
use App\Support\Schedule\SessionGenerator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Weekly schedule per class (and the shared dorm sessions), plus session
 * generation from schedule templates (K-030).
 */
class ScheduleController extends Controller
{
    public const DORM = 'asrama';

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'kelas' => ['nullable', 'string', 'max:20'],
            'minggu' => ['nullable', 'date'],
        ]);

        $weekStart = CarbonImmutable::parse($filters['minggu'] ?? now())->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
        $weekEnd = $weekStart->addDays(6);

        [$choices, $selected, $includeDorm] = $this->scope($user, $filters['kelas'] ?? null);

        $sessions = ClassSession::query()
            ->with(['classroom', 'unit:id,title', 'teacher:id,name', 'slot:id,is_tentative'])
            ->withCount('attendances')
            ->onDates($weekStart, $weekEnd)
            ->where(function ($query) use ($selected, $includeDorm) {
                $query->whereRaw('1 = 0')
                    ->when($selected instanceof Classroom, fn ($q) => $q->orWhere('classroom_id', $selected->id))
                    ->when($includeDorm, fn ($q) => $q->orWhere(fn ($dorm) => $dorm->whereNull('classroom_id')->where('audience', 'asrama')));
            })
            ->orderBy('starts_at')
            ->get();

        $days = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $sessions, $user) {
            $date = $weekStart->addDays($offset);
            $daySessions = $sessions->filter(fn (ClassSession $session) => $session->session_date->isSameDay($date))->values();

            return [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('l'),
                'dateLabel' => $date->translatedFormat('j M'),
                'isToday' => $date->isToday(),
                'sessions' => $daySessions->map(fn (ClassSession $session) => $this->sessionRow($session, $user)),
            ];
        });

        $canManage = $user->isManagement();
        $canAddSession = $canManage || $user->hasRole(UserRole::Guru, UserRole::PembimbingAsrama);

        return Inertia::render('schedule/index', [
            'week' => [
                'start' => $weekStart->toDateString(),
                'label' => $weekStart->translatedFormat('j M').' – '.$weekEnd->translatedFormat('j M Y'),
                'previous' => $weekStart->subWeek()->toDateString(),
                'next' => $weekStart->addWeek()->toDateString(),
                'isCurrent' => now()->between($weekStart, $weekEnd->endOfDay()),
            ],
            'choices' => $choices,
            'selected' => $selected instanceof Classroom ? (string) $selected->id : ($includeDorm ? self::DORM : null),
            'classroom' => $selected instanceof Classroom ? [
                'id' => $selected->id,
                'name' => $selected->name,
                'batch' => $selected->batch->displayName(),
                'batchId' => $selected->batch_id,
                'shift' => FormOptions::SHIFTS[$selected->shift] ?? $selected->shift,
                'teacher' => $selected->homeroomTeacher?->name,
                'template' => $selected->scheduleTemplate?->name,
                'period' => $selected->batch->starts_on->translatedFormat('j M Y').' – '.$selected->batch->planned_end_on?->translatedFormat('j M Y'),
            ] : null,
            'days' => $days,
            'summary' => [
                'sessions' => $sessions->where('status', '!=', 'batal')->count(),
                'hours' => round($sessions->where('status', '!=', 'batal')->sum(fn (ClassSession $session) => $session->durationMinutes()) / 60, 1),
                'cancelled' => $sessions->where('status', 'batal')->count(),
            ],
            'can' => [
                'manage' => $canManage,
                'addSession' => $canAddSession,
            ],
            'options' => $canAddSession ? [
                'sessionTypes' => SessionType::options(),
                'leads' => FormOptions::sessionLeads(),
                'units' => FormOptions::units(),
                'classrooms' => FormOptions::openClassrooms(),
            ] : null,
        ]);
    }

    public function generate(Request $request, SessionGenerator $generator): RedirectResponse
    {
        $data = $request->validate([
            'classroom_ids' => ['required', 'array', 'min:1'],
            'classroom_ids.*' => ['integer', 'exists:classrooms,id'],
            'from' => ['required', 'date'],
            'until' => ['required', 'date', 'after_or_equal:from'],
        ], [
            'classroom_ids.required' => 'Pilih minimal satu kelas.',
        ], [
            'from' => 'tanggal mulai',
            'until' => 'tanggal akhir',
        ]);

        $from = CarbonImmutable::parse($data['from'])->startOfDay();
        $until = CarbonImmutable::parse($data['until'])->startOfDay();

        if ($from->diffInDays($until) > SessionGenerator::MAX_DAYS) {
            return back()->withErrors(['until' => 'Rentang maksimal '.SessionGenerator::MAX_DAYS.' hari sekali generate.']);
        }

        $classrooms = Classroom::query()->whereIn('id', $data['classroom_ids'])->get();
        $withoutTemplate = $classrooms->whereNull('schedule_template_id')->pluck('name');
        $result = $generator->generate($classrooms, $from, $until);

        $message = SessionGenerator::describe($result).'.';

        if ($withoutTemplate->isNotEmpty()) {
            $message .= ' Kelas tanpa template dilewati: '.$withoutTemplate->implode(', ').'.';
        }

        Inertia::flash('toast', ['type' => $result['created'] + $result['dorm'] > 0 ? 'success' : 'info', 'message' => $message]);

        return back();
    }

    /**
     * Which classrooms the user may look at, the selected one, and whether
     * shared dorm sessions are shown.
     *
     * @return array{0: list<array{value: string, label: string}>, 1: Classroom|null, 2: bool}
     */
    private function scope(User $user, ?string $requested): array
    {
        if ($user->hasRole(UserRole::Siswa)) {
            $student = $user->student()->with('currentEnrollment.classroom.batch')->first();
            $classroom = $student?->currentEnrollment?->classroom;
            $choices = $classroom ? [['value' => (string) $classroom->id, 'label' => 'Kelas '.$classroom->name]] : [];

            return [$choices, $classroom?->load(['homeroomTeacher', 'scheduleTemplate']), (bool) $student?->lives_in_dorm];
        }

        $choices = FormOptions::openClassrooms();
        $choices[] = ['value' => self::DORM, 'label' => 'Asrama (jisshujikan)'];

        if ($requested === self::DORM || ($requested === null && $user->hasRole(UserRole::PembimbingAsrama))) {
            return [$this->plain($choices), null, true];
        }

        $ids = collect($choices)->pluck('value')->reject(fn (string $value) => $value === self::DORM);
        $default = $user->hasRole(UserRole::Guru)
            ? Classroom::query()->whereIn('id', $ids)->where('homeroom_teacher_id', $user->id)->value('id')
            : null;
        $id = $requested !== null && $ids->contains($requested) ? (int) $requested : ($default ?? (int) $ids->first());
        $classroom = Classroom::query()->with(['batch', 'homeroomTeacher', 'scheduleTemplate'])->find($id);

        // Older (finished) classes can still be opened by id.
        if ($classroom === null && $requested !== null && ctype_digit($requested)) {
            $classroom = Classroom::query()->with(['batch', 'homeroomTeacher', 'scheduleTemplate'])->find((int) $requested);

            if ($classroom) {
                array_unshift($choices, ['value' => (string) $classroom->id, 'label' => 'Kelas '.$classroom->name, 'batchId' => $classroom->batch_id]);
            }
        }

        return [$this->plain($choices), $classroom, false];
    }

    /**
     * @param  list<array<string, mixed>>  $choices
     * @return list<array{value: string, label: string}>
     */
    private function plain(array $choices): array
    {
        return array_map(fn (array $choice) => ['value' => $choice['value'], 'label' => $choice['label']], $choices);
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionRow(ClassSession $session, User $user): array
    {
        $canManage = $session->canBeManagedBy($user);

        return [
            'id' => $session->id,
            'time' => $session->timeRange(),
            'type' => $session->session_type->value,
            'typeLabel' => $session->session_type->label(),
            'audience' => $session->audience,
            'topic' => $session->topic,
            'unit' => $session->unit?->title,
            'teacher' => $session->teacher?->name,
            'status' => $session->status,
            'notes' => $session->notes,
            'isTentative' => (bool) $session->slot?->is_tentative,
            'attendanceCount' => $session->attendances_count,
            'canManage' => $canManage,
            'form' => $canManage ? [
                'session_date' => $session->session_date->toDateString(),
                'starts_at' => substr($session->starts_at, 0, 5),
                'ends_at' => substr($session->ends_at, 0, 5),
                'session_type' => $session->session_type->value,
                'teacher_id' => $session->teacher_id ? (string) $session->teacher_id : '',
                'curriculum_unit_id' => $session->curriculum_unit_id ? (string) $session->curriculum_unit_id : '',
                'topic' => $session->topic ?? '',
                'notes' => $session->notes ?? '',
                'status' => $session->status,
            ] : null,
        ];
    }
}
