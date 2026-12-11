<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamBlueprint;
use App\Models\ExamQuestion;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use App\Support\ProgramContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Fase 1B over the demo data: a teacher builds an exam from a blueprint,
 * students take it on CBT with the server's clock, teachers type paper
 * scores. Pass marks and attempt limits come from the rule set.
 */
class ExamEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function exam(string $title): Exam
    {
        return Exam::query()->where('title', $title)->firstOrFail();
    }

    /** An active student of the class without any attempt in the exam. */
    private function freshStudent(string $classroom, Exam $exam): User
    {
        $classroomId = Classroom::query()->where('name', $classroom)->value('id');
        $studentId = Enrollment::query()
            ->where('classroom_id', $classroomId)
            ->where('status', 'aktif')
            ->whereNotIn('student_id', $exam->attempts()->pluck('student_id'))
            ->whereHas('student.user')
            ->orderByDesc('student_id')
            ->value('student_id');

        return Student::query()->findOrFail($studentId)->user;
    }

    private function startAttempt(User $student, Exam $exam): ExamAttempt
    {
        $this->actingAs($student)->post(route('exams.start', $exam))->assertRedirect();

        return ExamAttempt::query()->where('exam_id', $exam->id)->where('student_id', $student->student->id)->latest('id')->firstOrFail();
    }

    private function answer(ExamAttempt $attempt, int $questionId, ?string $answer): TestResponse
    {
        return $this->postJson(route('attempts.answer', $attempt), ['question_id' => $questionId, 'answer' => $answer]);
    }

    public function test_teacher_builds_an_exam_from_a_blueprint_and_opens_it(): void
    {
        $guru = $this->user('guru1');
        $blueprint = ExamBlueprint::query()->where('code', 'TRYOUT-IMJ-12')->firstOrFail();
        $classroom = Classroom::query()->where('name', '140-B')->firstOrFail();
        $units = CurriculumUnit::query()->pluck('id', 'code');

        $this->actingAs($guru)->post(route('exams.store'), [
            'exam_blueprint_id' => $blueprint->id,
            'classroom_id' => $classroom->id,
            'title' => 'Tryout uji — 140-B',
            'mode' => 'cbt',
            'opens_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'max_attempts' => 3,
            'unit_from' => $units['KANA-H'],
            'unit_to' => $units['BAB-12'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $exam = $this->exam('Tryout uji — 140-B');
        $this->assertSame('draf', $exam->status);
        $this->assertSame([15, 15, 15], $exam->examQuestions()->get()->countBy('section_index')->values()->all());

        // Chapter range: only kana and chapters 1–12 (or questions without a chapter).
        $lastSequence = CurriculumUnit::query()->where('code', 'BAB-12')->value('sequence');
        $this->assertFalse($exam->examQuestions()->with('question.unit')->get()
            ->contains(fn ($row) => $row->question->unit && $row->question->unit->sequence > $lastSequence));

        $this->get(route('exams.show', $exam))->assertInertia(fn (Assert $page) => $page
            ->component('exams/show')
            ->has('sections', 3)
            ->has('sections.0.questions.0.answerKey'));

        $student = $this->freshStudent('140-B', $exam);
        $this->actingAs($student)->get(route('exams.index'))->assertInertia(fn (Assert $page) => $page
            ->component('exams/student')
            ->where('active', fn ($rows) => collect($rows)->doesntContain('title', 'Tryout uji — 140-B')));

        $this->actingAs($guru)->post(route('exams.status', $exam), ['status' => 'dibuka'])->assertRedirect();
        $this->assertSame('dibuka', $exam->fresh()->status);

        $this->actingAs($student)->get(route('exams.index'))->assertInertia(fn (Assert $page) => $page
            ->where('active', fn ($rows) => collect($rows)->contains(fn ($row) => $row['title'] === 'Tryout uji — 140-B' && $row['state'] === 'mulai')));
    }

    public function test_student_takes_a_cbt_exam_and_gets_an_automatic_score(): void
    {
        $exam = $this->exam('Tryout bahasa IM Japan #1 — Kelas 140-A');
        $student = $this->user('1400001');

        $this->actingAs($student)->get(route('exams.prepare', $exam))->assertInertia(fn (Assert $page) => $page
            ->component('exams/prepare')
            ->where('canStart', true)
            ->where('attemptsLeft', 3));

        $attempt = $this->startAttempt($student, $exam);
        $this->assertLessThan(2, abs($attempt->deadline_at->diffInSeconds(now()->addMinutes(50))));

        // The CBT page never carries answer keys.
        $this->get(route('attempts.show', $attempt))->assertInertia(fn (Assert $page) => $page
            ->component('exams/take')
            ->has('sections', 3)
            ->missing('sections.0.questions.0.answerKey'));

        // 32 of 45 right = 71% ≥ language_test.pass_percent (70).
        foreach ($exam->examQuestions()->with('question')->get()->values() as $index => $row) {
            $wrong = collect($row->question->options)->pluck('key')->first(fn ($key) => $key !== $row->question->answer_key);
            $this->answer($attempt, $row->question_id, $index < 32 ? $row->question->answer_key : $wrong)->assertOk();
        }

        $this->postJson(route('attempts.tab-switch', $attempt))->assertOk()->assertJson(['count' => 1]);

        $this->post(route('attempts.submit', $attempt))->assertRedirect(route('attempts.result', $attempt));
        $attempt->refresh();
        $this->assertSame('selesai', $attempt->status);
        $this->assertSame(32.0, (float) $attempt->score_raw);
        $this->assertTrue($attempt->passed);
        $this->assertSame(1, $attempt->tab_switch_count);
        $this->assertCount(3, $attempt->section_scores);

        // Answers are locked after submitting.
        $this->answer($attempt, $exam->examQuestions()->value('question_id'), 'A')->assertStatus(409);

        // No review while the exam is open (classmates have not taken it yet)…
        $this->get(route('attempts.result', $attempt))->assertInertia(fn (Assert $page) => $page
            ->component('exams/result')
            ->has('review', 0)
            ->whereNot('reviewNote', null));

        // …but there is once the teacher closes it.
        $this->actingAs($this->user('guru2'))->post(route('exams.status', $exam), ['status' => 'ditutup']);
        $this->actingAs($student)->get(route('attempts.result', $attempt))->assertInertia(fn (Assert $page) => $page
            ->has('review', 3)
            ->has('review.0.questions.0.answerKey'));
    }

    public function test_attempt_limit_comes_from_the_rule_set(): void
    {
        $ruleSet = ProgramContext::ruleSet();
        $ruleSet->update(['rules' => array_replace_recursive($ruleSet->rules, ['language_test' => ['max_attempts' => 2]])]);
        Once::flush();

        $this->actingAs($this->user('guru1'))->get(route('exams.index'))->assertInertia(fn (Assert $page) => $page
            ->component('exams/index')
            ->where('options.blueprints', fn ($blueprints) => collect($blueprints)->firstWhere('kind', 'tryout_imjapan')['defaultAttempts'] === 2
                && collect($blueprints)->firstWhere('kind', 'kuis_bab')['defaultAttempts'] === 1));

        $exam = $this->exam('Tryout bahasa IM Japan #1 — Kelas 140-A');
        $exam->update(['max_attempts' => 1]);
        $student = $this->user('1400001');

        $attempt = $this->startAttempt($student, $exam);
        $this->post(route('attempts.submit', $attempt));

        $this->post(route('exams.start', $exam))->assertRedirect(route('exams.prepare', $exam));
        $this->assertSame(1, $exam->attempts()->where('student_id', $student->student->id)->count());
        $this->get(route('exams.prepare', $exam))->assertInertia(fn (Assert $page) => $page
            ->where('canStart', false)
            ->where('blockedReason', 'Batas percobaan sudah habis.'));
    }

    public function test_the_server_clock_closes_attempts(): void
    {
        $exam = $this->exam('Tryout bahasa IM Japan #1 — Kelas 140-A');
        $student = $this->user('1400001');
        $attempt = $this->startAttempt($student, $exam);
        $questionId = $exam->examQuestions()->value('question_id');

        $this->answer($attempt, $questionId, 'A')->assertOk();

        // Within the grace period an answer still counts; after it, it does not.
        $this->travelTo($attempt->deadline_at->addSeconds(10));
        $this->answer($attempt, $questionId, 'B')->assertOk();

        $this->travelTo($attempt->deadline_at->addSeconds(ExamAttempt::GRACE_SECONDS + 5));
        $this->answer($attempt, $questionId, 'C')->assertStatus(409)->assertJson(['expired' => true]);

        $attempt->refresh();
        $this->assertSame('kedaluwarsa', $attempt->status);
        $this->assertTrue($attempt->submitted_at->equalTo($attempt->deadline_at));
        $this->assertSame('B', $attempt->answers()->value('answer'));

        // An abandoned attempt is scored lazily when the teacher opens the exam.
        $other = $this->freshStudent('140-A', $exam);
        $this->travelBack();
        $second = $this->startAttempt($other, $exam);
        $this->travelTo($second->deadline_at->addMinutes(5));
        $this->actingAs($this->user('guru2'))->get(route('exams.show', $exam))->assertOk();
        $this->assertSame('kedaluwarsa', $second->fresh()->status);
    }

    public function test_locked_sections_and_the_audio_play_limit(): void
    {
        $exam = $this->exam('Contoh JFT-Basic — Kelas 139-A');
        $student = $this->freshStudent('139-A', $exam);
        $attempt = $this->startAttempt($student, $exam);
        $bySection = $exam->examQuestions()->with('question')->get()->groupBy('section_index');
        $listening = $bySection[2]->first(fn ($row) => $row->question->audio_source === 'tts');

        $this->assertNotNull($listening);
        $this->answer($attempt, $bySection[0]->first()->question_id, 'A')->assertOk();
        $this->answer($attempt, $bySection[1]->first()->question_id, 'A')->assertStatus(409)->assertJson(['sectionClosed' => true]);

        $this->postJson(route('attempts.next-section', $attempt), ['from' => 0])->assertOk()->assertJson(['currentSection' => 1]);
        $this->postJson(route('attempts.next-section', $attempt), ['from' => 1])->assertOk()->assertJson(['currentSection' => 2]);
        // A repeated tap with an old section number does not skip a section.
        $this->postJson(route('attempts.next-section', $attempt), ['from' => 1])->assertOk()->assertJson(['currentSection' => 2]);

        // No going back once a section is left.
        $this->answer($attempt, $bySection[0]->first()->question_id, 'B')->assertStatus(409);

        // The blueprint allows one play; reloading the page does not reset it.
        $this->postJson(route('attempts.play', $attempt), ['question_id' => $listening->question_id])->assertOk()->assertJson(['allowed' => true, 'plays' => 1]);
        $this->postJson(route('attempts.play', $attempt), ['question_id' => $listening->question_id])->assertStatus(409)->assertJson(['allowed' => false]);
        $this->get(route('attempts.show', $attempt))->assertInertia(fn (Assert $page) => $page
            ->where('attempt.currentSection', 2)
            ->where("plays.{$listening->question_id}", 1));
    }

    public function test_teacher_types_paper_scores(): void
    {
        $exam = $this->exam('Tryout bahasa IM Japan #1 — Kelas 140-A');
        $guru = $this->user('guru2');
        [$first, $second] = Enrollment::query()->where('classroom_id', $exam->classroom_id)->where('status', 'aktif')
            ->whereNotIn('student_id', $exam->attempts()->pluck('student_id'))->limit(2)->pluck('student_id')->all();

        $this->actingAs($guru)->get(route('exams.paper', $exam))->assertInertia(fn (Assert $page) => $page
            ->component('exams/paper')
            ->has('sections', 3));

        $this->put(route('exams.paper.update', $exam), ['scores' => [
            $first => [12, 10, 9],   // 31/45 = 68,9% → below 70%
            $second => [15, 14, 12], // 41/45
        ]])->assertRedirect()->assertSessionHasNoErrors();

        $one = $exam->attempts()->where('student_id', $first)->firstOrFail();
        $this->assertSame('kertas', $one->mode);
        $this->assertSame($guru->id, $one->entered_by);
        $this->assertSame(31.0, (float) $one->score_raw);
        $this->assertFalse($one->passed);
        $this->assertSame(10, $one->section_scores[1]['correct']);
        $this->assertTrue($exam->attempts()->where('student_id', $second)->value('passed'));

        // More than the section has → rejected, nothing changes.
        $this->put(route('exams.paper.update', $exam), ['scores' => [$first => [16, 0, 0]]])->assertSessionHasErrors();
        $this->assertSame(31.0, (float) $one->fresh()->score_raw);

        // Updating keeps one paper attempt; clearing the row removes it.
        $this->put(route('exams.paper.update', $exam), ['scores' => [$first => [13, 10, 9], $second => ['', '', '']]]);
        $this->assertSame(32.0, (float) $one->fresh()->score_raw);
        $this->assertSame(1, $exam->attempts()->where('student_id', $first)->count());
        $this->assertFalse($exam->attempts()->where('student_id', $second)->exists());

        $this->get(route('exams.print', $exam))->assertInertia(fn (Assert $page) => $page
            ->component('exams/print')
            ->has('sections', 3)
            ->has('students'));
    }

    public function test_question_bank_form(): void
    {
        $this->actingAs($this->user('guru1'));
        $base = [
            'category' => 'menyimak', 'type' => 'pilihan_ganda', 'difficulty' => 1,
            'prompt' => '{会社|かいしゃ}は どこですか。',
            // The empty box B is dropped: C becomes B and the ticked key follows it.
            'options' => ['えき', '', 'こうじょう', 'びょういん'],
            'answer_key' => 'C',
            'audio_source' => 'tts',
        ];

        $this->post(route('questions.store'), $base)->assertSessionHasErrors('audio_script');
        $this->post(route('questions.store'), ['prompt' => '{会社|かいしゃ は'] + $base)->assertSessionHasErrors('prompt');

        $this->post(route('questions.store'), $base + ['audio_script' => '男：かいしゃは こうじょうの となりです。'])->assertSessionHasNoErrors();
        $question = Question::query()->latest('id')->firstOrFail();
        $this->assertSame(['A', 'B', 'C'], array_column($question->options, 'key'));
        $this->assertSame('B', $question->answer_key);
        $this->assertSame('こうじょう', $question->options[1]['text']);

        // A question used in an exam cannot be deleted.
        $used = Exam::query()->firstOrFail()->examQuestions()->value('question_id');
        $this->delete(route('questions.destroy', $used));
        $this->assertTrue(Question::query()->whereKey($used)->exists());
        $this->delete(route('questions.destroy', $question))->assertRedirect();
        $this->assertFalse(Question::query()->whereKey($question->id)->exists());
    }

    public function test_access_rules(): void
    {
        Storage::fake('local');
        $exam = $this->exam('Tryout bahasa IM Japan #1 — Kelas 140-A');
        $own = $this->user('1400001');
        $outsider = $this->user('1410001'); // class 141-A
        $attempt = $this->startAttempt($own, $exam);

        $this->actingAs($outsider);
        $this->get(route('exams.show', $exam))->assertForbidden();
        $this->get(route('exams.print', $exam))->assertForbidden();
        $this->get(route('blueprints.index'))->assertForbidden();
        $this->get(route('exams.prepare', $exam))->assertNotFound();
        $this->get(route('attempts.show', $attempt))->assertForbidden();
        $this->get(route('attempts.result', $attempt))->assertForbidden();
        $this->answer($attempt, $exam->examQuestions()->value('question_id'), 'A')->assertForbidden();

        // Question files: only for students of the class of an open exam.
        // Papers are drawn at random, so pick a question no exam the outsider
        // can see also uses.
        $visible = Exam::query()->where('status', '!=', 'draf')->forStudent($outsider->student)->pluck('id');
        $question = Question::query()->findOrFail($exam->examQuestions()
            ->whereNotIn('question_id', ExamQuestion::query()->whereIn('exam_id', $visible)->select('question_id'))
            ->value('question_id'));
        Storage::disk('local')->put("questions/{$question->id}/gambar.png", 'png');
        $question->update(['image_path' => "questions/{$question->id}/gambar.png"]);
        $this->get(route('questions.image', $question))->assertForbidden();
        $this->actingAs($own)->get(route('questions.image', $question))->assertOk();

        // Blueprints: management edits, teachers only look.
        $payload = [
            'name' => 'Kuis uji', 'kind' => 'kuis_bab', 'duration_minutes' => 10, 'scoring_mode' => 'persentase',
            'navigation' => 'bebas', 'audio_play_limit' => 1, 'pass_percent' => 70,
            'sections' => [['name' => 'A', 'categories' => ['kana'], 'question_count' => 5, 'minutes' => 8], ['name' => 'B', 'categories' => ['kosakata'], 'question_count' => 5, 'minutes' => 8]],
        ];
        $this->actingAs($this->user('guru1'))->get(route('blueprints.index'))->assertOk();
        $this->post(route('blueprints.store'), $payload)->assertForbidden();
        $this->actingAs($this->user('admin'))->post(route('blueprints.store'), $payload)->assertSessionHasErrors('duration_minutes');
        $payload['duration_minutes'] = 20;
        $this->post(route('blueprints.store'), $payload)->assertSessionHasNoErrors();
        $this->assertTrue(ExamBlueprint::query()->where('code', 'KUIS-UJI')->exists());
    }
}
