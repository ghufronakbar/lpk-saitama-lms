<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Support\Exams\AttemptPaper;
use App\Support\Exams\ExamScorer;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CBT attempts (K-021). The server owns the clock: the deadline is stored
 * when the attempt starts and every answer is checked against it, so
 * changing the phone's time or reloading the page does not add time.
 * Answers are saved one by one as the student picks them; scoring
 * happens on "Selesai" or, for an abandoned attempt, lazily after the
 * deadline (ExamScorer::closeOverdue).
 */
class ExamAttemptController extends Controller
{
    public function prepare(Request $request, Exam $exam): Response|RedirectResponse
    {
        $student = $this->student($request);
        abort_unless($exam->status !== 'draf' && $exam->includesStudent($student), 404);

        ExamScorer::closeOverdue($exam, $student->id);
        $exam->load('blueprint')->loadCount('examQuestions');

        $attempts = $exam->attempts()->where('student_id', $student->id)->orderBy('attempt_no')->get();
        $running = $attempts->firstWhere('status', 'berlangsung');

        if ($running) {
            return to_route('attempts.show', $running);
        }

        $blueprint = $exam->blueprint;
        $sections = array_values($blueprint->sections ?? []);
        $hasListening = $exam->examQuestions()->whereHas('question', fn ($query) => $query->whereNotNull('audio_source'))->exists();
        $left = max(0, $exam->max_attempts - $attempts->count());

        return Inertia::render('exams/prepare', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'kindLabel' => $blueprint->kind->label(),
                'description' => $blueprint->description,
                'duration' => $blueprint->duration_minutes,
                'questions' => $exam->exam_questions_count,
                'locked' => $blueprint->navigation === 'terkunci_per_bagian',
                'audioLimit' => $blueprint->audio_play_limit,
                'hasListening' => $hasListening,
                'passRule' => ExamScorer::passRule($blueprint),
                'closesAt' => $exam->closes_at?->translatedFormat('l, j F Y H:i'),
                'endsEarly' => $exam->closes_at !== null && $exam->closes_at->lessThan(now()->addMinutes($blueprint->duration_minutes)),
                'sections' => array_map(fn (array $section) => [
                    'name' => $section['name'],
                    'count' => (int) $section['question_count'],
                    'minutes' => $section['minutes'] ?? null,
                ], $sections),
            ],
            'attemptsUsed' => $attempts->count(),
            'attemptsLeft' => $left,
            'canStart' => $exam->acceptsAttempts() && $left > 0 && $exam->exam_questions_count > 0,
            'blockedReason' => match (true) {
                $exam->mode === 'kertas' => 'Ujian ini dikerjakan di kertas. Nilainya diinput guru.',
                $left === 0 => 'Batas percobaan sudah habis.',
                $exam->status === 'ditutup' || ($exam->closes_at && $exam->closes_at->isPast()) => 'Ujian sudah ditutup.',
                $exam->opens_at?->isFuture() === true => 'Ujian dibuka '.$exam->opens_at->translatedFormat('l, j F H:i').'.',
                default => null,
            },
        ]);
    }

    public function start(Request $request, Exam $exam): RedirectResponse
    {
        $student = $this->student($request);
        abort_unless($exam->status !== 'draf' && $exam->includesStudent($student), 404);

        ExamScorer::closeOverdue($exam, $student->id);
        $exam->load('blueprint');

        $running = $exam->attempts()->where('student_id', $student->id)->where('status', 'berlangsung')->first();

        if ($running) {
            return to_route('attempts.show', $running);
        }

        $used = $exam->attempts()->where('student_id', $student->id)->count();

        if (! $exam->acceptsAttempts() || $used >= $exam->max_attempts || ! $exam->examQuestions()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Ujian ini tidak bisa dimulai sekarang.']);

            return to_route('exams.prepare', $exam);
        }

        $now = now();
        $deadline = $now->addMinutes($exam->blueprint->duration_minutes);

        if ($exam->closes_at !== null && $exam->closes_at->lessThan($deadline)) {
            $deadline = $exam->closes_at;
        }

        try {
            $attempt = DB::transaction(fn () => ExamAttempt::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'attempt_no' => $used + 1,
                'mode' => 'cbt',
                'started_at' => $now,
                'deadline_at' => $deadline,
                'status' => 'berlangsung',
                'current_section' => 0,
                'section_started_at' => $now,
            ]));
        } catch (QueryException) {
            // Double tap on "Mulai": the unique (exam, student, attempt_no) index wins.
            $attempt = $exam->attempts()->where('student_id', $student->id)->where('status', 'berlangsung')->firstOrFail();
        }

        return to_route('attempts.show', $attempt);
    }

    public function show(Request $request, ExamAttempt $attempt): Response|RedirectResponse
    {
        $this->own($request, $attempt);

        if (! $attempt->isRunning() || $this->expireIfOverdue($attempt)) {
            return to_route('attempts.result', $attempt);
        }

        $attempt->load('exam.blueprint', 'answers');
        $this->syncSection($attempt);
        $blueprint = $attempt->exam->blueprint;

        return Inertia::render('exams/take', [
            'attempt' => [
                'id' => $attempt->id,
                'no' => $attempt->attempt_no,
                'deadline' => $attempt->deadline_at->toIso8601String(),
                'serverNow' => now()->toIso8601String(),
                'currentSection' => $attempt->current_section,
                'sectionDeadline' => $this->sectionDeadline($attempt)?->toIso8601String(),
                'tabSwitches' => $attempt->tab_switch_count,
            ],
            'exam' => [
                'title' => $attempt->exam->title,
                'locked' => $blueprint->navigation === 'terkunci_per_bagian',
                'audioLimit' => $blueprint->audio_play_limit,
            ],
            'sections' => AttemptPaper::sections($attempt->exam, $attempt),
            'answers' => (object) $attempt->answers->whereNotNull('answer')->pluck('answer', 'question_id')->all(),
            'plays' => (object) $attempt->answers->where('audio_plays', '>', 0)->pluck('audio_plays', 'question_id')->all(),
        ]);
    }

    public function answer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);
        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'answer' => ['nullable', 'string', 'max:255'],
        ]);

        if ($blocked = $this->blocked($attempt, (int) $data['question_id'])) {
            return $blocked;
        }

        $answer = ExamAnswer::query()->firstOrNew(['exam_attempt_id' => $attempt->id, 'question_id' => $data['question_id']]);
        $answer->answer = filled($data['answer'] ?? null) ? trim($data['answer']) : null;
        $answer->answered_at = now();
        $answer->save();

        return response()->json(['saved' => true]);
    }

    /** Counts an audio play; refuses once the blueprint's limit is reached. */
    public function play(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);
        $data = $request->validate(['question_id' => ['required', 'integer']]);

        if ($blocked = $this->blocked($attempt, (int) $data['question_id'])) {
            return $blocked;
        }

        $limit = (int) $attempt->exam->blueprint->audio_play_limit;
        $answer = ExamAnswer::query()->firstOrCreate(['exam_attempt_id' => $attempt->id, 'question_id' => $data['question_id']]);

        if ($limit > 0 && $answer->audio_plays >= $limit) {
            return response()->json(['allowed' => false, 'plays' => $answer->audio_plays], 409);
        }

        $answer->increment('audio_plays');

        return response()->json(['allowed' => true, 'plays' => $answer->audio_plays]);
    }

    /** The page went to the background (other app, other tab): note it for the teacher. */
    public function tabSwitch(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);

        if ($attempt->isRunning()) {
            $attempt->increment('tab_switch_count');
        }

        return response()->json(['count' => $attempt->tab_switch_count]);
    }

    /** Locked navigation: leave the current section for good. */
    public function nextSection(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);
        $data = $request->validate(['from' => ['required', 'integer', 'min:0']]);

        if (! $attempt->isRunning() || $this->expireIfOverdue($attempt)) {
            return response()->json(['expired' => true], 409);
        }

        $attempt->load('exam.blueprint');
        $this->syncSection($attempt);

        if ($attempt->current_section === (int) $data['from'] && $attempt->current_section < $this->lastSection($attempt)) {
            $attempt->update(['current_section' => $attempt->current_section + 1, 'section_started_at' => now()]);
        }

        return response()->json([
            'currentSection' => $attempt->current_section,
            'sectionDeadline' => $this->sectionDeadline($attempt)?->toIso8601String(),
        ]);
    }

    public function submit(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $this->own($request, $attempt);

        if ($attempt->isRunning() && ! $this->expireIfOverdue($attempt)) {
            ExamScorer::finish($attempt);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Jawaban dikumpulkan.']);
        }

        return to_route('attempts.result', $attempt);
    }

    public function result(Request $request, ExamAttempt $attempt): Response|RedirectResponse
    {
        $user = $request->user();
        $isStaff = $user->hasRole(UserRole::Pimpinan, UserRole::Admin, UserRole::Guru);
        abort_unless($isStaff || $attempt->student_id === $user->student?->id, 403);

        if ($attempt->isRunning() && ! $this->expireIfOverdue($attempt)) {
            return $isStaff ? to_route('exams.show', $attempt->exam_id) : to_route('attempts.show', $attempt);
        }

        $attempt->load(['exam.blueprint', 'student:id,nis,full_name', 'answers', 'enteredBy:id,name']);
        $exam = $attempt->exam;
        $closed = $exam->status === 'ditutup' || ($exam->closes_at !== null && $exam->closes_at->isPast());
        $showReview = $attempt->mode === 'cbt' && ($isStaff || $closed);
        $answers = $attempt->answers->keyBy('question_id');

        $history = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $attempt->student_id)
            ->where('status', '!=', 'berlangsung')
            ->orderBy('attempt_no')
            ->get()
            ->map(fn (ExamAttempt $row) => [
                'id' => $row->id,
                'no' => $row->attempt_no,
                'mode' => $row->mode,
                'percent' => (float) $row->score_percent,
                'passed' => $row->passed,
                'date' => $row->submitted_at?->translatedFormat('j M Y H:i'),
                'current' => $row->id === $attempt->id,
            ]);

        return Inertia::render('exams/result', [
            'attempt' => [
                'id' => $attempt->id,
                'no' => $attempt->attempt_no,
                'mode' => $attempt->mode,
                'status' => $attempt->status,
                'student' => $attempt->student->full_name,
                'nis' => $attempt->student->nis,
                'raw' => (float) $attempt->score_raw,
                'max' => (float) $attempt->score_max,
                'percent' => (float) $attempt->score_percent,
                'scaled' => $attempt->score_scaled,
                'scaleLabel' => ExamScorer::SCALES[$exam->blueprint->scoring_mode]['label'] ?? null,
                'passed' => $attempt->passed,
                'sections' => $attempt->section_scores ?? [],
                'submittedAt' => $attempt->submitted_at?->translatedFormat('l, j F Y H:i'),
                'minutes' => $attempt->started_at && $attempt->submitted_at
                    ? max(1, (int) ceil($attempt->started_at->diffInSeconds($attempt->submitted_at) / 60))
                    : null,
                'tabSwitches' => $attempt->tab_switch_count,
                'enteredBy' => $attempt->enteredBy?->name,
            ],
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'kindLabel' => $exam->blueprint->kind->label(),
                'passRule' => ExamScorer::passRule($exam->blueprint),
            ],
            'history' => $history,
            'isStaff' => $isStaff,
            'reviewNote' => $showReview ? null : ($attempt->mode === 'kertas'
                ? 'Nilai ujian kertas diinput guru per bagian, jadi tidak ada pembahasan per soal.'
                : 'Pembahasan soal terbuka setelah ujian ditutup, supaya soal tidak tersebar ke teman yang belum mengerjakan.'),
            'review' => $showReview ? array_map(fn (array $section) => [
                ...$section,
                'questions' => array_map(fn (array $question) => $question + [
                    'given' => $answers->get($question['id'])?->answer,
                    'correct' => (bool) $answers->get($question['id'])?->is_correct,
                ], $section['questions']),
            ], AttemptPaper::sections($exam, $attempt, true)) : [],
        ]);
    }

    private function student(Request $request): Student
    {
        $student = $request->user()->student;
        abort_if($student === null, 403);

        return $student;
    }

    private function own(Request $request, ExamAttempt $attempt): void
    {
        abort_unless($attempt->student_id === $request->user()->student?->id, 403);
    }

    private function expireIfOverdue(ExamAttempt $attempt): bool
    {
        if (! $attempt->isOverdue()) {
            return false;
        }

        ExamScorer::finish($attempt, 'kedaluwarsa', $attempt->deadline_at);

        return true;
    }

    /**
     * Shared checks of the JSON endpoints: the attempt still runs, the
     * question belongs to the exam and, with locked navigation, to the
     * section the student is in.
     */
    private function blocked(ExamAttempt $attempt, int $questionId): ?JsonResponse
    {
        if (! $attempt->isRunning() || $this->expireIfOverdue($attempt)) {
            return response()->json(['expired' => true, 'message' => 'Waktu ujian sudah habis.'], 409);
        }

        $attempt->load('exam.blueprint');
        $examQuestion = $attempt->exam->examQuestions()->where('question_id', $questionId)->first();
        abort_if($examQuestion === null, 422, 'Soal bukan bagian dari ujian ini.');

        if ($attempt->exam->blueprint->navigation === 'terkunci_per_bagian') {
            $this->syncSection($attempt);

            if ($examQuestion->section_index !== $attempt->current_section) {
                return response()->json([
                    'sectionClosed' => true,
                    'currentSection' => $attempt->current_section,
                    'sectionDeadline' => $this->sectionDeadline($attempt)?->toIso8601String(),
                    'message' => 'Bagian ini sudah ditutup.',
                ], 409);
            }
        }

        return null;
    }

    /**
     * With locked navigation a section with its own minutes closes by
     * itself; the next one starts when the previous one ended, so time
     * keeps running while the phone is off.
     */
    private function syncSection(ExamAttempt $attempt): void
    {
        if ($attempt->exam->blueprint->navigation !== 'terkunci_per_bagian') {
            return;
        }

        $changed = false;

        while ($attempt->current_section < $this->lastSection($attempt)) {
            $ends = $this->sectionDeadline($attempt);

            if ($ends === null || $ends->greaterThan(now()) || $ends->greaterThanOrEqualTo($attempt->deadline_at)) {
                break;
            }

            $attempt->current_section++;
            $attempt->section_started_at = $ends;
            $changed = true;
        }

        if ($changed) {
            $attempt->save();
        }
    }

    private function sectionDeadline(ExamAttempt $attempt): ?CarbonInterface
    {
        $blueprint = $attempt->exam->blueprint;

        if ($blueprint->navigation !== 'terkunci_per_bagian') {
            return null;
        }

        $minutes = $blueprint->sections[$attempt->current_section]['minutes'] ?? null;

        if ($minutes === null || $attempt->section_started_at === null) {
            return null;
        }

        $ends = $attempt->section_started_at->addMinutes((int) $minutes);

        return $ends->lessThan($attempt->deadline_at) ? $ends : $attempt->deadline_at;
    }

    private function lastSection(ExamAttempt $attempt): int
    {
        return (int) $attempt->exam->examQuestions()->max('section_index');
    }
}
