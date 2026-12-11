<?php

namespace App\Support\Readiness;

use App\Enums\DocumentType;
use App\Enums\ExamKind;
use App\Models\Attendance;
use App\Models\ExamAttempt;
use App\Models\FitnessTest;
use App\Models\InterviewSession;
use App\Models\MedicalCheck;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Support\Attendance\Roster;
use App\Support\Discipline\DisciplineLedger;
use App\Support\Fmd\FitnessStandard;
use App\Support\Fmd\InterviewRubric;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Selection readiness (K-024, K-090): a green/yellow/red indicator per
 * student built from the rule set. The system only advises; a teacher or
 * the head of the LPK decides and gives a reason.
 *
 * Each item is "good", "warning", "bad", or "none" (not assessed because
 * the rule set has no threshold for it). Overall: red if any item is bad,
 * yellow if any is a warning, otherwise green.
 */
final class ReadinessIndicator
{
    public const LABELS = ['hijau' => 'Hijau', 'kuning' => 'Kuning', 'merah' => 'Merah'];

    public const ITEMS = [
        'simulasi_matematika' => 'Simulasi matematika',
        'kebugaran' => 'Tes fisik',
        'tryout_bahasa' => 'Tryout bahasa',
        'wawancara' => 'Wawancara tiruan',
        'kehadiran' => 'Kehadiran',
        'poin_disiplin' => 'Poin disiplin',
        'dokumen' => 'Dokumen',
        'pra_mcu' => 'Pra-MCU',
    ];

    /**
     * @return array{overall: string, items: list<array{key: string, label: string, status: string, value: string, target: string, details: list<string>}>}
     */
    public static function forStudent(Student $student): array
    {
        return self::forStudents(collect([$student]))[$student->id];
    }

    /**
     * Readiness for many students with one query per source.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array{overall: string, items: list<array{key: string, label: string, status: string, value: string, target: string, details: list<string>}>}>
     */
    public static function forStudents(Collection $students): array
    {
        $ids = $students->pluck('id');
        EloquentCollection::make($students->all())->loadMissing('currentEnrollment');

        $sources = [
            'math' => self::attempts($ids, [ExamKind::SimulasiMatematika]),
            'tryout' => self::attempts($ids, [ExamKind::TryoutImJapan]),
            'fitness' => FitnessTest::query()->whereIn('student_id', $ids)->orderBy('tested_on')->get()
                ->groupBy('student_id')
                ->map(fn (Collection $tests) => $tests->keyBy(fn (FitnessTest $test) => $test->test_type->value)),
            'interview' => InterviewSession::query()->whereIn('student_id', $ids)->orderBy('conducted_on')->orderBy('id')->get()
                ->groupBy('student_id')->map->last(),
            'attendance' => Attendance::query()
                ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
                ->whereIn('attendances.student_id', $ids)
                ->get(['attendances.student_id', 'attendances.status', 'class_sessions.session_date'])
                ->groupBy('student_id'),
            'points' => Student::query()->whereIn('id', $ids)->withSum('disciplineRecords as points_delta', 'points')->pluck('points_delta', 'id'),
            'documents' => StudentDocument::query()->whereIn('student_id', $ids)->get()->groupBy('student_id'),
            'medical' => MedicalCheck::query()->whereIn('student_id', $ids)->where('type', 'pra_mcu')->orderBy('checked_on')->get()
                ->groupBy('student_id')->map->last(),
        ];

        $result = [];

        foreach ($students as $student) {
            $items = [
                self::math($sources['math'][$student->id] ?? collect()),
                self::fitness($sources['fitness'][$student->id] ?? collect()),
                self::tryout($sources['tryout'][$student->id] ?? collect()),
                self::interview($sources['interview'][$student->id] ?? null),
                self::attendance($student, $sources['attendance'][$student->id] ?? collect()),
                self::discipline(DisciplineLedger::startPoints() + (int) ($sources['points'][$student->id] ?? 0)),
                self::documents($sources['documents'][$student->id] ?? collect()),
                self::medical($sources['medical'][$student->id] ?? null),
            ];

            $statuses = array_column($items, 'status');

            $result[$student->id] = [
                'overall' => match (true) {
                    in_array('bad', $statuses, true) => 'merah',
                    in_array('warning', $statuses, true) => 'kuning',
                    default => 'hijau',
                },
                'items' => $items,
            ];
        }

        return $result;
    }

    /**
     * Snapshot stored with a decision: status and value per item.
     *
     * @param  array{overall: string, items: list<array<string, mixed>>}  $readiness
     * @return array<string, array{status: string, value: string}>
     */
    public static function snapshot(array $readiness): array
    {
        return collect($readiness['items'])
            ->mapWithKeys(fn (array $item) => [$item['key'] => ['status' => $item['status'], 'value' => $item['value']]])
            ->all();
    }

