<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\RecruitmentRound;
use App\Models\RuleSet;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Support\ProgramContext;
use App\Support\Rules\RuleCatalog;
use App\Support\Students\StudentRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Settings pages over the demo data: accounts (K-099), institution profile
 * and data protection officer (K-100), rule sets (K-101).
 */
class SettingsPagesTest extends TestCase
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

    private function activeRuleSet(): RuleSet
    {
        Once::flush();

        return ProgramContext::ruleSet();
    }

    public function test_only_management_opens_the_settings_pages(): void
    {
        foreach (['guru1', 'asrama', '1410001'] as $username) {
            $this->actingAs($this->user($username));
            $this->get(route('users.index'))->assertForbidden();
            $this->get(route('institution.edit'))->assertForbidden();
        }

        $this->actingAs($this->user('admin'))
            ->get(route('users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->where('tab', 'staf')
                ->where('counts.siswa', User::query()->where('role', 'siswa')->count())
                // The admin cannot manage or grant the head's account.
                ->where('users.data.0.role', 'pimpinan')
                ->where('users.data.0.canManage', false)
                ->where('roles.0.value', 'pimpinan')
                ->where('roles.0.assignable', false));

        $this->get(route('users.index', ['tab' => 'siswa', 'cari' => '1410001']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.username', '1410001')
                ->whereNot('users.data.0.student', null));

        $this->get(route('institution.edit'))->assertInertia(fn (Assert $page) => $page
            ->component('settings-institution/index')
            ->where('privacy.canEdit', false)
            ->where('programs.0.ruleSets.0.isActive', true)
            ->where('programs.0.ruleSets.0.canDelete', false));
    }

    public function test_a_staff_account_is_created_with_a_one_time_password_that_works(): void
    {
        $this->actingAs($this->user('admin'));

        $this->post(route('users.store'), [
            'name' => 'Sensei Baru',
            'username' => 'Guru.Baru',
            'role' => 'guru',
            'email' => 'guru.baru@example.test',
        ])->assertRedirect()->assertSessionHas('inertia.flash_data.credentials');

        $password = session('inertia.flash_data.credentials')['password'];
        $created = $this->user('guru.baru');
        $this->assertSame(UserRole::Guru, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'subject_id' => $created->id]);

        // The admin cannot create or promote to the head's role.
        $this->post(route('users.store'), ['name' => 'X', 'username' => 'kepala2', 'role' => 'pimpinan'])->assertForbidden();
        $this->put(route('users.update', $created), ['name' => 'Sensei Baru', 'username' => 'guru.baru', 'role' => 'pimpinan'])->assertForbidden();
        $this->post(route('users.store'), ['name' => 'X', 'username' => '1abc', 'role' => 'guru'])->assertSessionHasErrors('username');
        $this->post(route('users.store'), ['name' => 'X', 'username' => 'guru1', 'role' => 'guru'])->assertSessionHasErrors('username');

        auth()->logout();
        $this->post(route('login.store'), ['username' => 'guru.baru', 'password' => $password])->assertRedirect();
        $this->assertAuthenticatedAs($created);
    }

    public function test_deactivating_an_account_blocks_login_and_ends_its_sessions(): void
    {
        config(['session.driver' => 'database']);
        $guru = $this->user('guru1');
        DB::table('sessions')->insert(['id' => 'sesi-guru1', 'user_id' => $guru->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->user('admin'));

        $this->post(route('users.status', $guru), ['active' => '0'])->assertSessionHasErrors('reason');
        $this->post(route('users.status', $this->user('pimpinan')), ['active' => '0', 'reason' => 'x'])->assertForbidden();
        $this->post(route('users.reset-password', $this->user('pimpinan')))->assertForbidden();
        $this->post(route('users.status', $this->user('admin')), ['active' => '0', 'reason' => 'x'])->assertSessionHasErrors('reason');

        $this->post(route('users.status', $guru), ['active' => '0', 'reason' => 'Tidak lagi mengajar'])->assertRedirect();
        $guru->refresh();
        $this->assertFalse($guru->is_active);
        $this->assertSame('Tidak lagi mengajar', $guru->deactivated_reason);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-guru1']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deactivated', 'subject_id' => $guru->id]);

        auth()->logout();
        $this->post(route('login.store'), ['username' => 'guru1', 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->actingAs($this->user('pimpinan'));
        // The head cannot deactivate or demote their own account.
        $this->post(route('users.status', $this->user('pimpinan')), ['active' => '0', 'reason' => 'x'])->assertSessionHasErrors('reason');
        $this->put(route('users.update', $this->user('pimpinan')), ['name' => 'Kepala', 'username' => 'pimpinan', 'role' => 'admin'])->assertSessionHasErrors('role');

        $this->post(route('users.status', $guru), ['active' => '1'])->assertRedirect();
        $this->assertTrue($guru->refresh()->is_active);
        $this->assertNull($guru->deactivated_at);
    }

    public function test_manual_deactivation_of_a_student_wins_over_guardian_consent(): void
    {
        $student = Student::query()->whereHas('user', fn ($q) => $q->where('is_active', true))->get()
            ->first(fn (Student $student) => ! $student->isMinor());
        $user = $student->user;
        $this->actingAs($this->user('admin'));

        $this->post(route('users.reset-password', $user))->assertSessionHas('inertia.flash_data.credentials');
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.password_reset', 'subject_id' => $student->id]);

        $this->post(route('users.status', $user), ['active' => '0', 'reason' => 'Mengundurkan diri'])->assertRedirect();
        StudentRegistrar::syncAccountActivation($student->refresh());
        $this->assertFalse($user->refresh()->is_active, 'Consent sync must not reactivate a blocked account.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deactivated', 'subject_type' => $student->getMorphClass(), 'subject_id' => $student->id]);

        $this->post(route('users.status', $user), ['active' => '1'])->assertRedirect();
        $this->assertTrue($user->refresh()->is_active);

        // A minor without guardian consent stays inactive after the block is lifted.
        $minor = Student::query()->with('user')->get()
            ->first(fn (Student $student) => $student->isMinor() && $student->user && ! StudentRegistrar::consentAllows($student));

        if ($minor !== null) {
            $this->post(route('users.status', $minor->user), ['active' => '0', 'reason' => 'Uji'])->assertRedirect();
            $this->post(route('users.status', $minor->user), ['active' => '1'])
                ->assertSessionHas('inertia.flash_data.toast.type', 'warning');
            $this->assertFalse($minor->user->refresh()->is_active);
        }
    }

    public function test_the_institution_profile_feeds_letters_and_the_officer_can_read_the_audit_log(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $this->put(route('institution.update'), ['name' => ''])->assertSessionHasErrors('name');
        $this->put(route('institution.update'), [
            'name' => 'LPK Saitama Cabang Demo',
            'license' => 'IZIN/123/2026',
            'address' => 'Jl. Contoh No. 1',
        ])->assertRedirect();
        $this->assertSame('LPK Saitama Cabang Demo', Setting::get('institution.name'));
        $this->assertNull(Setting::get('institution.nib'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.saved']);

        // Only the head names the data protection officer (K-100).
        $this->put(route('institution.privacy'), ['pic_user_id' => $admin->id, 'consent_version' => '2027-01-v2'])->assertForbidden();
        $this->get(route('audit-logs.index'))->assertForbidden();

        $this->actingAs($this->user('pimpinan'));
        $this->put(route('institution.privacy'), ['pic_user_id' => $this->user('guru1')->id, 'consent_version' => '2027-01-v2'])
            ->assertSessionHasErrors('pic_user_id');
        $this->put(route('institution.privacy'), ['pic_user_id' => $admin->id, 'consent_version' => 'versi baru!'])
            ->assertSessionHasErrors('consent_version');
        $this->put(route('institution.privacy'), ['pic_user_id' => $admin->id, 'consent_version' => '2027-01-v2'])->assertRedirect();
        $this->assertSame($admin->id, Setting::get('privacy.pic_user_id'));

        $this->actingAs($admin);
        $this->get(route('audit-logs.index'))->assertOk();
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('navigation', fn ($groups) => collect($groups)->flatMap(fn ($group) => $group['items'])->contains('key', 'log-audit')));
        $this->get(route('institution.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('profile.0.value', 'LPK Saitama Cabang Demo'));
    }

    public function test_a_rule_set_is_edited_through_labelled_fields(): void
    {
        $ruleSet = $this->activeRuleSet();
        $before = $ruleSet->rules;
        $this->actingAs($this->user('admin'));

        $this->get(route('rule-sets.edit', $ruleSet))->assertInertia(fn (Assert $page) => $page
            ->component('settings-institution/rule-set')
            ->where('ruleSet.isActive', true)
            ->has('groups', 9)
            ->where('groups.1.fields.1.key', 'fitness.run_max_seconds')
            ->where('groups.1.fields.1.value', data_get($before, 'fitness.run_max_seconds')));

        $fields = $this->formValues($before);
        $this->put(route('rule-sets.update', $ruleSet), $this->payload($ruleSet, [...$fields, 'math__min_correct' => 99]))
            ->assertSessionHasErrors('rules.math__min_correct');
        $this->put(route('rule-sets.update', $ruleSet), $this->payload($ruleSet, [...$fields, 'discipline__sp2_at' => 80, 'discipline__sp1_at' => 70]))
            ->assertSessionHasErrors('rules.discipline__sp2_at');
        $this->put(route('rule-sets.update', $ruleSet), $this->payload($ruleSet, [...$fields, 'fitness__run_max_seconds' => '11.30']))
            ->assertSessionHasErrors('rules.fitness__run_max_seconds');

        $this->put(route('rule-sets.update', $ruleSet), $this->payload($ruleSet, [
            ...$fields,
            'math__min_correct' => (int) data_get($before, 'math.min_correct') + 1,
            'fitness__run_max_seconds' => '11:30',
            'math__internal_target' => '',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('institution.edit'));

        Once::flush();
        $this->assertSame((int) data_get($before, 'math.min_correct') + 1, ProgramContext::rule('math.min_correct'));
        $this->assertSame(690, $this->activeRuleSet()->rules['fitness']['run_max_seconds']);
        $this->assertArrayNotHasKey('internal_target', $this->activeRuleSet()->rules['math']);
        $this->assertSame(data_get($before, 'readiness.required_documents'), ProgramContext::rule('readiness.required_documents'));

        $log = AuditLog::query()->where('action', 'rule_set.saved')->latest('id')->firstOrFail();
        $this->assertContains('fitness.run_max_seconds: '.data_get($before, 'fitness.run_max_seconds').' → 690', $log->properties['changes']);
    }

    public function test_a_new_version_is_copied_activated_and_the_old_one_closed(): void
    {
        $current = $this->activeRuleSet();
        $this->actingAs($this->user('pimpinan'));

        $this->delete(route('rule-sets.destroy', $current))->assertSessionHasErrors('rule_set');

        $this->post(route('rule-sets.copy', $current))->assertRedirect();
        $copy = RuleSet::query()->latest('id')->firstOrFail();
        $this->assertFalse($copy->is_active);
        $this->assertEquals($current->rules, $copy->rules);

        $this->put(route('rule-sets.update', $copy), $this->payload($copy, [
            ...$this->formValues($copy->rules),
            'attendance__min_percent' => 85,
        ], 'Standar IM Japan 2027'))->assertSessionHasNoErrors();
        Once::flush();
        $this->assertSame((int) data_get($current->rules, 'attendance.min_percent'), ProgramContext::rule('attendance.min_percent'));

        $this->post(route('rule-sets.activate', $copy))->assertRedirect();
        $this->assertSame($copy->id, $this->activeRuleSet()->id);
        Once::flush();
        $this->assertSame(85, ProgramContext::rule('attendance.min_percent'));
        $current->refresh();
        $this->assertFalse($current->is_active);
        $this->assertNotNull($current->effective_until);
        $this->assertSame(1, RuleSet::query()->where('program_id', Program::query()->where('code', 'IM_JAPAN')->value('id'))->where('is_active', true)->count());

        $this->assertDatabaseHas('audit_logs', ['action' => 'rule_set.activated', 'subject_id' => $copy->id]);

        // The active version cannot be deleted; an old one only while no recruitment round uses it.
        $this->delete(route('rule-sets.destroy', $copy))->assertSessionHasErrors('rule_set');
        $usedByRound = RecruitmentRound::query()->where('rule_set_id', $current->id)->exists();
        $response = $this->delete(route('rule-sets.destroy', $current));
        $usedByRound ? $response->assertSessionHasErrors('rule_set') : $response->assertSessionHasNoErrors();
        $this->assertSame($usedByRound, RuleSet::query()->whereKey($current->id)->exists());
    }

    /**
     * The form values a user would see for these rules (keys as rules[x__y]).
     *
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function formValues(array $rules): array
    {
        $values = [];

        foreach (RuleCatalog::fields() as $key => $field) {
            $value = data_get($rules, $key);
            $values[str_replace('.', '__', $key)] = $field['type'] === 'duration' && $value !== null
                ? intdiv($value, 60).':'.str_pad((string) ($value % 60), 2, '0', STR_PAD_LEFT)
                : $value;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function payload(RuleSet $ruleSet, array $rules, ?string $name = null): array
    {
        return [
            'name' => $name ?? $ruleSet->name,
            'source' => $ruleSet->source,
            'effective_from' => $ruleSet->effective_from->toDateString(),
            'notes' => $ruleSet->notes,
            'rules' => $rules,
        ];
    }
}
