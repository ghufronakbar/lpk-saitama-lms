<?php

namespace App\Http\Controllers;

use App\Enums\LifecycleStatus;
use App\Enums\SelectionStage;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\RecruitmentRound;
use App\Models\RuleSet;
use App\Models\SelectionParticipation;
use App\Models\SelectionStageResult;
use App\Models\Student;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use App\Support\Selection\SelectionFunnel;
use App\Support\Selection\SelectionTracker;
use App\Support\Students\Lifecycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Official recruitment rounds and the eight selection stages (K-004,
 * K-091), plus the funnel per batch (K-092).
 */
class SelectionController extends Controller
{
    public function index(Request $request): Response
    {
        $batches = Batch::query()->whereIn('status', ['selesai', 'berjalan'])->orderByDesc('number')->get();
        $batchId = $request->validate(['angkatan' => ['nullable', 'integer']])['angkatan']
            ?? $batches->firstWhere('status', 'selesai')?->id
            ?? $batches->first()?->id;
        $batch = $batches->firstWhere('id', $batchId);

        $rounds = RecruitmentRound::query()
            ->with('ruleSet:id,name')
            ->withCount([
                'participations',
                'participations as open_count' => fn (Builder $query) => $query->whereIn('status', SelectionTracker::OPEN),
                'participations as passed_count' => fn (Builder $query) => $query->where('status', 'lolos'),
                'participations as failed_count' => fn (Builder $query) => $query->where('status', 'gugur'),
            ])
            ->orderByRaw("case status when 'berjalan' then 0 when 'dibuka' then 1 else 2 end")
            ->orderByDesc('test_starts_on')
            ->get()
            ->map(fn (RecruitmentRound $round) => $this->round($round));

        return Inertia::render('selection/index', [
            'rounds' => $rounds,
            'batches' => $batches->map(fn (Batch $batch) => ['value' => (string) $batch->id, 'label' => $batch->displayName().($batch->status === 'berjalan' ? ' (berjalan)' : '')])->values(),
            'batchId' => $batch ? (string) $batch->id : null,
            'funnel' => $batch ? SelectionFunnel::forBatch($batch) : null,
            'waiting' => $this->candidates()->count(),
            'options' => $this->options(),
            'canManage' => $request->user()->isManagement(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $round = RecruitmentRound::query()->create([
            ...$this->validated($request),
            'program_id' => ProgramContext::program()?->id,
        ]);

        AuditLog::record('selection.round_saved', $round, ['name' => $round->name, 'status' => $round->status]);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Jadwal \"{$round->name}\" ditambahkan."]);

        return to_route('selection.show', $round);
    }

    public function update(Request $request, RecruitmentRound $round): RedirectResponse
    {
        $round->update($this->validated($request));

        AuditLog::record('selection.round_saved', $round, ['name' => $round->name, 'status' => $round->status]);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Jadwal \"{$round->name}\" diperbarui."]);

