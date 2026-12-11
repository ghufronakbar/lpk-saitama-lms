<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Unguarded]
class Program extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_levels' => 'array',
        ];
    }

    /**
     * @return HasMany<Batch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * @return HasMany<RuleSet, $this>
     */
    public function ruleSets(): HasMany
    {
        return $this->hasMany(RuleSet::class);
    }

    /**
     * @return HasMany<CurriculumUnit, $this>
     */
    public function curriculumUnits(): HasMany
    {
        return $this->hasMany(CurriculumUnit::class);
    }

    /**
     * @return HasMany<RecruitmentRound, $this>
     */
    public function recruitmentRounds(): HasMany
    {
        return $this->hasMany(RecruitmentRound::class);
    }

    /**
     * @return HasMany<ExamBlueprint, $this>
     */
    public function examBlueprints(): HasMany
    {
        return $this->hasMany(ExamBlueprint::class);
    }

    /**
     * The active rule set used as the default thresholds for this program.
     *
     * @return HasOne<RuleSet, $this>
     */
    public function activeRuleSet(): HasOne
    {
        // The filter must sit inside ofMany(): a plain where() is applied after
        // the "latest" pick, so a newer inactive version would hide the active one.
        return $this->hasOne(RuleSet::class)->ofMany(
            ['effective_from' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('is_active', true),
        );
    }
}
