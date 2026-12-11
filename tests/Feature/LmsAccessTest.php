<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Smoke tests over the full demo dataset (DatabaseSeeder): every role sees
 * its own dashboard and only the modules it is allowed to open
 * (docs/02-spesifikasi-mvp.md §1.2).
 */
class LmsAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed inside the per-test transaction; the $seed flag only applies
        // when the (shared, in-memory) database is migrated for the first time.
        $this->seed();
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function studentUser(): User
    {
        return User::query()
            ->where('role', UserRole::Siswa->value)
            ->whereHas('student', fn ($query) => $query->where('lifecycle_status', 'aktif'))
            ->firstOrFail();
    }

    public function test_each_role_gets_its_own_dashboard(): void
    {
        $views = [
            'pimpinan' => 'management',
            'admin' => 'management',
            'guru1' => 'teacher',
            'asrama' => 'dorm',
        ];

        foreach ($views as $username => $view) {
            $this->actingAs($this->user($username))
                ->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('dashboard')
                    ->where('view', $view)
                    ->has('navigation'));
        }

        $this->actingAs($this->studentUser())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('view', 'student')
                ->whereNot('profile', null)
                ->has('readiness.items', 8)
                ->has('exams'));
    }

    public function test_management_dashboard_has_demo_data(): void
    {
        $this->actingAs($this->user('pimpinan'))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.activeStudents', fn ($total) => $total > 50)
                ->has('batches', fn ($batches) => $batches->etc())
                ->where('funnel.steps.0.total', fn ($total) => $total > 0)
                ->has('attention'));
    }

    public function test_staff_can_open_the_ready_modules(): void
    {
        $this->actingAs($this->user('admin'));

        $this->get(route('batches.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('batches/index')->has('programs', 3));
        $this->get(route('curriculum.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('curriculum/index')->has('units', 37));
        $this->get(route('students.index', ['status' => 'aktif']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('students/index')->has('students.data'));

        $student = Student::query()->has('milestones')->firstOrFail();

        $this->get(route('students.show', $student))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('students/show')
                ->where('student.nis', $student->nis)
                ->has('milestones'));
    }

    public function test_viewing_a_student_is_audited(): void
    {
        $student = Student::query()->firstOrFail();

        $this->actingAs($this->user('guru1'))->get(route('students.show', $student))->assertOk();

        $this->assertTrue(AuditLog::query()
            ->where('action', 'student.viewed')
            ->where('subject_id', $student->id)
            ->exists());
    }

    public function test_students_can_not_open_staff_modules(): void
    {
        $this->actingAs($this->studentUser());

        $this->get(route('students.index'))->assertForbidden();
        $this->get(route('batches.index'))->assertForbidden();
        $this->get(route('curriculum.index'))->assertOk();
        $this->get('/pengaturan/pengguna')->assertForbidden();

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('navigation', fn ($groups) => collect($groups)
                ->flatMap(fn ($group) => collect($group['items'])->pluck('key'))
                ->doesntContain('siswa')));
    }

    public function test_dorm_supervisor_only_sees_dorm_residents(): void
    {
        $this->actingAs($this->user('asrama'));

        $outside = Student::query()->where('lives_in_dorm', false)->firstOrFail();
        $resident = Student::query()->where('lives_in_dorm', true)->firstOrFail();

        $this->get(route('students.show', $outside))->assertForbidden();
        $this->get(route('students.show', $resident))->assertOk();
        $this->get(route('students.index'))->assertInertia(fn (Assert $page) => $page
            ->where('students.total', Student::query()->where('lives_in_dorm', true)->count()));
    }

    public function test_every_planned_module_has_a_placeholder_page(): void
    {
        $admin = $this->user('admin');

        foreach (config('lms.modules') as $key => $module) {
            if ($module['status'] === 'siap' || ! in_array('admin', $module['roles'], true)) {
                continue;
            }

            $this->actingAs($admin)
                ->get('/'.$module['path'])
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('modules/placeholder')
                    ->where('module.key', $key));
        }
    }
}
