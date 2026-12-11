<?php

namespace App\Support\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Who should be on the attendance list of a session, and attendance
 * summaries (rate and study hours, K-006).
 */
final class Roster
{
    /** Lifecycle statuses that still attend class or dorm study. */
    public const STUDYING = ['aktif', 'direkomendasikan', 'seleksi'];

    /**
     * Class sessions: active students of the class. Dorm sessions: dorm
     * residents who are still studying. Students who already have a mark
     * stay on the list even if they moved or left afterwards.
     *
     * @return Collection<int, Student>
     */
    public static function forSession(ClassSession $session): Collection
    {
        $recorded = $session->attendances()->pluck('student_id');

        return Student::query()
            ->where(function (Builder $query) use ($session, $recorded) {
                $query->whereIn('id', $recorded)->orWhere(fn (Builder $q) => self::expected($q, $session));
            })
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name', 'nickname', 'gender', 'lives_in_dorm', 'photo_path']);
    }

    /**
     * @param  Builder<Student>  $query
     */
    private static function expected(Builder $query, ClassSession $session): void
    {
        if ($session->classroom_id !== null) {
            $query->whereHas('enrollments', fn (Builder $q) => $q->where('classroom_id', $session->classroom_id)->where('status', 'aktif'));

            return;
        }

        $query->where('lives_in_dorm', true)
            ->whereIn('lifecycle_status', self::STUDYING)
            ->whereHas('enrollments', fn (Builder $q) => $q->where('status', 'aktif'));
    }

    /**
     * Per-student totals for a set of attendance records (with session).
     *
     * @param  iterable<Attendance>  $records
     * @return array{counts: array<string, int>, recorded: int, present: int, rate: float|null, minutes: int}
     */
    public static function summarize(iterable $records): array
    {
        $counts = array_fill_keys(AttendanceStatus::values(), 0);
        $minutes = 0;

        foreach ($records as $record) {
            $counts[$record->status->value]++;

            if (self::isPresent($record->status)) {
                $minutes += $record->session->durationMinutes();
            }
        }

        $recorded = array_sum($counts);
        $present = $counts['hadir'] + $counts['terlambat'];

        return [
            'counts' => $counts,
            'recorded' => $recorded,
            'present' => $present,
            'rate' => $recorded > 0 ? round($present / $recorded * 100, 1) : null,
            'minutes' => $minutes,
        ];
    }

    public static function isPresent(AttendanceStatus $status): bool
    {
        return in_array($status, [AttendanceStatus::Hadir, AttendanceStatus::Terlambat], true);
    }
}
