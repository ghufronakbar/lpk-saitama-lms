<?php

namespace App\Models;

use App\Enums\SessionType;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Unguarded]
class ScheduleSlot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_tentative' => 'boolean',
            'session_type' => SessionType::class,
        ];
    }

    /**
     * @return BelongsTo<ScheduleTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'schedule_template_id');
    }
}
