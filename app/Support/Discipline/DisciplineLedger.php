<?php

namespace App\Support\Discipline;

use App\Enums\UserRole;
use App\Models\DisciplineRecord;
use App\Models\Student;
use App\Models\User;
use App\Models\WarningLetter;
use App\Support\ProgramContext;

/**
 * Discipline points (K-026, K-082–K-085): every student starts with the
 * rule set's points, records add or subtract, and crossing a warning
 * threshold proposes a warning letter (SP) for the head of the LPK to
 * approve. Thresholds come from the rule set (`discipline.sp1_at`,
 * `discipline.sp2_at`, and `sp3_at` if a program sets one).
 */
final class DisciplineLedger
{
    public const LEVELS = ['SP1', 'SP2', 'SP3'];

    public static function startPoints(): int
    {
        return (int) ProgramContext::rule('discipline.start_points', 30);
    }

    /**
     * Levels the rule set defines, mildest first.
     *
     * @return array<string, int> level => points at or below which it applies
     */
    public static function thresholds(): array
    {
        $thresholds = [];

        foreach (self::LEVELS as $level) {
            $value = ProgramContext::rule('discipline.'.strtolower($level).'_at');

            if (is_numeric($value)) {
                $thresholds[$level] = (int) $value;
            }
        }

        return $thresholds;
    }

    public static function balance(Student $student): int
    {
        return $student->disciplinePoints(self::startPoints());
    }

    /** The most severe level a balance has reached, or null. */
    public static function levelFor(int $points): ?string
    {
        $reached = null;

        foreach (self::thresholds() as $level => $threshold) {
            if ($points <= $threshold) {
                $reached = $level;
            }
        }

        return $reached;
    }

    /**
     * How a balance reads on screen, with the distance to the next level.
     *
     * @return array{level: string|null, tone: string, label: string, toNext: int|null, nextLevel: string|null}
     */
    public static function standing(int $points): array
    {
        $level = self::levelFor($points);
        $next = null;

        foreach (self::thresholds() as $candidate => $threshold) {
            if ($points > $threshold) {
                $next = [$candidate, $points - $threshold];
                break;
            }
        }

        return [
            'level' => $level,
            'tone' => match ($level) {
                null => 'good',
                'SP1' => 'warning',
                default => 'critical',
            },
            'label' => $level === null ? 'Aman' : 'Ambang '.$level,
            'toNext' => $next[1] ?? null,
            'nextLevel' => $next[0] ?? null,
        ];
    }

    /**
     * Propose a warning letter when the balance has reached a level that
     * has not been proposed or issued yet. A rejected proposal is proposed
     * again only after the balance drops further.
     */
    public static function propose(Student $student, ?User $by = null): ?WarningLetter
    {
        $balance = self::balance($student);
        $level = self::levelFor($balance);

        if ($level === null) {
            return null;
        }

        $rank = array_search($level, self::LEVELS, true);
        $letters = $student->warningLetters()->get();

        $covered = $letters->contains(fn (WarningLetter $letter) => $letter->status !== 'ditolak'
            && array_search($letter->level, self::LEVELS, true) >= $rank);

        $rejectedHere = $letters->contains(fn (WarningLetter $letter) => $letter->status === 'ditolak'
            && $letter->level === $level
            && $balance >= $letter->points_at_issue);

        if ($covered || $rejectedHere) {
            return null;
        }

        return $student->warningLetters()->create([
            'level' => $level,
            'points_at_issue' => $balance,
            'reason' => self::reason($student, $balance, $level),
            'status' => 'diajukan',
            'proposed_by' => $by?->id,
        ]);
    }

    /** The violations behind a proposal, newest first, in plain words. */
    public static function reason(Student $student, int $balance, string $level): string
    {
        $violations = $student->disciplineRecords()
            ->with('rule:id,name')
            ->where('points', '<', 0)
            ->reorder('occurred_on', 'desc')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (DisciplineRecord $record) => $record->rule->name.' ('.$record->occurred_on->translatedFormat('j M').', −'.abs($record->points).')')
            ->implode('; ');

        return "Saldo poin {$balance} mencapai ambang {$level} (".self::thresholds()[$level].').'
            .($violations !== '' ? ' Pelanggaran terakhir: '.$violations.'.' : '');
    }

    /**
     * Which catalog entries a user may record (K-083): teachers the class
     * and general ones, the dorm supervisor the dorm and general ones.
     *
     * @return list<string>
     */
    public static function scopesFor(User $user): array
    {
        return match ($user->role) {
            UserRole::Guru => ['kelas', 'umum'],
            UserRole::PembimbingAsrama => ['asrama', 'umum'],
            default => ['kelas', 'asrama', 'umum'],
        };
    }
}
