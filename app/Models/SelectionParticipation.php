<?php

namespace App\Models;

use App\Enums\SelectionStage;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Unguarded]
class SelectionParticipation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_on' => 'date',
            'finished_on' => 'date',
            'failed_stage' => SelectionStage::class,
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<RecruitmentRound, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(RecruitmentRound::class, 'recruitment_round_id');
    }

    /**
     * @return HasMany<SelectionStageResult, $this>
     */
    public function stageResults(): HasMany
    {
        return $this->hasMany(SelectionStageResult::class);
    }
}