    /**
     * Scored attempts of the given kinds, oldest first, grouped per student.
     *
     * @param  Collection<int, int>  $ids
     * @param  list<ExamKind>  $kinds
     * @return Collection<int, Collection<int, ExamAttempt>>
     */
    private static function attempts(Collection $ids, array $kinds): Collection
    {
        return ExamAttempt::query()
            ->with('exam:id,title')
            ->whereIn('student_id', $ids)
            ->where('status', '!=', 'berlangsung')
            ->whereNotNull('score_raw')
            ->whereHas('exam.blueprint', fn (Builder $query) => $query->whereIn('kind', array_map(fn (ExamKind $kind) => $kind->value, $kinds)))
            ->orderBy('submitted_at')
            ->get()
            ->groupBy('student_id');
    }

    /**
     * The last N math simulations must all reach `math.min_correct`.
     *
     * @param  Collection<int, ExamAttempt>  $attempts
     */
    private static function math(Collection $attempts): array
    {
        $count = (int) ProgramContext::rule('readiness.recent_simulations', 3);
        $min = ProgramContext::rule('math.min_correct');
        $target = $min === null ? 'Tidak ada ambang di rule set' : "≥ {$min} benar di {$count} simulasi terakhir";

        if ($min === null) {
            return self::item('simulasi_matematika', 'none', '—', $target);
        }

        $recent = $attempts->slice(-$count)->values();
        $passed = $recent->filter(fn (ExamAttempt $attempt) => (float) $attempt->score_raw >= (float) $min)->count();
        $value = $recent->isEmpty()
            ? 'Belum ada simulasi'
            : $recent->map(fn (ExamAttempt $attempt) => self::number((float) $attempt->score_raw))->implode(', ')." ({$passed} dari {$recent->count()} lulus)";

        $status = match (true) {
            $recent->isEmpty() || $passed === 0 => 'bad',
            $recent->count() >= $count && $passed === $recent->count() => 'good',
            default => 'warning',
        };

        return self::item('simulasi_matematika', $status, $value, $target);
    }

    /**
     * Latest run, push-up and sit-up against the targets; height and weight
     * are entry requirements, so missing them is red.
     *
     * @param  Collection<string, FitnessTest>  $latest
     */
    private static function fitness(Collection $latest): array
    {
        $details = [];
        $trainableMisses = 0;
        $bodyMiss = false;
        $missingRun = false;

        foreach (FitnessStandard::measures() as $index => $measure) {
            if ($measure['target'] === null) {
                continue;
            }

            $test = $latest[$measure['type']] ?? null;

            if ($test === null) {
                $details[] = "{$measure['label']}: belum ada";
                $missingRun = $missingRun || $index < 3;

                continue;
            }

            $met = FitnessStandard::meets($measure, $test->value);
            $details[] = $measure['label'].': '.FitnessStandard::format($measure['type'], $test->value).' '.($met ? '✓' : '✗');

            if (! $met) {
                $index < 3 ? $trainableMisses++ : $bodyMiss = true;
            }
        }

        if ($details === []) {
            return self::item('kebugaran', 'none', '—', 'Tidak ada target di rule set');
        }

        $status = match (true) {
            $missingRun || $bodyMiss || $trainableMisses >= 2 => 'bad',
            $trainableMisses === 1 => 'warning',
            default => 'good',
        };

        $value = $missingRun ? 'Belum lengkap' : ($trainableMisses + (int) $bodyMiss === 0 ? 'Semua memenuhi' : ($trainableMisses + (int) $bodyMiss).' belum memenuhi');

        return self::item('kebugaran', $status, $value, 'Tes terakhir memenuhi target rule set', $details);
    }

    /**
     * The latest tryout (best attempt) must pass; within 10 points of the
     * pass mark is yellow.
     *
     * @param  Collection<int, ExamAttempt>  $attempts
     */
    private static function tryout(Collection $attempts): array
    {
        $passPercent = ProgramContext::rule('language_test.pass_percent');
        $target = $passPercent === null ? 'Lulus tryout terakhir' : "Lulus tryout terakhir (≥ {$passPercent}%)";

        if ($attempts->isEmpty()) {
            return self::item('tryout_bahasa', 'bad', 'Belum ada tryout', $target);
        }

        $latestExam = $attempts->last()->exam_id;
        $best = $attempts->where('exam_id', $latestExam)->sortByDesc('score_percent')->first();
        $percent = (float) $best->score_percent;

        $status = match (true) {
            (bool) $best->passed => 'good',
            $passPercent !== null && $percent >= (float) $passPercent - 10 => 'warning',
            default => 'bad',
        };

        return self::item('tryout_bahasa', $status, self::number($percent).'% · '.$best->exam->title, $target);
    }

