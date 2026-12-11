<?php

namespace App\Support;

use App\Models\Program;
use App\Models\RuleSet;

/**
 * The program the MVP focuses on (IM Japan, K-003) and its active thresholds.
 */
class ProgramContext
{
    public const DEFAULT_PROGRAM = 'IM_JAPAN';

    public static function program(): ?Program
    {
        return once(fn () => Program::query()->where('code', self::DEFAULT_PROGRAM)->first());
    }

    public static function ruleSet(): ?RuleSet
    {
        return once(fn () => self::program()?->activeRuleSet()->first());
    }

    public static function rule(string $key, mixed $default = null): mixed
    {
        return self::ruleSet()?->rule($key, $default) ?? $default;
    }
}
