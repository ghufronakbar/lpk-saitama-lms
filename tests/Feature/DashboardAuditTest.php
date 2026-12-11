<?php

namespace Tests\Feature;

use App\Enums\LifecycleStatus;
use App\Enums\SelectionStage;
use App\Models\AuditLog;
use App\Models\DisciplineRule;
use App\Models\RecruitmentRound;
use App\Models\ReportCard;
use App\Models\SelectionParticipation;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit\AuditCatalog;
use App\Support\ProgramContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Fase 1E over the demo data: dashboards whose tasks lead somewhere, and
 * the audit log for the head of the LPK.
 */
class DashboardAuditTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    private function props(string $username): array
    {
        $props = [];

        $this->actingAs($this->user($username))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$props) {
                $props = $page->toArray()['props'];
            });

        return $props;
    }

    public function test_head_dashboard_lists_tasks_that_open_the_right_page(): void
    {
        $props = $this->props('pimpinan');

        $this->assertSame('management', $props['view']);
        $keys = collect($props['tasks'])->pluck('key');
        $this->assertContains('sp', $keys);
        $this->assertContains('seleksi', $keys);
        $this->assertSame(
            SelectionParticipation::query()->count() > 0 ? $props['stats']['recommended'] : 0,
            Student::query()->where('lifecycle_status', LifecycleStatus::Direkomendasikan->value)->count(),
        );

        foreach ($props['tasks'] as $task) {
            $this->assertGreaterThan(0, $task['count'], $task['key']);
            $this->get($task['href'])->assertOk();
        }

        $this->get(route('selection.index', ['angkatan' => $props['funnel']['batchId']]))->assertOk();
    }

    public function test_teacher_dashboard_shows_own_classes_with_links(): void
    {
        $props = $this->props('guru1');

        $this->assertSame('teacher', $props['view']);
        $classrooms = collect($props['classrooms']);
        $this->assertContains('138-A', $classrooms->pluck('name'));
        $this->assertNotContains('139-A', $classrooms->pluck('name'));

        foreach ($classrooms->first()['links'] as $href) {
            $this->get($href)->assertOk();
        }

        foreach ($props['tasks'] as $task) {
            $this->get($task['href'])->assertOk();
        }

        // Attention rows stay within the teacher's classes.
        $this->assertEmpty(collect($props['attention'])->pluck('classroom')->diff($classrooms->pluck('name')));
    }

    public function test_student_dashboard_shows_exams_progress_and_points_from_the_rule_set(): void
    {
        $props = $this->props('1390021');

        $this->assertSame('student', $props['view']);
        $this->assertSame((int) ProgramContext::rule('discipline.start_points', 0), $props['profile']['startPoints']);
        $this->assertSame((int) ProgramContext::rule('discipline.sp1_at', 0), $props['profile']['sp1']);
        $this->assertCount(8, $props['readiness']['items']);
        $this->assertNotEmpty($props['exams']);
        $this->assertContains($props['exams'][0]['state'], ['mulai', 'ulang', 'lanjutkan', 'belum_dibuka', 'kertas']);
        $this->assertNotNull($props['report']);

        $this->get(route('report-cards.show', $props['report']['id']))->assertOk();
        $this->get(route('readiness.show', $props['profile']['id']))->assertOk();
        $this->get(route('discipline.index'))->assertOk();
        $this->get(route('discipline.show', $props['profile']['id']))->assertForbidden();
    }

    public function test_audit_log_is_for_the_head_only(): void
    {
        foreach (['admin', 'guru1', 'asrama', '1390021'] as $username) {
            $this->actingAs($this->user($username))->get(route('audit-logs.index'))->assertForbidden();
        }

        $this->actingAs($this->user('pimpinan'))
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('audit-logs/index')
                ->has('logs.data', 50)
                ->has('categories', 3));

        // The head sees the link on a profile; the admin does not.
        $student = $this->student('1390021');
        $this->get(route('students.show', $student))->assertInertia(fn (Assert $page) => $page
            ->where('auditHref', route('audit-logs.index', ['siswa' => '1390021'])));
        $this->actingAs($this->user('admin'))->get(route('students.show', $student))->assertInertia(fn (Assert $page) => $page
            ->where('auditHref', null));
    }

    public function test_audit_log_filters_by_category_user_and_student(): void
    {
        $head = $this->user('pimpinan');
        $this->actingAs($head);

        $this->get(route('audit-logs.index', ['kategori' => 'keputusan']))->assertInertia(fn (Assert $page) => $page
            ->where('logs.data', fn ($logs) => collect($logs)->every(fn ($log) => $log['category'] === 'keputusan')));

        $admin = $this->user('admin');
        $this->get(route('audit-logs.index', ['pengguna' => $admin->id]))->assertInertia(fn (Assert $page) => $page
            ->where('logs.data', fn ($logs) => collect($logs)->isNotEmpty() && collect($logs)->every(fn ($log) => $log['user'] === $admin->name)));

        // A student's trail includes logs about their report cards.
        $card = ReportCard::query()->whereNotNull('finalized_at')->where('finalized_at', '>=', today()->subDays(30))->with('student')->firstOrFail();
        $nis = $card->student->nis;

        $this->get(route('audit-logs.index', ['siswa' => $nis]))->assertInertia(fn (Assert $page) => $page
            ->where('matchedStudents', fn ($names) => collect($names)->contains(fn ($name) => str_contains($name, $nis)))
            ->where('logs.data', fn ($logs) => collect($logs)->contains('action', 'report_card.finalized')
                && collect($logs)->every(fn ($log) => str_contains($log['subject']['label'].' '.$log['subject']['detail'], $nis))));

        $this->get(route('audit-logs.index', ['dari' => today()->addDay()->toDateString()]))->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 0));
    }

    public function test_decisions_are_logged_for_each_student(): void
    {
        $student = $this->student('1400003');

        $this->actingAs($this->user('guru1'))->post(route('discipline.store'), [
            'discipline_rule_id' => DisciplineRule::query()->where('code', 'TERLAMBAT')->value('id'),
            'student_ids' => [$student->id],
            'occurred_on' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertTrue($this->logged('discipline.recorded', $student));

        $this->post(route('interviews.store'), [
            'student_id' => $student->id,
            'conducted_on' => now()->toDateString(),
            'scores' => ['penampilan' => 4, 'sikap' => 4, 'komunikasi' => 3, 'motivasi' => 4, 'rencana_wirausaha' => 3, 'pengetahuan_program' => 3],
        ])->assertRedirect();

        $this->assertTrue($this->logged('interview.recorded', $student));

        // Selection: one entry per student, not one per round.
        $candidates = Student::query()
            ->where('lifecycle_status', LifecycleStatus::Direkomendasikan->value)
            ->whereDoesntHave('selectionParticipations', fn ($query) => $query->whereIn('status', ['terdaftar', 'berjalan']))
            ->take(2)
            ->get();

        $this->actingAs($this->user('admin'))->post(route('selection.store'), [
            'name' => 'Seleksi audit',
            'test_starts_on' => now()->toDateString(),
            'rule_set_id' => ProgramContext::ruleSet()->id,
            'status' => 'berjalan',
        ]);
        $round = RecruitmentRound::query()->where('name', 'Seleksi audit')->firstOrFail();
        $this->post(route('selection.register', $round), ['student_ids' => $candidates->pluck('id')->all()])->assertRedirect();

        foreach ($candidates as $candidate) {
            $this->assertTrue($this->logged('selection.registered', $candidate));
        }

        $participations = SelectionParticipation::query()->where('recruitment_round_id', $round->id)->get();
        $payload = [
            'held_on' => now()->toDateString(),
            'results' => $participations->map(fn ($participation) => ['participation_id' => $participation->id, 'result' => 'lolos'])->all(),
        ];
        $this->put(route('selection.stage', [$round, SelectionStage::Administrasi]), $payload);
        $this->assertSame(2, AuditLog::query()->where('action', 'selection.stage_recorded')->where('created_at', '>=', now()->subMinute())->count());

        // Saving the same results again adds nothing.
        $this->put(route('selection.stage', [$round, SelectionStage::Administrasi]), $payload);
        $this->assertSame(2, AuditLog::query()->where('action', 'selection.stage_recorded')->where('created_at', '>=', now()->subMinute())->count());

        $this->assertSame('keputusan', AuditCatalog::category('selection.stage_recorded'));
    }

    public function test_demo_reset_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('lms:demo-reset', ['--force' => true])
            ->expectsOutputToContain('Ditolak')
            ->assertFailed();

        $this->assertGreaterThan(0, Student::query()->count());
    }

    private function logged(string $action, Student $student): bool
    {
        return AuditLog::query()
            ->where('action', $action)
            ->where('subject_type', $student->getMorphClass())
            ->where('subject_id', $student->id)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();
    }
}
