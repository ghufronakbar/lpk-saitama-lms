<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamBlueprint;
use App\Models\Student;
use App\Support\Exams\AttemptPaper;
use App\Support\Exams\ExamBuilder;
use App\Support\Exams\ExamScorer;
use App\Support\Exams\StudentExamList;
use App\Support\FormOptions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Exams (K-020, K-021): a blueprint + a class + a time window. Teachers
 * create, open and close them; students see the ones of their class.
 */
class ExamController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            return $this->studentIndex($user->student);
        }

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Exam::STATUSES))],
            'kelas' => ['nullable', 'integer'],
        ]);

        ExamScorer::closeOverdue();

        $exams = Exam::query()
            ->with(['blueprint', 'classroom', 'batch'])
            ->withCount('examQuestions')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['kelas'] ?? null, fn (Builder $query, int $classroom) => $query->where('classroom_id', $classroom))
            ->orderByRaw("case status when 'dibuka' then 0 when 'draf' then 1 else 2 end")
            ->orderByDesc('opens_at')
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $stats = ExamAttempt::query()
            ->whereIn('exam_id', $exams->pluck('id'))
            ->where('status', '!=', 'berlangsung')
            ->get(['exam_id', 'student_id', 'score_percent', 'passed'])
            ->groupBy('exam_id')
            ->map(function (Collection $attempts) {
                $best = $attempts->groupBy('student_id')->map(fn (Collection $rows) => $rows->sortByDesc('score_percent')->first());

                return [
                    'participants' => $best->count(),
                    'average' => $best->isEmpty() ? null : round((float) $best->avg('score_percent'), 1),
                    'passed' => $best->where('passed', true)->count(),
                ];
            });

        return Inertia::render('exams/index', [
            'filters' => ['status' => $filters['status'] ?? '', 'kelas' => isset($filters['kelas']) ? (string) $filters['kelas'] : ''],
            'exams' => $exams->map(fn (Exam $exam) => [
                'id' => $exam->id,
                'title' => $exam->title,
                'blueprint' => $exam->blueprint->name,
                'kindLabel' => $exam->blueprint->kind->label(),
                'audience' => $exam->audienceLabel(),
                'mode' => $exam->mode,
                'modeLabel' => Exam::MODES[$exam->mode] ?? $exam->mode,
                'status' => $exam->status,
                'statusLabel' => Exam::STATUSES[$exam->status] ?? $exam->status,
                'opensAt' => $exam->opens_at?->translatedFormat('D, j M Y H:i'),
                'questions' => $exam->exam_questions_count,
                'participants' => $stats[$exam->id]['participants'] ?? 0,
                'average' => $stats[$exam->id]['average'] ?? null,
                'passed' => $stats[$exam->id]['passed'] ?? 0,
            ]),
            'options' => $this->formOptions(),
            'canManageFormats' => $user->isManagement(),
        ]);
    }

    public function store(Request $request, ExamBuilder $builder): RedirectResponse
    {
        $data = $this->validated($request, true);
        $classroom = Classroom::query()->findOrFail($data['classroom_id']);

        $exam = Exam::query()->create([
            'exam_blueprint_id' => $data['exam_blueprint_id'],
            'classroom_id' => $classroom->id,
            'batch_id' => $classroom->batch_id,
            'title' => $data['title'],
            'mode' => $data['mode'],
            'opens_at' => $data['opens_at'] ?? null,
            'closes_at' => $data['closes_at'] ?? null,
            'max_attempts' => $data['max_attempts'],
            'status' => 'draf',
            'created_by' => $request->user()->id,
        ]);

        $result = $builder->build($exam, $this->intOrNull($data['unit_from'] ?? null), $this->intOrNull($data['unit_to'] ?? null));
        $this->flashBuild($result, 'Ujian dibuat sebagai draf dengan '.$result['count'].' soal.');

        return to_route('exams.show', $exam);
    }

    public function show(Request $request, Exam $exam): Response
    {
        ExamScorer::closeOverdue($exam);

        $exam->load(['blueprint', 'classroom.batch', 'batch', 'creator:id,name']);
        $students = $this->audience($exam);
        $attempts = $exam->attempts()->with('enteredBy:id,name')->orderBy('attempt_no')->get()->groupBy('student_id');
        $finishedIds = $attempts->flatten()->where('status', '!=', 'berlangsung')->pluck('id');

        $correctRates = ExamAnswer::query()
            ->whereIn('exam_attempt_id', $finishedIds)
            ->selectRaw('question_id, avg(case when is_correct then 1.0 else 0.0 end) as rate, count(*) as total')
            ->groupBy('question_id')
            ->get()
            ->keyBy('question_id');

        $rows = $students->map(function (Student $student) use ($attempts) {
            /** @var Collection<int, ExamAttempt> $list */
            $list = $attempts->get($student->id, collect());
            $finished = $list->where('status', '!=', 'berlangsung');
            $best = $finished->sortByDesc('score_percent')->first();

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'attempts' => $list->count(),
                'running' => $list->contains('status', 'berlangsung'),
                'bestAttemptId' => $best?->id,
                'percent' => $best?->score_percent !== null ? (float) $best->score_percent : null,
                'raw' => $best ? (float) $best->score_raw.'/'.(float) $best->score_max : null,
                'scaled' => $best?->score_scaled,
                'passed' => $best?->passed,
                'mode' => $best?->mode,
                'tabSwitches' => (int) $list->max('tab_switch_count'),
                'expired' => $best?->status === 'kedaluwarsa',
                'history' => $finished->map(fn (ExamAttempt $attempt) => [
                    'no' => $attempt->attempt_no,
                    'percent' => (float) $attempt->score_percent,
                    'passed' => $attempt->passed,
                ])->values(),
            ];
        })->values();

        $sections = AttemptPaper::sections($exam, null, true);

        return Inertia::render('exams/show', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'blueprint' => $exam->blueprint->name,
                'kindLabel' => $exam->blueprint->kind->label(),
                'audience' => $exam->audienceLabel(),
                'mode' => $exam->mode,
                'modeLabel' => Exam::MODES[$exam->mode] ?? $exam->mode,
                'status' => $exam->status,
                'statusLabel' => Exam::STATUSES[$exam->status] ?? $exam->status,
                'opensAt' => $exam->opens_at?->translatedFormat('l, j F Y H:i'),
                'closesAt' => $exam->closes_at?->translatedFormat('l, j F Y H:i'),
                'duration' => $exam->blueprint->duration_minutes,
                'navigationLabel' => ExamBlueprintController::NAVIGATION[$exam->blueprint->navigation] ?? '',
                'audioLimit' => $exam->blueprint->audio_play_limit,
                'maxAttempts' => $exam->max_attempts,
                'passRule' => ExamScorer::passRule($exam->blueprint),
                'creator' => $exam->creator?->name,
                'hasAttempts' => $attempts->isNotEmpty(),
                'form' => [
                    'title' => $exam->title,
                    'mode' => $exam->mode,
                    'opens_at' => $exam->opens_at?->format('Y-m-d\TH:i') ?? '',
                    'closes_at' => $exam->closes_at?->format('Y-m-d\TH:i') ?? '',
                    'max_attempts' => (string) $exam->max_attempts,
                ],
            ],
            'sections' => array_map(fn (array $section) => [
                ...$section,
                'questions' => array_map(fn (array $question) => $question + [
                    'correctRate' => isset($correctRates[$question['id']]) ? round((float) $correctRates[$question['id']]->rate * 100) : null,
                ], $section['questions']),
            ], $sections),
            'results' => $rows,
            'summary' => [
                'students' => $rows->count(),
                'done' => $rows->whereNotNull('percent')->count(),
                'running' => $rows->where('running', true)->count(),
                'passed' => $rows->where('passed', true)->count(),
                'average' => $rows->whereNotNull('percent')->isEmpty() ? null : round((float) $rows->whereNotNull('percent')->avg('percent'), 1),
            ],
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $exam->update($this->validated($request, false));

        return $this->done('Pengaturan ujian disimpan.');
    }

    public function status(Request $request, Exam $exam): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Exam::STATUSES))]]);

        if ($data['status'] === 'dibuka' && ! $exam->examQuestions()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Ujian belum punya soal. Susun ulang soal dulu.']);

            return back();
        }

        $exam->update(['status' => $data['status']]);

        return $this->done(match ($data['status']) {
            'dibuka' => 'Ujian dibuka. Siswa kelas ini sudah bisa mengerjakan.',
            'ditutup' => 'Ujian ditutup. Siswa yang sedang mengerjakan tetap bisa menyelesaikan sampai waktunya habis. Pembahasan kini terlihat oleh siswa.',
            default => 'Ujian dikembalikan ke draf.',
        });
    }

    public function rebuild(Request $request, Exam $exam, ExamBuilder $builder): RedirectResponse
    {
        abort_if($exam->attempts()->exists(), 409, 'Ujian sudah dikerjakan; susunan soal tidak bisa diubah.');

        $data = $request->validate([
            'unit_from' => ['nullable', 'exists:curriculum_units,id'],
            'unit_to' => ['nullable', 'exists:curriculum_units,id'],
        ]);

        $result = $builder->build($exam, $this->intOrNull($data['unit_from'] ?? null), $this->intOrNull($data['unit_to'] ?? null));
        $this->flashBuild($result, 'Soal disusun ulang: '.$result['count'].' soal.');

        return back();
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        if ($exam->attempts()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Ujian sudah punya nilai, jadi tidak bisa dihapus. Tutup saja ujiannya.']);

            return back();
        }

        $exam->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ujian dihapus.']);

        return to_route('exams.index');
    }

    /**
     * Students of the exam's class (or batch), plus anyone who already has
     * an attempt (e.g. moved class afterwards).
     *
     * @return Collection<int, Student>
     */
    public static function audience(Exam $exam): Collection
    {
        $enrolled = Enrollment::query()
            ->where('status', 'aktif')
            ->when($exam->classroom_id,
                fn (Builder $query) => $query->where('classroom_id', $exam->classroom_id),
                fn (Builder $query) => $query->where('batch_id', $exam->batch_id))
            ->pluck('student_id');

        return Student::query()
            ->whereIn('id', $enrolled->merge($exam->attempts()->pluck('student_id'))->unique())
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name']);
    }

    private function studentIndex(?Student $student): Response
    {
        abort_if($student === null, 403);

        $rows = StudentExamList::rows($student);

        return Inertia::render('exams/student', [
            'active' => $rows->whereIn('state', StudentExamList::UPCOMING)->values(),
            'past' => $rows->whereNotIn('state', StudentExamList::UPCOMING)->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'exam_blueprint_id' => [Rule::requiredIf($creating), 'exists:exam_blueprints,id'],
            'classroom_id' => [Rule::requiredIf($creating), 'exists:classrooms,id'],
            'title' => ['required', 'string', 'max:160'],
            'mode' => ['required', Rule::in(array_keys(Exam::MODES))],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after:opens_at'],
            'max_attempts' => ['required', 'integer', 'between:1,5'],
            'unit_from' => ['nullable', 'exists:curriculum_units,id'],
            'unit_to' => ['nullable', 'exists:curriculum_units,id'],
        ], [], [
            'exam_blueprint_id' => 'format tes',
            'classroom_id' => 'kelas',
            'title' => 'judul',
            'opens_at' => 'waktu buka',
            'closes_at' => 'waktu tutup',
            'max_attempts' => 'batas percobaan',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'blueprints' => ExamBlueprint::query()->where('is_active', true)->orderBy('name')->get()
                ->map(fn (ExamBlueprint $blueprint) => [
                    'value' => (string) $blueprint->id,
                    'label' => $blueprint->name,
                    'kind' => $blueprint->kind->value,
                    'duration' => $blueprint->duration_minutes,
                    'questionCount' => array_sum(array_map(fn (array $section) => (int) $section['question_count'], $blueprint->sections ?? [])),
                    'defaultAttempts' => ExamScorer::defaultAttempts($blueprint->kind->value),
                ]),
            'classrooms' => FormOptions::openClassrooms(),
            'units' => FormOptions::units(),
            'modes' => FormOptions::fromMap(Exam::MODES),
            'now' => CarbonImmutable::now()->format('Y-m-d\TH:i'),
        ];
    }

    /**
     * @param  array{count: int, short: list<string>, packet: ?string}  $result
     */
    private function flashBuild(array $result, string $message): void
    {
        if ($result['packet'] !== null) {
            $message .= ' Paket soal matematika: '.$result['packet'].'.';
        }

        if ($result['short'] !== []) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => $message.' Soal di bank belum cukup — '.implode('; ', $result['short']).'. Tambah soal lalu susun ulang.',
            ]);

            return;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }

    private function intOrNull(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
