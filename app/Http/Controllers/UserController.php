<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use App\Support\Students\StudentRegistrar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login accounts (K-099): staff accounts are created here with a temporary
 * password shown once; student accounts come from the student records and
 * are only searched, reset and (de)activated here. Accounts are never
 * deleted (K-058).
 */
class UserController extends Controller
{
    private const STAFF_ROLES = [UserRole::Pimpinan, UserRole::Admin, UserRole::Guru, UserRole::PembimbingAsrama];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['staf', 'siswa'])],
            'cari' => ['nullable', 'string', 'max:100'],
            'peran' => ['nullable', Rule::in(array_map(fn (UserRole $role) => $role->value, self::STAFF_ROLES))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);
        $tab = $filters['tab'] ?? 'staf';
        $actor = $request->user();

        $query = User::query()
            ->when($tab === 'staf', fn (Builder $query) => $query->where('role', '!=', UserRole::Siswa->value))
            ->when($tab === 'siswa', fn (Builder $query) => $query->where('role', UserRole::Siswa->value))
            ->when($filters['cari'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', '%'.Str::lower($search).'%')
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($tab === 'staf' && ($filters['peran'] ?? null), fn (Builder $query) => $query->where('role', $filters['peran']))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'aktif'));

        $users = $query
            ->with($tab === 'siswa' ? ['student.currentEnrollment.batch', 'student.currentEnrollment.classroom'] : ['homeroomClassrooms:id,name,homeroom_teacher_id'])
            ->orderByRaw($tab === 'staf' ? "case role when 'pimpinan' then 1 when 'admin' then 2 when 'guru' then 3 else 4 end" : 'username desc')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (User $user) => $this->row($user, $actor));

        $counts = User::query()
            ->selectRaw("case when role = 'siswa' then 'siswa' else 'staf' end as tab, count(*) as total")
            ->groupByRaw("case when role = 'siswa' then 'siswa' else 'staf' end")
            ->pluck('total', 'tab');

        return Inertia::render('users/index', [
            'users' => $users,
            'tab' => $tab,
            'filters' => [
                'cari' => $filters['cari'] ?? null,
                'peran' => $filters['peran'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
            'counts' => ['staf' => (int) ($counts['staf'] ?? 0), 'siswa' => (int) ($counts['siswa'] ?? 0)],
            'roles' => collect(self::STAFF_ROLES)
                ->map(fn (UserRole $role) => [
                    'value' => $role->value,
                    'label' => $role->label(),
                    'assignable' => $this->canAssign($actor, $role),
                ])
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $role = UserRole::from($data['role']);
        abort_unless($this->canAssign($request->user(), $role), 403);

        $password = StudentRegistrar::generatePassword(10);

        $user = User::query()->create([
            ...$data,
            'password' => $password,
            'is_active' => true,
        ]);

        AuditLog::record('user.created', $user, ['username' => $user->username, 'role' => $role->label()]);

        Inertia::flash('credentials', [
            'name' => $user->name,
            'username' => $user->username,
            'password' => $password,
            'inactive' => false,
            'audience' => 'staf',
        ]);

        return to_route('users.index', ['tab' => 'staf']);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_if($user->role === UserRole::Siswa, 404);
        abort_unless($this->canManage($actor, $user), 403);

        $data = $this->validated($request, $user);
        $role = UserRole::from($data['role']);

        if ($role !== $user->role) {
            abort_unless($this->canAssign($actor, $role), 403);

            if ($user->is($actor)) {
                throw ValidationException::withMessages(['role' => 'Peran akun sendiri tidak bisa diubah. Minta pimpinan lain mengubahnya.']);
            }

            $this->keepOneHead($user);
        }

        $user->fill($data);
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed !== []) {
            AuditLog::record('user.updated', $user, ['fields' => $changed, 'role' => $user->role->label()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Akun {$user->name} disimpan."]);

        return back();
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->canManage($request->user(), $user), 403);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Ganti password sendiri lewat Pengaturan akun → Keamanan.']);
        }

        $password = StudentRegistrar::generatePassword($user->role === UserRole::Siswa ? 8 : 10);
        $user->update(['password' => $password]);
        $this->endSessions($user);

        $student = $user->student;
        AuditLog::record($student ? 'student.password_reset' : 'user.password_reset', $student ?? $user);

        Inertia::flash('credentials', [
            'name' => $student?->full_name ?? $user->name,
            'username' => $user->username,
            'password' => $password,
            'inactive' => ! $user->is_active,
            'audience' => $student ? 'siswa' : 'staf',
        ]);

        return back();
    }

    /**
     * Deactivate (with a reason) or reactivate an account (K-099).
     */
    public function status(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($this->canManage($actor, $user), 403);

        $data = $request->validate([
            'active' => ['required', 'boolean'],
            'reason' => ['nullable', 'required_if:active,false', 'string', 'max:255'],
        ], ['reason.required_if' => 'Tulis alasan menonaktifkan akun.'], ['reason' => 'alasan']);
        $active = (bool) $data['active'];

        if (! $active) {
            if ($user->is($actor)) {
                throw ValidationException::withMessages(['reason' => 'Akun sendiri tidak bisa dinonaktifkan.']);
            }

            $this->keepOneHead($user);
        }

        $student = $user->student;

        $user->update([
            'deactivated_at' => $active ? null : now(),
            'deactivated_reason' => $active ? null : $data['reason'],
            'is_active' => $active,
        ]);

        if ($student) {
            // Consent for minors still applies when an account is reactivated (K-042).
            StudentRegistrar::syncAccountActivation($student);
        }

        if (! $active) {
            $this->endSessions($user);
        }

        $user->refresh();
        AuditLog::record($active ? 'user.activated' : 'user.deactivated', $student ?? $user, array_filter([
            'reason' => $active ? null : $data['reason'],
            'status' => $active && ! $user->is_active ? 'menunggu persetujuan wali' : null,
        ]));

        $name = $student?->full_name ?? $user->name;
        $message = match (true) {
            ! $active => "Akun {$name} dinonaktifkan dan dikeluarkan dari semua perangkat.",
            $user->is_active => "Akun {$name} aktif kembali.",
            default => "Blokir akun {$name} dicabut, tetapi akun baru aktif setelah persetujuan wali dicatat (siswa di bawah 18 tahun).",
        };

        Inertia::flash('toast', ['type' => $active && ! $user->is_active ? 'warning' : 'success', 'message' => $message]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(User $user, User $actor): array
    {
        $student = $user->student;
        $enrollment = $student?->currentEnrollment;

        return [
            'id' => $user->id,
            'name' => $student?->full_name ?? $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value,
            'roleLabel' => $user->role->label(),
            'isActive' => $user->is_active,
            'deactivatedAt' => $user->deactivated_at?->translatedFormat('j M Y'),
            'deactivatedReason' => $user->deactivated_reason,
            'waitingConsent' => $student !== null && ! $user->is_active && $user->deactivated_at === null,
            'lastLogin' => $user->last_login_at?->translatedFormat('j M Y H:i'),
            'twoFactor' => $user->two_factor_confirmed_at !== null,
            'isSelf' => $user->is($actor),
            'canManage' => $this->canManage($actor, $user),
            'homeroom' => $student ? [] : $user->homeroomClassrooms->pluck('name')->all(),
            'student' => $student ? [
                'id' => $student->id,
                'batch' => $enrollment?->batch?->displayName(),
                'classroom' => $enrollment?->classroom?->name,
                'status' => $student->lifecycle_status->label(),
            ] : null,
        ];
    }

    /**
     * Admins manage every account except the head's (K-099).
     */
    private function canManage(User $actor, User $user): bool
    {
        return $actor->hasRole(UserRole::Pimpinan)
            || ($actor->hasRole(UserRole::Admin) && $user->role !== UserRole::Pimpinan);
    }

    private function canAssign(User $actor, UserRole $role): bool
    {
        return in_array($role, self::STAFF_ROLES, true)
            && ($actor->hasRole(UserRole::Pimpinan) || $role !== UserRole::Pimpinan);
    }

    /**
     * The last active head account can be neither deactivated nor demoted.
     */
    private function keepOneHead(User $user): void
    {
        if ($user->role !== UserRole::Pimpinan || ! $user->is_active) {
            return;
        }

        $others = User::query()
            ->where('role', UserRole::Pimpinan->value)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages(['role' => 'Ini satu-satunya akun pimpinan yang aktif. Buat atau aktifkan akun pimpinan lain dulu.']);
        }
    }

    /**
     * Log the account out everywhere (database sessions only).
     */
    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $user->forceFill(['remember_token' => null])->saveQuietly();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'regex:/^[a-z][a-z0-9._-]{2,29}$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_map(fn (UserRole $role) => $role->value, self::STAFF_ROLES))],
        ], [
            'username.regex' => 'Username 3–30 karakter: huruf kecil, angka, titik, garis bawah, atau strip, diawali huruf.',
            'username.unique' => 'Username sudah dipakai.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ], ['name' => 'nama', 'phone' => 'nomor HP', 'role' => 'peran']);

        return $data;
    }
}
