<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Unguarded]
class ExamAttempt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'section_started_at' => 'datetime',
            'current_section' => 'integer',
            'tab_switch_count' => 'integer',
            'passed' => 'boolean',
            'section_scores' => 'array',
            'score_raw' => 'decimal:2',
            'score_max' => 'decimal:2',
            'score_percent' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<ExamAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /** Seconds of grace after the deadline for answers still on their way. */
    public const GRACE_SECONDS = 20;

    public function isRunning(): bool
    {
        return $this->status === 'berlangsung';
    }

    public function isOverdue(): bool
    {
        return $this->isRunning() && $this->deadline_at !== null
            && now()->greaterThan($this->deadline_at->addSeconds(self::GRACE_SECONDS));
    }
}