        return back();
    }

    public function show(Request $request, RecruitmentRound $round): Response
    {
        $round->load('ruleSet:id,name')->loadCount([
            'participations',
            'participations as open_count' => fn (Builder $query) => $query->whereIn('status', SelectionTracker::OPEN),
            'participations as passed_count' => fn (Builder $query) => $query->where('status', 'lolos'),
            'participations as failed_count' => fn (Builder $query) => $query->where('status', 'gugur'),
        ]);

        $participants = $round->participations()
            ->with(['student:id,nis,full_name,lifecycle_status', 'student.currentEnrollment.batch:id,number,name', 'stageResults'])
            ->get()
            ->sortBy('student.full_name')
            ->values()
            ->map(fn (SelectionParticipation $participation) => [
                'id' => $participation->id,
                'studentId' => $participation->student_id,
                'name' => $participation->student->full_name,
                'nis' => $participation->student->nis,
                'batch' => $participation->student->currentEnrollment?->batch?->displayName(),
                'status' => $participation->status,
                'statusLabel' => SelectionTracker::STATUSES[$participation->status] ?? $participation->status,
                'failedStage' => $participation->failed_stage?->label(),
                'registeredOn' => $participation->registered_on?->translatedFormat('j M Y'),
                'results' => $participation->stageResults->mapWithKeys(fn (SelectionStageResult $result) => [$result->stage->value => [
                    'result' => $result->result,
                    'score' => $result->score === null ? null : (float) $result->score,
                    'heldOn' => $result->held_on?->translatedFormat('j M'),
                    'notes' => $result->notes,
                ]]),
                'openStages' => array_map(fn (SelectionStage $stage) => $stage->value, SelectionTracker::openStages($participation)),
                'removable' => $participation->stageResults->isEmpty(),
            ]);

        return Inertia::render('selection/show', [
            'round' => $this->round($round),
            'participants' => $participants,
            'candidates' => $request->user()->isManagement() ? $this->candidates()
                ->with(['currentEnrollment.batch:id,number,name', 'readinessReviews'])
                ->orderBy('full_name')
                ->get()
                ->map(fn (Student $student) => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'nis' => $student->nis,
                    'batch' => $student->currentEnrollment?->batch?->displayName(),
                    'recommendedOn' => $student->readinessReviews->firstWhere('decision', 'direkomendasikan')?->reviewed_at->translatedFormat('j M Y'),
                ]) : [],
            'stages' => SelectionStage::options(),
            'results' => FormOptions::fromMap(SelectionTracker::RESULTS),
            'mathMin' => ProgramContext::rule('math.min_correct'),
            'today' => now()->toDateString(),
            'options' => $this->options(),
            'canManage' => $request->user()->isManagement(),
        ]);
    }

    /**
     * Register recommended students for the round.
     */
    public function register(Request $request, RecruitmentRound $round): RedirectResponse
    {
        abort_if($round->status === 'selesai', 422, 'Jadwal seleksi sudah selesai.');

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', Rule::in($this->candidates()->pluck('id')->all())],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa.',
            'student_ids.*.in' => 'Ada siswa yang belum direkomendasikan atau sudah terdaftar di seleksi lain.',
        ]);

        DB::transaction(function () use ($data, $round, $request) {
            foreach (Student::query()->whereIn('id', $data['student_ids'])->get() as $student) {
                $round->participations()->create([
                    'student_id' => $student->id,
                    'status' => 'terdaftar',
                    'registered_on' => now()->toDateString(),
                ]);

                Lifecycle::forward($student, LifecycleStatus::Seleksi, "Terdaftar di {$round->name}", by: $request->user());
                AuditLog::record('selection.registered', $student, ['round' => $round->name]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => count($data['student_ids']).' siswa didaftarkan ke seleksi.']);

        return back();
    }

    /**
     * Results of one stage for every participant still in the running.
     */
    public function stage(Request $request, RecruitmentRound $round, SelectionStage $stage): RedirectResponse
    {
        $data = $request->validate([
            'held_on' => ['required', 'date', 'before_or_equal:today'],
            'results' => ['required', 'array'],
            'results.*.participation_id' => ['required', 'integer', Rule::exists('selection_participations', 'id')->where('recruitment_round_id', $round->id)],
            'results.*.result' => ['nullable', Rule::in(array_keys(SelectionTracker::RESULTS))],
            'results.*.score' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'results.*.notes' => ['nullable', 'string', 'max:255'],
        ], [], ['held_on' => 'tanggal tes', 'results.*.score' => 'nilai']);

        $counts = ['lolos' => 0, 'gugur' => 0, 'menunggu' => 0];

        DB::transaction(function () use ($data, $round, $stage, $request, &$counts) {
            foreach ($data['results'] as $row) {
                $participation = SelectionParticipation::query()->with('stageResults', 'student')->findOrFail($row['participation_id']);

                if (! in_array($stage, SelectionTracker::openStages($participation), true)) {
                    continue;
                }

                $existing = $participation->stageResults->firstWhere('stage', $stage);

                if (blank($row['result'] ?? null)) {
                    if ($existing) {
                        $existing->delete();
                        AuditLog::record('selection.stage_recorded', $participation->student, ['round' => $round->name, 'stage' => $stage->label(), 'result' => 'dihapus']);
                    }
                } else {
                    $participation->stageResults()->updateOrCreate(
                        ['stage' => $stage->value, 'attempt_no' => 1],
                        [
                            'result' => $row['result'],
                            'score' => $row['score'] ?? null,
                            'notes' => $row['notes'] ?? null,
                            'held_on' => $data['held_on'],
                            'recorded_by' => $request->user()->id,
                        ],
                    );
                    $counts[$row['result']]++;

                    if ($existing?->result !== $row['result'] || $this->score($existing?->score) !== $this->score($row['score'] ?? null)) {
                        AuditLog::record('selection.stage_recorded', $participation->student, [
                            'round' => $round->name,
                            'stage' => $stage->label(),
                            'result' => SelectionTracker::RESULTS[$row['result']],
                            'score' => $row['score'] ?? null,
                        ]);
                    }
                }

                SelectionTracker::settle($participation, $request->user());
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Hasil {$stage->label()}: {$counts['lolos']} lolos, {$counts['gugur']} gugur, {$counts['menunggu']} menunggu.",
        ]);

        return back();
    }

    /**
     * Remove a registration made by mistake (only before any result).
     */
    public function destroyParticipation(Request $request, SelectionParticipation $participation): RedirectResponse
    {
        if ($participation->stageResults()->exists()) {
            throw ValidationException::withMessages(['participation' => 'Peserta sudah punya hasil tahap, jadi tidak bisa dihapus.']);
        }

        $participation->load('student', 'round');
        $student = $participation->student;
        $participation->delete();
        AuditLog::record('selection.participation_removed', $student, ['round' => $participation->round->name]);

        $stillOpen = $student->selectionParticipations()->whereIn('status', SelectionTracker::OPEN)->exists();

        if (! $stillOpen && $student->lifecycle_status === LifecycleStatus::Seleksi) {
            Lifecycle::move($student, LifecycleStatus::Direkomendasikan, "Batal ikut {$participation->round->name}");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$student->full_name} dikeluarkan dari daftar peserta."]);

        return back();
    }

    /**
     * @return Builder<Student>
     */
    private function candidates(): Builder
    {
        return SelectionTracker::candidates();
    }

    /**
     * @return array<string, mixed>
     */
    private function round(RecruitmentRound $round): array
    {
        return [
            'id' => $round->id,
            'name' => $round->name,
            'location' => $round->location,
            'organizer' => $round->organizer,
            'registrationDeadline' => $round->registration_deadline?->translatedFormat('j M Y'),
            'testStartsOn' => $round->test_starts_on?->translatedFormat('j M Y'),
            'ruleSet' => $round->ruleSet?->name,
            'status' => $round->status,
            'statusLabel' => SelectionTracker::ROUND_STATUSES[$round->status] ?? $round->status,
            'notes' => $round->notes,
            'counts' => [
                'total' => (int) $round->participations_count,
                'open' => (int) $round->open_count,
                'passed' => (int) $round->passed_count,
                'failed' => (int) $round->failed_count,
            ],
            'form' => [
                'name' => $round->name,
                'location' => $round->location ?? '',
                'organizer' => $round->organizer ?? '',
                'registration_deadline' => $round->registration_deadline?->toDateString() ?? '',
                'test_starts_on' => $round->test_starts_on?->toDateString() ?? '',
                'rule_set_id' => $round->rule_set_id ? (string) $round->rule_set_id : '',
                'status' => $round->status,
                'notes' => $round->notes ?? '',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'ruleSets' => RuleSet::query()
                ->where('program_id', ProgramContext::program()?->id)
                ->orderByDesc('effective_from')
                ->get(['id', 'name'])
                ->map(fn (RuleSet $ruleSet) => ['value' => (string) $ruleSet->id, 'label' => $ruleSet->name])
                ->all(),
            'statuses' => FormOptions::fromMap(SelectionTracker::ROUND_STATUSES),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:100'],
            'organizer' => ['nullable', 'string', 'max:150'],
            'registration_deadline' => ['nullable', 'date'],
            'test_starts_on' => ['nullable', 'date'],
            'rule_set_id' => ['nullable', 'integer', 'exists:rule_sets,id'],
            'status' => ['required', Rule::in(array_keys(SelectionTracker::ROUND_STATUSES))],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], [
            'name' => 'nama jadwal',
            'location' => 'lokasi',
            'organizer' => 'penyelenggara',
            'registration_deadline' => 'batas pendaftaran',
            'test_starts_on' => 'tanggal tes',
            'rule_set_id' => 'rule set',
        ]);
    }

    private function score(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
