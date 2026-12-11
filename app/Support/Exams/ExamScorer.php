<?php

namespace App\Support\Exams;

use App\Enums\ExamKind;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamBlueprint;
use App\Models\ExamQuestion;
use App\Support\ProgramContext;
use Carbon\CarbonInterface;

/**
 * Scores attempts and decides "lulus".
 *
 * Pass marks come from data, never from code (CLAUDE.md):
 * - simulasi matematika: `math.min_correct` of `math.questions` (35/50),
 *   applied proportionally when an exam has another number of questions;
 * - tryout IM Japan: `language_test.pass_percent` (70%);
 * - JFT-Basic / JLPT mock: the official scale mark (see SCALES), because
 *   those are exam definitions, not LPK thresholds;
 * - anything else: the blueprint's `pass_percent` (none = no verdict).
 */
final class ExamScorer
{
    /** Estimated scaled scores for the mock tests (K-020). */
    public const SCALES = [
        'skala_jft' => ['min' => 10, 'max' => 250, 'pass' => 200, 'label' => 'Skala JFT-Basic 10–250 (A2 = 200)'],
        'skala_jlpt' => ['min' => 0, 'max' => 180, 'pass' => 80, 'label' => 'Skala JLPT 0–180 (lulus N5 = 80)'],
    ];

    /**
     * Checks every answer of a CBT attempt and stores the result.
     */
    public static function finish(ExamAttempt $attempt, string $status = 'selesai', ?CarbonInterface $at = null): ExamAttempt
    {
        $attempt->loadMissing(['exam.blueprint', 'exam.examQuestions.question', 'answers']);
        $answers = $attempt->answers->keyBy('question_id');
        $correctBySection = [];

        foreach ($attempt->exam->examQuestions as $examQuestion) {
            $answer = $answers->get($examQuestion->question_id);
            $isCorrect = AnswerChecker::matches($examQuestion->question, $answer?->answer);

            if ($answer !== null && $answer->is_correct !== $isCorrect) {
                $answer->update(['is_correct' => $isCorrect]);
            }

            $correctBySection[$examQuestion->section_index] = ($correctBySection[$examQuestion->section_index] ?? 0)
                + ($isCorrect ? (float) $examQuestion->points : 0);
        }

        $attempt->fill(self::result($attempt->exam, $correctBySection));
        $attempt->status = $status;
        $attempt->submitted_at = $at ?? now();
        $attempt->save();

        return $attempt;
    }

    /**
     * Attempts whose time ran out without "Selesai" (closed tab, lost
     * signal): score what was saved, as of the deadline. Called lazily when
     * exam pages are opened, so no extra cron job is needed on cPanel.
     */
    public static function closeOverdue(?Exam $exam = null, ?int $studentId = null): int
    {
        $attempts = ExamAttempt::query()
            ->where('status', 'berlangsung')
            ->where('deadline_at', '<', now()->subSeconds(ExamAttempt::GRACE_SECONDS))
            ->when($exam, fn ($query) => $query->where('exam_id', $exam->id))
            ->when($studentId, fn ($query) => $query->where('student_id', $studentId))
            ->get();

        foreach ($attempts as $attempt) {
            self::finish($attempt, 'kedaluwarsa', $attempt->deadline_at);
        }

        return $attempts->count();
    }

    /**
     * Score fields for an attempt, from points earned per section index.
     * Used by CBT scoring and by paper results typed in by a teacher.
     *
     * @param  array<int, float|int>  $earnedBySection
     * @return array{score_raw: float, score_max: float, score_percent: float, score_scaled: ?int, passed: ?bool, section_scores: list<array{index: int, name: string, correct: float, total: float}>}
     */
    public static function result(Exam $exam, array $earnedBySection): array
    {
        $exam->loadMissing(['blueprint', 'examQuestions']);
        $sections = array_values($exam->blueprint->sections ?? []);
        $totals = $exam->examQuestions->groupBy('section_index')
            ->map(fn ($questions) => (float) $questions->sum(fn (ExamQuestion $question) => (float) $question->points));

        $sectionScores = [];

        foreach ($totals->sortKeys() as $index => $total) {
            $sectionScores[] = [
                'index' => (int) $index,
                'name' => $sections[$index]['name'] ?? 'Bagian '.($index + 1),
                'correct' => min($total, (float) ($earnedBySection[$index] ?? 0)),
                'total' => $total,
            ];
        }

        $raw = (float) array_sum(array_column($sectionScores, 'correct'));
        $max = (float) array_sum(array_column($sectionScores, 'total'));
        $percent = $max > 0 ? round($raw / $max * 100, 2) : 0.0;
        $scaled = self::scaled($exam->blueprint->scoring_mode, $percent);

        return [
            'score_raw' => $raw,
            'score_max' => $max,
            'score_percent' => $percent,
            'score_scaled' => $scaled,
            'passed' => self::passed($exam, $raw, $max, $percent, $scaled),
            'section_scores' => $sectionScores,
        ];
    }

    public static function scaled(string $mode, float $percent): ?int
    {
        $scale = self::SCALES[$mode] ?? null;

        return $scale === null ? null : (int) round($scale['min'] + $percent / 100 * ($scale['max'] - $scale['min']));
    }

    public static function passed(Exam $exam, float $raw, float $max, float $percent, ?int $scaled): ?bool
    {
        $blueprint = $exam->blueprint;

        if ($blueprint->kind === ExamKind::SimulasiMatematika) {
            $questions = max(1, (int) ProgramContext::rule('math.questions', 50));
            $minCorrect = (int) ProgramContext::rule('math.min_correct', 35);

            return $max > 0 && $raw / $max >= $minCorrect / $questions - 1e-9;
        }

        if ($blueprint->kind === ExamKind::TryoutImJapan) {
            return $percent >= (float) ProgramContext::rule('language_test.pass_percent', 70);
        }

        if ($scaled !== null) {
            return $scaled >= self::SCALES[$blueprint->scoring_mode]['pass'];
        }

        return $blueprint->pass_percent === null ? null : $percent >= $blueprint->pass_percent;
    }

    /** "35 dari 50 benar (minimal 35)" style rule text for the student. */
    public static function passRule(ExamBlueprint $blueprint): ?string
    {
        return match (true) {
            $blueprint->kind === ExamKind::SimulasiMatematika => 'Lulus bila benar minimal '
                .ProgramContext::rule('math.min_correct', 35).' dari '.ProgramContext::rule('math.questions', 50).' soal',
            $blueprint->kind === ExamKind::TryoutImJapan => 'Lulus bila nilai minimal '.ProgramContext::rule('language_test.pass_percent', 70).'%',
            isset(self::SCALES[$blueprint->scoring_mode]) => self::SCALES[$blueprint->scoring_mode]['label'].', skor perkiraan',
            $blueprint->pass_percent !== null => 'Lulus bila nilai minimal '.$blueprint->pass_percent.'%',
            default => null,
        };
    }

    /** Default number of attempts for a new exam of this blueprint. */
    public static function defaultAttempts(Exam|string $kind): int
    {
        $kind = $kind instanceof Exam ? $kind->blueprint->kind->value : $kind;

        return $kind === ExamKind::TryoutImJapan->value
            ? max(1, (int) ProgramContext::rule('language_test.max_attempts', 3))
            : 1;
    }
}
