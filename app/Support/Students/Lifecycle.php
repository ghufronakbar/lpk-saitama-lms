<?php

namespace App\Support\Students;

use App\Enums\LifecycleStatus;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Moves a student along the journey (K-004) and logs every move with who,
 * when and why, so the profile keeps a full trail.
 */
final class Lifecycle
{
    /** Post-selection order: a milestone only ever moves a student forward. */
    public const JOURNEY = [
        LifecycleStatus::Aktif,
        LifecycleStatus::Direkomendasikan,
        LifecycleStatus::Seleksi,
        LifecycleStatus::LolosSeleksi,
        LifecycleStatus::PelatihanPemerintah,
        LifecycleStatus::Berangkat,
        LifecycleStatus::DiJepang,
        LifecycleStatus::Alumni,
    ];

    public static function move(Student $student, LifecycleStatus $to, string $reason, ?CarbonInterface $at = null, ?User $by = null): bool
    {
        if ($student->lifecycle_status === $to) {
            return false;
        }

        $student->statusLogs()->create([
            'from_status' => $student->lifecycle_status,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by' => $by?->id ?? request()->user()?->id,
            'changed_at' => $at ?? now(),
        ]);

        $student->update(['lifecycle_status' => $to]);

        return true;
    }

    /** Move only when $to lies further along the journey than the current status. */
    public static function forward(Student $student, LifecycleStatus $to, string $reason, ?CarbonInterface $at = null, ?User $by = null): bool
    {
        $rank = fn (LifecycleStatus $status) => array_search($status, self::JOURNEY, true);
        $current = $rank($student->lifecycle_status);

        if ($current === false || $rank($to) === false || $rank($to) <= $current) {
            return false;
        }

        return self::move($student, $to, $reason, $at, $by);
    }
}
