<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\DisciplineRule;
use App\Models\FitnessTest;
use App\Models\InterviewSession;
use App\Models\Student;
use App\Models\User;
use App\Models\WarningLetter;
use App\Support\Discipline\DisciplineLedger;
use App\Support\Fmd\FitnessStandard;
use App\Support\ProgramContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Fase 1C over the demo data: Friday fitness tests entered per class and
 * read against rule-set targets, mock interviews scored with the rubric,
 * and discipline points that propose a warning letter for the head of the
 * LPK to approve and print.
 */
class FmdDisciplineTest extends TestCase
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

    private function student(string $nis): Student
    {
        return Student::query()->where('nis', $nis)->firstOrFail();
    }

    private function classroom(string $name): Classroom
    {
        return Classroom::query()->where('name', $name)->firstOrFail();
    }

    private function rule(string $code): DisciplineRule
    {
        return DisciplineRule::query()->where('code', $code)->firstOrFail();
    }

    public function test_teacher_enters_run_times_for_a_whole_class(): void
    {
        $teacher = $this->user('guru3');
        $classroom = $this->classroom('141-A');
        $date = now()->toDateString();

        $this->actingAs($teacher)
            ->get(route('fitness.edit', ['kelas' => $classroom->id, 'tanggal' => $date]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('fitness/edit')
                ->where('classroomId', (string) $classroom->id)
                ->where('measures.0.type', 'lari_2400m')
                ->where('measures.0.target', 720)
                ->has('students', 24));

        $ids = $classroom->enrollments()->where('status', 'aktif')->orderBy('student_id')->pluck('student_id')->all();
        $this->assertGreaterThanOrEqual(20, count($ids));

        // Any of the ways a teacher types a time: 11:45, 12.05, 1230.
        $typed = ['11:45', '12.05', '1230', "11'58"];
        $values = [];

        foreach ($ids as $i => $id) {
            $values[$id] = ['lari_2400m' => $typed[$i % 4], 'push_up' => (string) (30 + $i)];
        }

        $values[$ids[23]]['lari_2400m'] = '';

        $this->put(route('fitness.update'), [
            'classroom_id' => $classroom->id,
            'tested_on' => $date,
            'types' => ['lari_2400m', 'push_up'],
            'values' => $values,
        ])->assertRedirect(route('fitness.edit', ['kelas' => $classroom->id, 'tanggal' => $date]));

        $runs = FitnessTest::query()->where('test_type', 'lari_2400m')->whereDate('tested_on', $date)->pluck('value', 'student_id');
        $this->assertCount(23, $runs);
        $this->assertEquals(705, $runs[$ids[0]]);
        $this->assertEquals(725, $runs[$ids[1]]);
        $this->assertEquals(750, $runs[$ids[2]]);
        $this->assertEquals(718, $runs[$ids[3]]);
        $this->assertSame('detik', FitnessTest::query()->where('student_id', $ids[0])->where('test_type', 'lari_2400m')->whereDate('tested_on', $date)->value('unit'));
        $this->assertTrue(AuditLog::query()->where('action', 'fitness.recorded')->exists());

        // The student's chart ends at today's run, with the 12:00 target.
        $this->get(route('fitness.show', $ids[0]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('fitness/show')
                ->where('measures.0.target', 720)
                ->where('measures.0.lowerIsBetter', true)
                ->where('series.lari_2400m', fn ($points) => collect($points)->last()['value'] == 705));

        $this->assertTrue(FitnessStandard::meets(FitnessStandard::measure('lari_2400m'), 705));
        $this->assertFalse(FitnessStandard::meets(FitnessStandard::measure('lari_2400m'), 750));

        // A blank cell deletes that day's value.
        $this->put(route('fitness.update'), [
            'classroom_id' => $classroom->id,
            'tested_on' => $date,
            'types' => ['lari_2400m'],
            'values' => [$ids[0] => ['lari_2400m' => '']],
        ])->assertRedirect();
        $this->assertFalse(FitnessTest::query()->where('student_id', $ids[0])->where('test_type', 'lari_2400m')->whereDate('tested_on', $date)->exists());
    }

    public function test_bad_fitness_input_is_rejected_per_cell(): void
    {
        $classroom = $this->classroom('140-A');
        $id = $classroom->enrollments()->where('status', 'aktif')->value('student_id');

        $this->actingAs($this->user('guru3'))
            ->from(route('fitness.edit', ['kelas' => $classroom->id]))
            ->put(route('fitness.update'), [
                'classroom_id' => $classroom->id,
                'tested_on' => now()->toDateString(),
                'types' => ['lari_2400m', 'tinggi_badan'],
                'values' => [$id => ['lari_2400m' => '12:75', 'tinggi_badan' => '90']],
            ])
            ->assertSessionHasErrors(["values.{$id}.lari_2400m", "values.{$id}.tinggi_badan"]);

        $this->assertFalse(FitnessTest::query()->whereDate('tested_on', now())->exists());
    }

    public function test_run_target_comes_from_the_rule_set(): void
    {
        $ruleSet = ProgramContext::ruleSet();
        $ruleSet->update(['rules' => array_replace_recursive($ruleSet->rules, ['fitness' => ['run_max_seconds' => 690]])]);
        Once::flush();

        $run = FitnessStandard::measure('lari_2400m');
        $this->assertSame(690.0, (float) $run['target']);
        $this->assertFalse(FitnessStandard::meets($run, 705));
        $this->assertTrue(FitnessStandard::meets($run, 689));
    }

    public function test_student_sees_only_their_own_fitness_page(): void
    {
        $student = $this->student('1400001');
        $other = $this->student('1400002');

        $this->actingAs($student->user)
            ->get(route('fitness.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('fitness/show')
                ->where('isStaff', false)
                ->where('student.id', $student->id));

        $this->get(route('fitness.show', $other))->assertForbidden();
        $this->get(route('fitness.edit'))->assertForbidden();
    }

    public function test_interview_result_follows_the_rubric(): void
    {
        $teacher = $this->user('guru1');
        $student = $this->student('1400004');

        $this->actingAs($teacher)
            ->get(route('interviews.create', ['siswa' => $student->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('interviews/form')
                ->has('criteria', 6)
                ->where('threshold.readyAverage', 3.5)
                ->where('threshold.minScore', 2));

        $good = ['penampilan' => 4, 'sikap' => 4, 'komunikasi' => 3, 'motivasi' => 4, 'rencana_wirausaha' => 3, 'pengetahuan_program' => 3];

        $this->post(route('interviews.store'), [
            'student_id' => $student->id,
            'conducted_on' => now()->toDateString(),
            'scores' => $good,
            'feedback' => 'Bagus.',
        ])->assertRedirect();

        $session = InterviewSession::query()->where('student_id', $student->id)->latest('id')->firstOrFail();
        $this->assertSame('siap', $session->result);
        $this->assertEquals(3.5, $session->total_score);

        // A 1 in any criterion keeps the student in practice even with a high average.
        $this->put(route('interviews.update', $session), [
            'student_id' => $student->id,
            'conducted_on' => now()->toDateString(),
            'scores' => [...$good, 'penampilan' => 5, 'sikap' => 5, 'motivasi' => 5, 'komunikasi' => 1],
            'feedback' => 'Latih komunikasi.',
        ])->assertRedirect();
        $this->assertSame('perlu_latihan', $session->fresh()->result);

        // Missing scores are refused.
        $this->post(route('interviews.store'), [
            'student_id' => $student->id,
            'conducted_on' => now()->toDateString(),
            'scores' => ['penampilan' => 6],
        ])->assertSessionHasErrors(['scores.penampilan', 'scores.sikap']);

        // Another teacher may not edit it; the student reads it.
        $this->actingAs($this->user('guru2'))->put(route('interviews.update', $session), [
            'student_id' => $student->id,
            'conducted_on' => now()->toDateString(),
            'scores' => $good,
        ])->assertForbidden();

        $this->actingAs($student->user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('interviews/student')
                ->where('sessions.0.result', 'perlu_latihan')
                ->where('sessions.0.feedback', 'Latih komunikasi.'));
        $this->get(route('interviews.create'))->assertForbidden();
    }

    public function test_violation_reaching_twenty_points_proposes_sp1_for_approval(): void
    {
        $student = $this->student('1400003');
        $this->assertSame(22, DisciplineLedger::balance($student));

        $this->actingAs($this->user('guru1'))
            ->post(route('discipline.store'), [
                'discipline_rule_id' => $this->rule('TERLAMBAT')->id,
                'student_ids' => [$student->id],
                'occurred_on' => now()->toDateString(),
                'note' => 'Terlambat 15 menit.',
            ])
            ->assertRedirect()
            ->assertInertiaFlash('toast.type', 'warning');

        $letter = WarningLetter::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('SP1', $letter->level);
        $this->assertSame('diajukan', $letter->status);
        $this->assertSame(20, $letter->points_at_issue);
        $this->assertStringContainsString('Terlambat masuk kelas ('.now()->translatedFormat('j M').', −2)', $letter->reason);

        // Recording again does not propose the same level twice.
        $this->post(route('discipline.store'), [
            'discipline_rule_id' => $this->rule('TIDAK_PR')->id,
            'student_ids' => [$student->id],
            'occurred_on' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame(1, WarningLetter::query()->where('student_id', $student->id)->count());

        // Only the head of the LPK decides.
        $this->post(route('warnings.decide', $letter), ['decision' => 'setuju'])->assertForbidden();

        $head = $this->user('pimpinan');
        $this->actingAs($head)
            ->get(route('discipline.index', ['tab' => 'sp']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('discipline/index')
                ->where('can.decide', true)
                ->where('letters.0.status', 'diajukan')
                ->where('summary.pending', 2));

        $this->post(route('warnings.decide', $letter), ['decision' => 'setuju'])->assertRedirect();

        $letter->refresh();
        $this->assertSame('disetujui', $letter->status);
        $this->assertSame($head->id, $letter->approved_by);
        $this->assertSame(now()->toDateString(), $letter->issued_on->toDateString());
        $this->assertTrue(AuditLog::query()->where('action', 'warning.approved')->exists());
        $this->post(route('warnings.decide', $letter), ['decision' => 'tolak', 'note' => 'x'])->assertStatus(409);

        $this->actingAs($this->user('guru1'))
            ->get(route('warnings.print', $letter))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('discipline/warning-print')
                ->where('letter.level', 'SP1')
                ->where('letter.threshold', 20)
                ->where('letter.nextLevel', 'SP2')
                ->where('letter.number', fn ($number) => (bool) preg_match('#^\d{3}/SP1/LPK-SAITAMA/[IVX]+/\d{4}$#', $number))
                ->has('violations', 5)
                ->where('violations.0.rule', 'Tidak hadir tanpa keterangan')
                ->where('violations.4.rule', 'Tidak mengerjakan PR'));
    }

    public function test_rejection_needs_a_reason_and_reproposes_only_after_a_further_drop(): void
    {
        $student = $this->student('1400003');
        $teacher = $this->user('guru1');
        $late = $this->rule('TERLAMBAT');

        $this->actingAs($teacher)->post(route('discipline.store'), [
            'discipline_rule_id' => $late->id,
            'student_ids' => [$student->id],
            'occurred_on' => now()->toDateString(),
        ]);
        $letter = WarningLetter::query()->where('student_id', $student->id)->firstOrFail();

        $this->actingAs($this->user('pimpinan'))
            ->post(route('warnings.decide', $letter), ['decision' => 'tolak'])
            ->assertSessionHasErrors('note');
        $this->post(route('warnings.decide', $letter), ['decision' => 'tolak', 'note' => 'Sudah dipanggil bersama wali.'])->assertRedirect();
        $this->assertSame('ditolak', $letter->fresh()->status);
        $this->assertSame('Sudah dipanggil bersama wali.', $letter->fresh()->decision_note);

        // An achievement and a slip back to 20 do not re-propose; 18 does.
        $this->actingAs($teacher);
        foreach (['BANTU_TEMAN', 'TIDAK_PR'] as $code) {
            $this->post(route('discipline.store'), [
                'discipline_rule_id' => $this->rule($code)->id,
                'student_ids' => [$student->id],
                'occurred_on' => now()->toDateString(),
            ]);
        }
        $this->assertSame(20, DisciplineLedger::balance($student));
        $this->assertSame(1, WarningLetter::query()->where('student_id', $student->id)->count());

        $this->post(route('discipline.store'), [
            'discipline_rule_id' => $late->id,
            'student_ids' => [$student->id],
            'occurred_on' => now()->toDateString(),
        ]);
        $this->assertSame(2, WarningLetter::query()->where('student_id', $student->id)->count());
        $this->assertSame(18, WarningLetter::query()->where('student_id', $student->id)->latest('id')->value('points_at_issue'));
    }

    public function test_recording_scopes_follow_the_role(): void
    {
        $dorm = Student::query()->where('lives_in_dorm', true)->where('lifecycle_status', 'aktif')->firstOrFail();
        $day = Student::query()->where('lives_in_dorm', false)->where('lifecycle_status', 'aktif')->firstOrFail();
        $post = fn (string $code, Student $student) => $this->post(route('discipline.store'), [
            'discipline_rule_id' => $this->rule($code)->id,
            'student_ids' => [$student->id],
            'occurred_on' => now()->toDateString(),
        ]);

        $this->actingAs($this->user('asrama'));
        $post('TERLAMBAT', $dorm)->assertForbidden();
        $post('JAM_MALAM', $day)->assertForbidden();
        $post('JAM_MALAM', $dorm)->assertRedirect();
        $this->get(route('discipline.show', $day))->assertForbidden();
        $this->get(route('discipline.index'))->assertInertia(fn (Assert $page) => $page
            ->where('can.dormOnly', true)
            ->where('students', fn ($rows) => collect($rows)->every(fn ($row) => $row['livesInDorm'])));

        $this->actingAs($this->user('guru2'));
        $post('KAMAR_KOTOR', $dorm)->assertForbidden();
        $post('TIDAK_PR', $day)->assertRedirect();
        $this->get(route('discipline-rules.index'))->assertForbidden();

        // A teacher deletes their own record, not someone else's.
        $own = $day->disciplineRecords()->latest('id')->firstOrFail();
        $other = $dorm->disciplineRecords()->latest('id')->firstOrFail();
        $this->delete(route('discipline.destroy', $other))->assertForbidden();
        $this->delete(route('discipline.destroy', $own))->assertRedirect();
        $this->assertTrue(AuditLog::query()->where('action', 'discipline.record_deleted')->exists());
    }

    public function test_catalog_is_managed_by_management(): void
    {
        $this->actingAs($this->user('admin'))
            ->post(route('discipline-rules.store'), [
                'name' => 'Tidur di kelas',
                'type' => 'pelanggaran',
                'points' => 2,
                'applies_to' => 'kelas',
            ])
            ->assertRedirect();

        $rule = DisciplineRule::query()->where('name', 'Tidur di kelas')->firstOrFail();
        $this->assertSame(-2, $rule->points);
        $this->assertSame('TIDUR_DI_KELAS', $rule->code);
        $this->assertSame('ringan', $rule->severity);

        $this->put(route('discipline-rules.update', $rule), [
            'name' => 'Tidur di kelas',
            'type' => 'pelanggaran',
            'points' => 3,
            'severity' => 'sedang',
            'applies_to' => 'kelas',
            'is_active' => '0',
        ])->assertRedirect();
        $this->assertSame(-3, $rule->fresh()->points);
        $this->assertFalse($rule->fresh()->is_active);

        $this->delete(route('discipline-rules.destroy', $rule))->assertRedirect();
        $this->assertNull($rule->fresh());

        // A rule already used is only deactivated.
        $used = $this->rule('TERLAMBAT');
        $this->delete(route('discipline-rules.destroy', $used))->assertRedirect();
        $this->assertFalse($used->fresh()->is_active);
    }

    public function test_student_sees_their_own_points(): void
    {
        $student = $this->student('1400007');

        $this->actingAs($student->user)
            ->get(route('discipline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('discipline/show')
                ->where('isStaff', false)
                ->where('points', 13)
                ->where('standing.level', 'SP1')
                ->where('options', null)
                ->where('letters.0.status', 'disetujui')
                // Chart oldest first, history newest first.
                ->where('chart.0.value', 30)
                ->where('chart.1.value', 25)
                ->where('chart.2.value', 23)
                ->where('timeline.0.rule', 'Sikap tidak sopan')
                ->where('timeline.0.balance', 13)
                ->where('timeline.3.balance', 25));

        $letter = WarningLetter::query()->where('student_id', $student->id)->firstOrFail();
        $this->get(route('warnings.print', $letter))->assertForbidden();
        $this->get(route('discipline.show', $student))->assertForbidden();
    }
}
