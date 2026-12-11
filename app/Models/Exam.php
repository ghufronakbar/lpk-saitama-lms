<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Unguarded]
class Exam extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'max_attempts' => 'integer',
        ];
    }

    public const STATUSES = [
        'draf' => 'Draf',
        'dibuka' => 'Dibuka',
        'ditutup' => 'Ditutup',
    ];

    public const MODES = [
        'cbt' => 'CBT (HP/PC)',
        'kertas' => 'Kertas',
        'campuran' => 'CBT + kertas',
    ];

    /**
     * Exams a student may see: those of their active class, or of their
     * batch when the exam is not tied to one class.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forStudent(Builder $query, Student $student): void
    {
        $enrollments = $student->enrollments()->where('status', 'aktif')->get(['batch_id', 'classroom_id']);

        $query->where(function (Builder $query) use ($enrollments) {
            $query->whereIn('classroom_id', $enrollments->pluck('classroom_id')->filter())
                ->orWhere(fn (Builder $batch) => $batch->whereNull('classroom_id')->whereIn('batch_id', $enrollments->pluck('batch_id')));
        });
    }

    public function includesStudent(Student $student): bool
    {
        return self::query()->whereKey($this->id)->forStudent($student)->exists();
    }

    /** Students may start (or continue) a CBT attempt right now. */
    public function acceptsAttempts(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return $this->status === 'dibuka'
            && $this->mode !== 'kertas'
            && ($this->opens_at === null || $now->greaterThanOrEqualTo($this->opens_at))
            && ($this->closes_at === null || $now->lessThan($this->closes_at));
    }

    public function audienceLabel(): string
    {
        return $this->classroom ? 'Kelas '.$this->classroom->name : ($this->batch?->displayName() ?? 'Semua');
    }

    /**
     * @return BelongsTo<ExamBlueprint, $this>
     */
    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class, 'exam_blueprint_id');
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return HasMany<ExamQuestion, $this>
     */
    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('section_index')->orderBy('sort_order');
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
