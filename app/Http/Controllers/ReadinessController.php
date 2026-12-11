<?php

namespace App\Http\Controllers;

use App\Enums\LifecycleStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ReadinessReview;
use App\Models\Student;
use App\Models\User;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use App\Support\Readiness\ReadinessIndicator;
use App\Support\Students\Lifecycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Selection readiness (K-024, K-090): the system shows an indicator, a
 * teacher or the head decides with a reason, and every decision is kept.
 */
class ReadinessController extends Controller
{
    /** Students who can still be (re)assessed before the official selection. */
    private const DECIDABLE = [LifecycleStatus::Aktif, LifecycleStatus::Direkomendasikan];

    public const DECISIONS = [
        'direkomendasikan' => 'Direkomendasikan',
        'belum_siap' => 'Belum siap',
    ];

    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_if($user->student === null, 403);

            return to_route('readiness.show', $user->student);
        }

        $classrooms = FormOptions::openClassrooms();
        $filters = $request->validate([
            'kelas' => ['nullable', 'integer'],
            'indikator' => ['nullable', Rule::in(array_keys(ReadinessIndicator::LABELS))],
        ]);
        $classroomId = $filters['kelas'] ?? ($classrooms[0]['value'] ?? null);

        $students = Student::query()
            ->whereIn('lifecycle_status', [...self::DECIDABLE, LifecycleStatus::Seleksi])
            ->whereHas('enrollments', fn (Builder $query) => $query->where('classroom_id', $classroomId)->where('status', 'aktif'))
            ->with(['readinessReviews' => fn ($query) => $query->with('reviewer:id,name')])
            ->orderBy('full_name')
            ->get();

        $readiness = ReadinessIndicator::forStudents($students);

        $rows = $students->map(function (Student $student) use ($readiness) {
            $review = $student->readinessReviews->first();

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'status' => $student->lifecycle_status->value,
                'statusLabel' => $student->lifecycle_status->label(),
                'overall' => $readiness[$student->id]['overall'],
                'items' => array_map(fn (array $item) => [
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'status' => $item['status'],
                    'value' => $item['value'],
                ], $readiness[$student->id]['items']),
                'review' => $review ? [
                    'decision' => $review->decision,
                    'decisionLabel' => self::DECISIONS[$review->decision] ?? $review->decision,
                    'by' => $review->reviewer?->name,
                    'at' => $review->reviewed_at->translatedFormat('j M'),
                ] : null,
            ];
        });

        $counts = $rows->countBy('overall');

        return Inertia::render('readiness/index', [
            'classrooms' => $classrooms,
            'classroomId' => $classroomId ? (string) $classroomId : null,
            'indicator' => $filters['indikator'] ?? null,
            'items' => ReadinessIndicator::ITEMS,
            'rows' => $rows->when(
                $filters['indikator'] ?? null,
                fn ($rows, string $indicator) => $rows->where('overall', $indicator),
            )->values(),
            'counts' => [
                'total' => $rows->count(),
                'hijau' => $counts['hijau'] ?? 0,
                'kuning' => $counts['kuning'] ?? 0,
                'merah' => $counts['merah'] ?? 0,
                'recommended' => $rows->where('review.decision', 'direkomendasikan')->count(),
                'undecided' => $rows->whereNull('review')->count(),
            ],
            'ruleSet' => ProgramContext::ruleSet()?->name,
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_unless($user->student?->id === $student->id, 403);
        }

        $student->load(['currentEnrollment.classroom', 'currentEnrollment.batch', 'readinessReviews.reviewer:id,name']);
        $readiness = ReadinessIndicator::forStudent($student);
        $enrollment = $student->currentEnrollment;

        AuditLog::record('readiness.viewed', $student);

        return Inertia::render('readiness/show', [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'classroom' => $enrollment?->classroom?->name,
                'classroomId' => $enrollment?->classroom_id,
                'batch' => $enrollment?->batch?->displayName(),
                'week' => $enrollment?->batch ? max(1, (int) $enrollment->batch->starts_on->diffInWeeks(now()) + 1) : null,
                'status' => $student->lifecycle_status->value,
                'statusLabel' => $student->lifecycle_status->label(),
            ],
            'readiness' => $readiness,
            'reviews' => $student->readinessReviews->map(fn (ReadinessReview $review) => [
                'id' => $review->id,
                'decision' => $review->decision,
                'decisionLabel' => self::DECISIONS[$review->decision] ?? $review->decision,
                'indicator' => $review->indicator,
                'reason' => $review->reason,
                'by' => $review->reviewer?->name,
                'at' => $review->reviewed_at->translatedFormat('j M Y H:i'),
                'snapshot' => collect($review->indicator_snapshot ?? [])
                    ->map(fn ($item, string $key) => [
                        'key' => $key,
                        'label' => ReadinessIndicator::ITEMS[$key] ?? $key,
                        'status' => is_array($item) ? $item['status'] : ($item ? 'good' : 'bad'),
                        'value' => is_array($item) ? ($item['value'] ?? '') : '',
                    ])
                    ->values(),
            ]),
            'decisions' => FormOptions::fromMap(self::DECISIONS),
            'can' => [
                'decide' => $this->canDecide($user, $student),
                'blocked' => in_array($student->lifecycle_status, self::DECIDABLE, true)
                    ? null
                    : 'Siswa berstatus "'.$student->lifecycle_status->label().'", jadi keputusan kesiapan tidak lagi diubah dari sini.',
            ],
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        abort_unless($this->canDecide($request->user(), $student), 403);

        $data = $request->validate([
            'decision' => ['required', Rule::in(array_keys(self::DECISIONS))],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['decision' => 'keputusan', 'reason' => 'alasan']);

        $readiness = ReadinessIndicator::forStudent($student);
        $student->loadMissing('currentEnrollment');

        $student->readinessReviews()->create([
            'enrollment_id' => $student->currentEnrollment?->id,
            'indicator' => $readiness['overall'],
            'indicator_snapshot' => ReadinessIndicator::snapshot($readiness),
            'decision' => $data['decision'],
            'reason' => $data['reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($data['decision'] === 'direkomendasikan') {
            Lifecycle::forward($student, LifecycleStatus::Direkomendasikan, 'Direkomendasikan ikut seleksi: '.$data['reason']);
        } elseif ($student->lifecycle_status === LifecycleStatus::Direkomendasikan) {
            Lifecycle::move($student, LifecycleStatus::Aktif, 'Rekomendasi dicabut: '.$data['reason']);
        }

        AuditLog::record('readiness.decided', $student, ['decision' => $data['decision'], 'indicator' => $readiness['overall']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$student->full_name}: ".self::DECISIONS[$data['decision']].' (indikator '.ReadinessIndicator::LABELS[$readiness['overall']].').',
        ]);

        return to_route('readiness.show', $student);
    }

    private function canDecide(User $user, Student $student): bool
    {
        return $user->hasRole(UserRole::Pimpinan, UserRole::Guru)
            && in_array($student->lifecycle_status, self::DECIDABLE, true);
    }
}
