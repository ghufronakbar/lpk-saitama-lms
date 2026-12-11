<?php

namespace App\Models;

use App\Enums\SessionType;
use App\Enums\UserRole;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Unguarded]
class ClassSession extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'session_type' => SessionType::class,
        ];
    }

    /**
     * Sessions from $from to $until, both days included.
     *
     * Use this instead of whereBetween on date strings: SQLite stores the
     * date cast as "Y-m-d 00:00:00", which sorts after "Y-m-d", so the last
     * day would silently drop out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onDates(Builder $query, CarbonInterface $from, CarbonInterface $until): void
    {
        $query->where('session_date', '>=', $from->toDateString())
            ->where('session_date', '<', $until->addDay()->toDateString());
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<ScheduleSlot, $this>
     */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(ScheduleSlot::class, 'schedule_slot_id');
    }

    /**
     * @return BelongsTo<CurriculumUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Who may edit the session and take its attendance: management for all,
     * teachers for class sessions, dorm supervisors for dorm sessions
     * (jisshujikan). See the access matrix in docs/02.
     */
    public function canBeManagedBy(User $user): bool
    {
        return match (true) {
            $user->isManagement() => true,
            $user->hasRole(UserRole::Guru) => $this->audience === 'kelas',
            $user->hasRole(UserRole::PembimbingAsrama) => $this->audience === 'asrama',
            default => false,
        };
    }

    /**
     * Length in minutes, used for study hours (K-006).
     */
    public function durationMinutes(): int
    {
        [$startHour, $startMinute] = array_map('intval', explode(':', $this->starts_at));
        [$endHour, $endMinute] = array_map('intval', explode(':', $this->ends_at));

        return max(0, ($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute));
    }

    public function timeRange(): string
    {
        return substr($this->starts_at, 0, 5).'–'.substr($this->ends_at, 0, 5);
    }
}
