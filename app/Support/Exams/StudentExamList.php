<?php

namespace App\Support\Exams;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * The exams one student can see (their class or batch, not drafts) with what
 * they can do next: start, retry, continue, wait, or paper only. Shared by the
 * student's exam page and their dashboard.
 */
final class StudentExamList
{
    /** States that still ask something of the student. */
    public const UPCOMING = ['mulai', 'ulang', 'lanjutkan', 'belum_dibuka', 'kertas'];

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(Student $student): Collection
    {
        ExamScorer::closeOverdue(null, $student->id);

        return Exam::query()
            ->forStudent($student)
            ->where('status', '!=', 'draf')
            ->with(['blueprint', 'attempts' => fn ($query) => $query->where('student_id', $student->id)->orderBy('attempt_no')])
            ->withCount('examQuestions')
            ->orderByDesc('opens_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Exam $exam) => self::row($exam));
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Exam $exam): array
    {
        $attempts = $exam->attempts;
        $running = $attempts->firstWhere('status', 'berlangsung');
        $finished = $attempts->where('status', '!=', 'berlangsung');
        $best = $finished->sortByDesc('score_percent')->first();
        $left = max(0, $exam->max_attempts - $attempts->count());

        $state = match (true) {
            $running !== null => 'lanjutkan',
            $exam->mode === 'kertas' => $finished->isEmpty() && $exam->status === 'dibuka' ? 'kertas' : 'selesai',
            $exam->acceptsAttempts() && $left > 0 => $attempts->isEmpty() ? 'mulai' : 'ulang',
            $exam->status === 'dibuka' && $exam->opens_at?->isFuture() => 'belum_dibuka',
            default => 'selesai',
        };

        return [
            'id' => $exam->id,
            'title' => $exam->title,
            'kindLabel' => $exam->blueprint->kind->label(),
            'duration' => $exam->blueprint->duration_minutes,
            'questions' => $exam->exam_questions_count,
            'mode' => $exam->mode,
            'opensAt' => $exam->opens_at?->translatedFormat('D, j M H:i'),
            'closesAt' => $exam->closes_at?->translatedFormat('D, j M H:i'),
            'state' => $state,
            'runningAttemptId' => $running?->id,
            'attemptsLeft' => $left,
            'maxAttempts' => $exam->max_attempts,
            'best' => $best ? [
                'attemptId' => $best->id,
                'percent' => (float) $best->score_percent,
                'scaled' => $best->score_scaled,
                'passed' => $best->passed,
            ] : null,
            'history' => $finished->map(fn (ExamAttempt $attempt) => [
                'id' => $attempt->id,
                'no' => $attempt->attempt_no,
                'percent' => (float) $attempt->score_percent,
                'passed' => $attempt->passed,
                'mode' => $attempt->mode,
                'date' => $attempt->submitted_at?->translatedFormat('j M Y'),
            ])->values(),
        ];
    }
}
