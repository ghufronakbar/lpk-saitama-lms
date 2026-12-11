<?php

namespace App\Support\Reports;

use App\Enums\AttendanceStatus;
use App\Enums\ExamKind;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\FitnessTest;
use App\Models\InterviewSession;
use App\Models\Student;
use App\Models\WarningLetter;
use App\Support\Attendance\Roster;
use App\Support\Discipline\DisciplineLedger;
use App\Support\Fmd\FitnessStandard;
use App\Support\Fmd\InterviewRubric;
use App\Support\ProgramContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Monthly report card content (K-025): built from the data already in the
 * LMS for one student and one calendar month. Drafts are built live; the
 * result is stored in report_cards.data when the head finalizes (K-087).
 */
final class MonthlyReport
{
    /** Bump when the shape changes so old snapshots can be told apart. */
    public const VERSION = 1;

    private const LANGUAGE_KINDS = [
        ExamKind::KuisBab,
        ExamKind::TryoutImJapan,
        ExamKind::JftBasic,
        ExamKind::JlptN5,
        ExamKind::JlptN4,
    ];

    /**
     * Months a class can have a report for: from the batch start up to the
     * current month, newest first.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function periods(Classroom $classroom): array
    {
        $start = $classroom->batch->starts_on->startOfMonth();
        $last = CarbonImmutable::today()->startOfMonth();

        if ($classroom->batch->planned_end_on && $classroom->batch->planned_end_on->startOfMonth()->lessThan($last)) {
            $last = $classroom->batch->planned_end_on->startOfMonth();
        }

        $options = [];

        for ($month = $last; $month->greaterThanOrEqualTo($start); $month = $month->subMonthNoOverflow()) {
            $options[] = ['value' => $month->format('Y-m'), 'label' => $month->translatedFormat('F Y')];
        }

        return $options;
    }

    /**
     * Default month: the last finished month the class has, otherwise the
     * current one.
     *
     * @param  list<array{value: string, label: string}>  $periods
     */
    public static function defaultPeriod(array $periods): ?string
    {
        $previous = CarbonImmutable::today()->subMonthNoOverflow()->format('Y-m');

        foreach ($periods as $period) {
            if ($period['value'] <= $previous) {
                return $period['value'];
            }
        }

        return $periods[0]['value'] ?? null;
    }

    public static function label(CarbonInterface $period): string
    {
        return $period->translatedFormat('F Y');
    }

