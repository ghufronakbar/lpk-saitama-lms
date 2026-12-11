<?php

namespace App\Http\Controllers;

use App\Enums\ExamKind;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\FitnessTest;
use App\Models\Student;
use App\Support\Fmd\FitnessStandard;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * FMD fitness (Fase 1C, K-080): teachers type the Friday results of a whole
 * class at once, and every student has trend charts against the rule set
 * targets. The math simulation comes from the exam engine (K-020).
 */
class FitnessController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_if($user->student === null, 403);

            return $this->studentPage($user->student, false);
        }

        $classrooms = FormOptions::openClassrooms();
        $classroom = $this->classroom($request, $classrooms);
        $measures = FitnessStandard::measures();
        $students = $classroom ? $this->classStudents($classroom) : collect();

        $tests = FitnessTest::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('test_type', FitnessStandard::types())
            ->orderBy('tested_on')
            ->get()
            ->groupBy(['student_id', fn (FitnessTest $test) => $test->test_type->value]);

        $math = $this->latestMath($students->pluck('id'));

        $rows = $students->map(function (Student $student) use ($tests, $measures, $math) {
            $cells = [];

            foreach ($measures as $measure) {
                /** @var Collection<int, FitnessTest> $series */
                $series = $tests[$student->id][$measure['type']] ?? collect();
                $latest = $series->last();
                $previous = $series->count() > 1 ? $series[$series->count() - 2] : null;

                $cells[$measure['type']] = $latest ? [
                    'value' => (float) $latest->value,
                    'date' => $latest->tested_on->translatedFormat('j M'),
                    'delta' => $previous ? round((float) $latest->value - (float) $previous->value, 1) : null,
                    'met' => FitnessStandard::meets($measure, $latest->value),
                ] : null;
            }

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'cells' => $cells,
                'math' => $math[$student->id] ?? null,
            ];
        });

        $lastDate = FitnessTest::query()->whereIn('student_id', $students->pluck('id'))->max('tested_on');

        return Inertia::render('fitness/index', [
            'classrooms' => $classrooms,
            'classroomId' => $classroom ? (string) $classroom->id : null,
            'classroomName' => $classroom?->name,
            'measures' => $measures,
            'students' => $rows->values(),
            'lastDate' => $lastDate ? CarbonImmutable::parse($lastDate)->translatedFormat('l, j F Y') : null,
            'mathRule' => $this->mathRule(),
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_unless($user->student?->is($student), 403);

            return $this->studentPage($student, false);
        }

        AuditLog::record('fitness.viewed', $student);

        return $this->studentPage($student, true);
    }

    /** Mass entry for one class on one date. */
    public function edit(Request $request): Response
    {
        $classrooms = FormOptions::openClassrooms();
        $classroom = $this->classroom($request, $classrooms);
        $date = CarbonImmutable::parse($request->validate(['tanggal' => ['nullable', 'date']])['tanggal'] ?? now())->startOfDay();
        $students = $classroom ? $this->classStudents($classroom) : collect();
        $types = FitnessStandard::types();

        $onDate = FitnessTest::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('test_type', $types)
            ->whereDate('tested_on', $date->toDateString())
            ->get()
            ->groupBy('student_id');

        $before = FitnessTest::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('test_type', $types)
            ->whereDate('tested_on', '<', $date->toDateString())
            ->orderBy('tested_on')
            ->get()
            ->groupBy(['student_id', fn (FitnessTest $test) => $test->test_type->value]);

        return Inertia::render('fitness/edit', [
            'classrooms' => $classrooms,
            'classroomId' => $classroom ? (string) $classroom->id : null,
            'classroomName' => $classroom?->name,
            'date' => $date->toDateString(),
            'dateLabel' => $date->translatedFormat('l, j F Y'),
            'measures' => FitnessStandard::measures(),
            'students' => $students->map(function (Student $student) use ($onDate, $before, $types) {
                $existing = ($onDate[$student->id] ?? collect())->keyBy(fn (FitnessTest $test) => $test->test_type->value);

                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'values' => collect($types)->mapWithKeys(fn (string $type) => [
                        $type => FitnessStandard::format($type, $existing[$type]->value ?? null),
                    ]),
                    'previous' => collect($types)->mapWithKeys(function (string $type) use ($before, $student) {
                        $last = ($before[$student->id][$type] ?? collect())->last();

                        return [$type => $last ? [
                            'value' => (float) $last->value,
                            'date' => $last->tested_on->translatedFormat('j M'),
                        ] : null];
                    }),
                ];
            })->values(),
            // Height and weight are measured now and then; show them when this date has them.
            'bodyRecorded' => $onDate->flatten()->contains(fn (FitnessTest $test) => in_array($test->test_type->value, ['tinggi_badan', 'berat_badan'], true)),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'tested_on' => ['required', 'date', 'before_or_equal:today'],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => [Rule::in(FitnessStandard::types())],
            'values' => ['array'],
            'values.*' => ['array'],
            'values.*.*' => ['nullable', 'string', 'max:10'],
        ], [
            'tested_on.before_or_equal' => 'Tanggal tes tidak boleh setelah hari ini.',
            'types.required' => 'Pilih minimal satu jenis tes.',
        ], ['tested_on' => 'tanggal tes']);

        $classroom = Classroom::query()->findOrFail($data['classroom_id']);
        $date = CarbonImmutable::parse($data['tested_on'])->toDateString();
        $allowed = $this->classStudents($classroom)->pluck('id')->all();
        $values = [];
        $errors = [];

        foreach ($data['values'] ?? [] as $studentId => $row) {
            if (! in_array((int) $studentId, $allowed, true)) {
                continue;
            }

            foreach ($data['types'] as $type) {
                try {
                    $values[(int) $studentId][$type] = FitnessStandard::parse($type, $row[$type] ?? null);
                } catch (InvalidArgumentException $exception) {
                    $errors["values.{$studentId}.{$type}"] = $exception->getMessage();
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $saved = 0;

        DB::transaction(function () use ($values, $date, $request, &$saved) {
            foreach ($values as $studentId => $row) {
                $any = false;

                foreach ($row as $type => $value) {
                    $match = ['student_id' => $studentId, 'test_type' => $type];

                    if ($value === null) {
                        FitnessTest::query()->where($match)->whereDate('tested_on', $date)->delete();

                        continue;
                    }

                    $test = FitnessTest::query()->where($match)->whereDate('tested_on', $date)->first()
                        ?? new FitnessTest([...$match, 'tested_on' => $date]);
                    $test->fill([
                        'value' => $value,
                        'unit' => FitnessStandard::storedUnit($type),
                        'recorded_by' => $request->user()->id,
                    ])->save();
                    $any = true;
                }

                $saved += $any ? 1 : 0;
            }
        });

        AuditLog::record('fitness.recorded', $classroom, ['date' => $date, 'types' => $data['types'], 'students' => $saved]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Hasil tes {$classroom->name} tanggal ".CarbonImmutable::parse($date)->translatedFormat('j M')." disimpan untuk {$saved} siswa.",
        ]);

        return to_route('fitness.edit', ['kelas' => $classroom->id, 'tanggal' => $date]);
    }

    private function studentPage(Student $student, bool $isStaff): Response
    {
        $student->loadMissing(['currentEnrollment.classroom', 'currentEnrollment.batch']);
        $measures = FitnessStandard::measures();

        $tests = $student->fitnessTests()
            ->whereIn('test_type', FitnessStandard::types())
            ->orderBy('tested_on')
            ->get();

        $series = collect($measures)->mapWithKeys(fn (array $measure) => [
            $measure['type'] => $tests
                ->filter(fn (FitnessTest $test) => $test->test_type->value === $measure['type'])
                ->map(fn (FitnessTest $test) => [
                    'date' => $test->tested_on->translatedFormat('j M'),
                    'value' => (float) $test->value,
                ])
                ->values(),
        ]);

        $history = $tests->groupBy(fn (FitnessTest $test) => $test->tested_on->toDateString())
            ->sortKeysDesc()
            ->map(fn (Collection $day, string $date) => [
                'date' => CarbonImmutable::parse($date)->translatedFormat('j M Y'),
                'values' => $day->mapWithKeys(fn (FitnessTest $test) => [$test->test_type->value => (float) $test->value]),
                'recordedBy' => $day->first()->recorder?->name,
            ])
            ->values();

        $math = ExamAttempt::query()
            ->with('exam:id,title')
            ->where('student_id', $student->id)
            ->where('status', '!=', 'berlangsung')
            ->whereHas('exam.blueprint', fn (Builder $query) => $query->where('kind', ExamKind::SimulasiMatematika->value))
            ->orderBy('submitted_at')
            ->get();

        return Inertia::render('fitness/show', [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'classroom' => $student->currentEnrollment?->classroom?->name,
                'classroomId' => $student->currentEnrollment?->classroom_id,
                'batch' => $student->currentEnrollment?->batch->displayName(),
            ],
            'isStaff' => $isStaff,
            'measures' => $measures,
            'series' => $series,
            'history' => $history,
            'math' => [
                'rule' => $this->mathRule(),
                'target' => (int) ProgramContext::rule('math.min_correct', 35),
                'points' => $math->map(fn (ExamAttempt $attempt) => [
                    'date' => $attempt->submitted_at?->translatedFormat('j M'),
                    'value' => (float) $attempt->score_raw,
                ])->values(),
                'attempts' => $math->reverse()->take(10)->map(fn (ExamAttempt $attempt) => [
                    'id' => $attempt->id,
                    'title' => $attempt->exam->title,
                    'date' => $attempt->submitted_at?->translatedFormat('j M Y'),
                    'raw' => (float) $attempt->score_raw,
                    'max' => (float) $attempt->score_max,
                    'passed' => $attempt->passed,
                    'mode' => $attempt->mode,
                ])->values(),
            ],
        ]);
    }

    /**
     * @param  list<array{value: string, label: string, batchId: int}>  $options
     */
    private function classroom(Request $request, array $options): ?Classroom
    {
        $id = $request->validate(['kelas' => ['nullable', 'integer']])['kelas'] ?? ($options[0]['value'] ?? null);

        return $id ? Classroom::query()->find($id) : null;
    }

    /**
     * @return Collection<int, Student>
     */
    private function classStudents(Classroom $classroom): Collection
    {
        return Student::query()
            ->whereHas('enrollments', fn (Builder $query) => $query->where('classroom_id', $classroom->id)->where('status', 'aktif'))
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name']);
    }

    /**
     * Latest math simulation per student (paper or CBT).
     *
     * @param  Collection<int, int>  $studentIds
     * @return array<int, array{raw: float, max: float, passed: bool|null, date: string|null}>
     */
    private function latestMath(Collection $studentIds): array
    {
        return ExamAttempt::query()
            ->whereIn('student_id', $studentIds)
            ->where('status', '!=', 'berlangsung')
            ->whereHas('exam.blueprint', fn (Builder $query) => $query->where('kind', ExamKind::SimulasiMatematika->value))
            ->orderBy('submitted_at')
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $attempts) => [
                'raw' => (float) $attempts->last()->score_raw,
                'max' => (float) $attempts->last()->score_max,
                'passed' => $attempts->last()->passed,
                'date' => $attempts->last()->submitted_at?->translatedFormat('j M'),
            ])
            ->all();
    }

    private function mathRule(): string
    {
        return 'Lulus bila benar minimal '.ProgramContext::rule('math.min_correct', 35)
            .' dari '.ProgramContext::rule('math.questions', 50).' soal';
    }
}