    private static function interview(?InterviewSession $session): array
    {
        $target = InterviewRubric::ruleText();

        if ($session === null) {
            return self::item('wawancara', 'warning', 'Belum pernah', $target);
        }

        return self::item(
            'wawancara',
            $session->result === 'siap' ? 'good' : 'warning',
            self::number((float) $session->total_score).' · '.InterviewRubric::resultLabel($session->result).' ('.$session->conducted_on->translatedFormat('j M').')',
            $target,
        );
    }

    /**
     * Attendance since the current enrollment began.
     *
     * @param  Collection<int, Attendance>  $records
     */
    private static function attendance(Student $student, Collection $records): array
    {
        $min = ProgramContext::rule('attendance.min_percent');
        $since = $student->currentEnrollment?->enrolled_on?->toDateString();
        $records = $since ? $records->filter(fn ($record) => substr((string) $record->session_date, 0, 10) >= $since) : $records;

        if ($min === null || $records->isEmpty()) {
            return self::item('kehadiran', 'none', $records->isEmpty() ? 'Belum ada absensi' : '—', $min === null ? 'Tidak ada ambang di rule set' : "≥ {$min}%");
        }

        $present = $records->filter(fn (Attendance $record) => Roster::isPresent($record->status))->count();
        $rate = round($present / $records->count() * 100, 1);

        $status = match (true) {
            $rate >= (float) $min => 'good',
            $rate >= (float) $min - 10 => 'warning',
            default => 'bad',
        };

        return self::item('kehadiran', $status, self::number($rate)."% dari {$records->count()} sesi", "≥ {$min}%");
    }

    private static function discipline(int $points): array
    {
        $thresholds = DisciplineLedger::thresholds();
        $sp1 = $thresholds['SP1'] ?? null;
        $sp2 = $thresholds['SP2'] ?? null;

        if ($sp1 === null) {
            return self::item('poin_disiplin', 'none', "{$points} poin", 'Tidak ada ambang di rule set');
        }

        $status = match (true) {
            $points > $sp1 => 'good',
            $sp2 === null || $points > $sp2 => 'warning',
            default => 'bad',
        };

        return self::item('poin_disiplin', $status, "{$points} poin", "Di atas ambang SP1 ({$sp1})");
    }

    /**
     * Documents the rule set requires before selection must be verified.
     *
     * @param  Collection<int, StudentDocument>  $documents
     */
    private static function documents(Collection $documents): array
    {
        $required = (array) ProgramContext::rule('readiness.required_documents', []);

        if ($required === []) {
            return self::item('dokumen', 'none', '—', 'Tidak ada daftar dokumen di rule set');
        }

        $byType = $documents->keyBy(fn (StudentDocument $document) => $document->document_type->value);
        $missing = [];
        $unverified = [];

        foreach ($required as $type) {
            $status = $byType->get($type)?->status ?? 'belum';
            $label = DocumentType::tryFrom($type)?->label() ?? $type;

            if (in_array($status, ['belum', 'ditolak'], true)) {
                $missing[] = $label;
            } elseif ($status !== 'terverifikasi') {
                $unverified[] = $label;
            }
        }

        $verified = count($required) - count($missing) - count($unverified);
        $details = [
            ...array_map(fn (string $label) => "{$label}: belum ada", $missing),
            ...array_map(fn (string $label) => "{$label}: belum dicek", $unverified),
        ];

        return self::item(
            'dokumen',
            $missing !== [] ? 'bad' : ($unverified !== [] ? 'warning' : 'good'),
            "{$verified} dari ".count($required).' terverifikasi',
            'Semua dokumen wajib terverifikasi',
            $details,
        );
    }

    private static function medical(?MedicalCheck $check): array
    {
        $target = 'Pra-MCU lolos';

        if ($check === null) {
            return self::item('pra_mcu', 'warning', 'Belum diperiksa', $target);
        }

        return self::item(
            'pra_mcu',
            match ($check->result) {
                'lolos' => 'good',
                'tindak_lanjut' => 'warning',
                default => 'bad',
            },
            (FormOptions::MEDICAL_RESULTS[$check->result] ?? $check->result).' ('.$check->checked_on->translatedFormat('j M Y').')',
            $target,
        );
    }

    /**
     * @param  list<string>  $details
     * @return array{key: string, label: string, status: string, value: string, target: string, details: list<string>}
     */
    private static function item(string $key, string $status, string $value, string $target, array $details = []): array
    {
        return [
            'key' => $key,
            'label' => self::ITEMS[$key],
            'status' => $status,
            'value' => $value,
            'target' => $target,
            'details' => $details,
        ];
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