    /**
     * @return array<string, mixed>
     */
    public static function build(Student $student, CarbonInterface $period, ?Classroom $classroom = null): array
    {
        $start = $period->startOfMonth()->startOfDay();
        $monthEnd = $period->endOfMonth()->endOfDay();
        $today = CarbonImmutable::today()->endOfDay();
        $end = $monthEnd->greaterThan($today) ? $today : $monthEnd;
        $classroom?->loadMissing(['batch', 'homeroomTeacher:id,name']);

        return [
            'version' => self::VERSION,
            'period' => $start->toDateString(),
            'periodLabel' => self::label($start),
            'range' => $start->translatedFormat('j').'–'.$end->translatedFormat('j F Y').($monthEnd->greaterThan($today) ? ' (bulan berjalan)' : ''),
            'student' => [
                'name' => $student->full_name,
                'nis' => $student->nis,
                'batch' => $classroom?->batch->displayName(),
                'classroom' => $classroom?->name,
                'homeroom' => $classroom?->homeroomTeacher?->name,
            ],
            'attendance' => self::attendance($student, $start, $end),
            'language' => self::language($student, $start, $end),
            'math' => self::math($student, $start, $end),
            'fitness' => self::fitness($student, $start, $end),
            'interview' => self::interview($student, $start, $end),
            'discipline' => self::discipline($student, $start, $end),
            'generatedAt' => now()->translatedFormat('j F Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function attendance(Student $student, CarbonInterface $start, CarbonInterface $end): array
    {
        $records = Attendance::query()
            ->with('session:id,session_date,starts_at,ends_at')
            ->where('student_id', $student->id)
            ->whereHas('session', fn (Builder $query) => $query->whereBetween('session_date', [$start->toDateString(), $end->toDateString()]))
            ->get();

        $summary = Roster::summarize($records);
        $target = ProgramContext::rule('attendance.min_percent');

        return [
            'counts' => array_map(
                fn (AttendanceStatus $status) => ['label' => $status->label(), 'total' => $summary['counts'][$status->value]],
                AttendanceStatus::cases(),
            ),
            'sessions' => $summary['recorded'],
            'rate' => $summary['rate'],
            'hours' => round($summary['minutes'] / 60, 1),
            'target' => $target === null ? null : (float) $target,
            'met' => $target === null || $summary['rate'] === null ? null : $summary['rate'] >= (float) $target,
        ];
    }

    /**
     * Best attempt per language exam in the month, plus the correct answers
     * per aspect (section) summed across those attempts.
     *
     * @return array<string, mixed>
     */
    private static function language(Student $student, CarbonInterface $start, CarbonInterface $end): array
    {
        $best = self::attempts($student, self::LANGUAGE_KINDS, $start, $end)
            ->groupBy('exam_id')
            ->map(fn (Collection $attempts) => $attempts->sortByDesc(fn (ExamAttempt $attempt) => (float) $attempt->score_percent)->first())
            ->sortBy('submitted_at')
            ->values();

        $aspects = [];

        foreach ($best as $attempt) {
            foreach ($attempt->section_scores ?? [] as $section) {
                $name = $section['name'];
                $aspects[$name] ??= ['name' => $name, 'correct' => 0.0, 'total' => 0.0];
                $aspects[$name]['correct'] += (float) $section['correct'];
                $aspects[$name]['total'] += (float) $section['total'];
            }
        }

        return [
            'exams' => $best->map(fn (ExamAttempt $attempt) => [
                'title' => $attempt->exam->title,
                'kind' => $attempt->exam->blueprint->kind->label(),
                'date' => $attempt->submitted_at?->translatedFormat('j M'),
                'percent' => (float) $attempt->score_percent,
                'passed' => $attempt->passed,
            ])->all(),
            'aspects' => array_values(array_map(fn (array $aspect) => [
                ...$aspect,
                'percent' => $aspect['total'] > 0 ? round($aspect['correct'] / $aspect['total'] * 100, 1) : null,
            ], $aspects)),
            'average' => $best->isEmpty() ? null : round($best->avg(fn (ExamAttempt $attempt) => (float) $attempt->score_percent), 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function math(Student $student, CarbonInterface $start, CarbonInterface $end): array
    {
        $attempts = self::attempts($student, [ExamKind::SimulasiMatematika], $start, $end);
        $min = ProgramContext::rule('math.min_correct');

        return [
            'attempts' => $attempts->map(fn (ExamAttempt $attempt) => [
                'date' => $attempt->submitted_at?->translatedFormat('j M'),
                'raw' => (float) $attempt->score_raw,
                'max' => (float) $attempt->score_max,
                'passed' => $min === null ? $attempt->passed : (float) $attempt->score_raw >= (float) $min,
            ])->values()->all(),
            'best' => $attempts->isEmpty() ? null : (float) $attempts->max(fn (ExamAttempt $attempt) => (float) $attempt->score_raw),
            'latest' => $attempts->isEmpty() ? null : (float) $attempts->last()->score_raw,
            'target' => $min === null ? null : (float) $min,
            'questions' => ProgramContext::rule('math.questions'),
            'minutes' => ProgramContext::rule('math.minutes'),
        ];
    }

    /**
     * The last result of each measure taken in the month.
     *
     * @return list<array<string, mixed>>
     */
    private static function fitness(Student $student, CarbonInterface $start, CarbonInterface $end): array
    {
        $tests = FitnessTest::query()
            ->where('student_id', $student->id)
            ->whereBetween('tested_on', [$start->toDateString(), $end->toDateString()])
            ->orderBy('tested_on')
            ->get()
            ->groupBy(fn (FitnessTest $test) => $test->test_type->value);

        $rows = [];

        foreach (FitnessStandard::measures() as $measure) {
            /** @var Collection<int, FitnessTest> $series */
            $series = $tests[$measure['type']] ?? collect();
            $latest = $series->last();
            $first = $series->first();

            $rows[] = [
                'label' => $measure['label'],
                'value' => $latest ? FitnessStandard::format($measure['type'], $latest->value) : null,
                'first' => $series->count() > 1 ? FitnessStandard::format($measure['type'], $first->value) : null,
                'target' => $measure['target'] === null ? null : ($measure['lowerIsBetter'] ? '≤ ' : '≥ ').FitnessStandard::format($measure['type'], $measure['target']),
                'met' => $latest ? FitnessStandard::meets($measure, $latest->value) : null,
                'count' => $series->count(),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function interview(Student $student, CarbonInterface $start, CarbonInterface $end): ?array
    {
        $session = InterviewSession::query()
            ->where('student_id', $student->id)
            ->whereBetween('conducted_on', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('conducted_on')
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return null;
        }

        return [
            'date' => $session->conducted_on->translatedFormat('j F Y'),
            'average' => (float) $session->total_score,
            'result' => $session->result,
            'resultLabel' => InterviewRubric::resultLabel($session->result),
            'scores' => collect(InterviewRubric::CRITERIA)
                ->map(fn (array $criterion, string $key) => ['label' => $criterion['label'], 'score' => $session->scores[$key] ?? null])
                ->values()
                ->all(),
            'feedback' => $session->feedback,
        ];
    }

    /**
     * Balance at the start and end of the month with the records between.
     *
     * @return array<string, mixed>
     */
    private static function discipline(Student $student, CarbonInterface $start, CarbonInterface $end): array
    {
        $startPoints = DisciplineLedger::startPoints();
        $before = (int) $student->disciplineRecords()->reorder()->whereDate('occurred_on', '<', $start->toDateString())->sum('points');

        $records = $student->disciplineRecords()
            ->with('rule:id,name')
            ->reorder('occurred_on')
            ->orderBy('id')
            ->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()])
            ->get();

        $letters = WarningLetter::query()
            ->where('student_id', $student->id)
            ->where('status', 'disetujui')
            ->whereBetween('issued_on', [$start->toDateString(), $end->toDateString()])
            ->orderBy('issued_on')
            ->get();

        return [
            'start' => $startPoints + $before,
            'end' => $startPoints + $before + (int) $records->sum('points'),
            'records' => $records->map(fn ($record) => [
                'date' => $record->occurred_on->translatedFormat('j M'),
                'rule' => $record->rule->name,
                'points' => $record->points,
            ])->all(),
            'letters' => $letters->map(fn (WarningLetter $letter) => [
                'level' => $letter->level,
                'date' => $letter->issued_on?->translatedFormat('j M Y'),
            ])->all(),
            'sp1' => DisciplineLedger::thresholds()['SP1'] ?? null,
        ];
    }

    /**
     * Scored attempts of the given kinds in the month, oldest first.
     *
     * @param  list<ExamKind>  $kinds
     * @return Collection<int, ExamAttempt>
     */
    private static function attempts(Student $student, array $kinds, CarbonInterface $start, CarbonInterface $end): Collection
    {
        return ExamAttempt::query()
            ->with('exam:id,title,exam_blueprint_id', 'exam.blueprint:id,kind')
            ->where('student_id', $student->id)
            ->where('status', '!=', 'berlangsung')
            ->whereNotNull('score_raw')
            ->whereBetween('submitted_at', [$start, $end])
            ->whereHas('exam.blueprint', fn (Builder $query) => $query->whereIn('kind', array_map(fn (ExamKind $kind) => $kind->value, $kinds)))
            ->orderBy('submitted_at')
            ->get();
    }
}
