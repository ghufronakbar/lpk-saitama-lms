<?php

namespace App\Support\Students;

use App\Enums\DocumentType;
use App\Enums\LifecycleStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Creates a student with login account, enrollment, guardian and document
 * checklist. Used by the form and by the Excel/CSV import.
 *
 * - NIS = batch number (3 digits) + sequence (4 digits), e.g. 1430001.
 *   It is also the username (K-033).
 * - The initial password is random and shown once to the admin (K-059).
 * - Students under 18 start with an inactive account until guardian
 *   consent is recorded (K-042).
 * - The temporary password is hashed with a lower bcrypt cost so a 300-row
 *   import fits in one request on shared hosting; Laravel re-hashes it with
 *   the configured cost at first login (hashing.rehash_on_login, K-060).
 */
final class StudentRegistrar
{
    /** Easy to read aloud and type: no 0/o, 1/l/i. */
    private const PASSWORD_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const INITIAL_BCRYPT_ROUNDS = 10;

    /**
     * @param  array<string, mixed>  $profile  validated student columns
     * @param  array{name: string, relationship: string, phone: ?string}|null  $guardian
     * @return array{student: Student, password: string}
     */
    public function register(array $profile, Batch $batch, ?Classroom $classroom, ?array $guardian, ?User $by = null): array
    {
        return DB::transaction(function () use ($profile, $batch, $classroom, $guardian, $by) {
            $nis = $this->nextNis($batch);
            $password = self::generatePassword();
            $joinedOn = isset($profile['joined_on']) ? CarbonImmutable::parse($profile['joined_on']) : now()->startOfDay();
            $isMinor = CarbonImmutable::parse($profile['birth_date'])->age < 18;

            $user = User::query()->create([
                'name' => $profile['full_name'],
                'username' => $nis,
                'email' => $profile['email'] ?? null,
                'password' => self::hashInitialPassword($password),
                'role' => UserRole::Siswa,
                'is_active' => ! $isMinor,
            ]);

            $student = Student::query()->create([
                ...$profile,
                'user_id' => $user->id,
                'nis' => $nis,
                'lifecycle_status' => LifecycleStatus::Aktif,
                'joined_on' => $joinedOn->toDateString(),
            ]);

            $student->enrollments()->create([
                'batch_id' => $batch->id,
                'classroom_id' => $classroom?->id,
                'enrolled_on' => max($joinedOn, $batch->starts_on)->toDateString(),
                'status' => 'aktif',
                'is_repeat' => false,
            ]);

            if ($guardian !== null && filled($guardian['name'] ?? null)) {
                $student->guardians()->create([
                    'name' => $guardian['name'],
                    'relationship' => $guardian['relationship'] ?? 'wali',
                    'phone' => $guardian['phone'] ?? null,
                    'is_primary' => true,
                ]);
            }

            $student->statusLogs()->create([
                'from_status' => null,
                'to_status' => LifecycleStatus::Aktif,
                'reason' => 'Terdaftar di '.$batch->displayName(),
                'changed_by' => $by?->id,
                'changed_at' => now(),
            ]);

            foreach (DocumentType::cases() as $type) {
                $student->documents()->create(['document_type' => $type, 'status' => 'belum']);
            }

            return ['student' => $student, 'password' => $password];
        });
    }

    /**
     * Next NIS in a batch. Students who repeat keep their old NIS, so only
     * numbers with this batch's prefix count.
     */
    public function nextNis(Batch $batch, int $offset = 0): string
    {
        $prefix = sprintf('%03d', $batch->number);

        $last = Student::withTrashed()
            ->where('nis', 'like', $prefix.'%')
            ->whereRaw('length(nis) = ?', [strlen($prefix) + 4])
            ->max('nis');

        $sequence = $last ? (int) substr($last, strlen($prefix)) : 0;

        return $prefix.sprintf('%04d', $sequence + 1 + $offset);
    }

    public static function hashInitialPassword(string $password): string
    {
        if (config('hashing.driver') !== 'bcrypt') {
            return Hash::make($password);
        }

        // Never above the configured cost: the "hashed" cast rejects that.
        $rounds = min(self::INITIAL_BCRYPT_ROUNDS, (int) config('hashing.bcrypt.rounds', 12));

        return Hash::make($password, ['rounds' => $rounds]);
    }

    public static function generatePassword(int $length = 8): string
    {
        $password = '';
        $max = strlen(self::PASSWORD_ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $password .= self::PASSWORD_ALPHABET[random_int(0, $max)];
        }

        return $password;
    }

    /**
     * Minors need a granted, unrevoked guardian consent before they can log
     * in (K-042). Adults are active unless an admin deactivated the account
     * by hand, which always wins (K-099).
     */
    public static function syncAccountActivation(Student $student): void
    {
        $user = $student->user;

        if ($user === null) {
            return;
        }

        $allowed = $user->deactivated_at === null && self::consentAllows($student);

        if ($user->is_active !== $allowed) {
            $user->update(['is_active' => $allowed]);
        }
    }

    /**
     * Whether the guardian-consent rule lets this student log in (K-042).
     */
    public static function consentAllows(Student $student): bool
    {
        return ! $student->isMinor() || $student->consents()
            ->where('type', 'persetujuan_wali_minor')
            ->where('granted', true)
            ->whereNull('revoked_at')
            ->exists();
    }
}
