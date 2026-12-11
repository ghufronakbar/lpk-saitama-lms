<?php

namespace App\Models;

use App\Enums\SelectionStage;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Unguarded]
class SelectionStageResult extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'stage' => SelectionStage::class,
            'score' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SelectionParticipation, $this>
     */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(SelectionParticipation::class, 'selection_participation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
