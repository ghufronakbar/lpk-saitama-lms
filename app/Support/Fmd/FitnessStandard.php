<?php

namespace App\Support\Fmd;

use App\Enums\FitnessTestType;
use App\Support\ProgramContext;
use InvalidArgumentException;

/**
 * The measurements taken on FMD Fridays and their targets from the active
 * rule set (K-023, K-080). Run time is stored in seconds and lower is
 * better; every other measure is "at least".
 */
final class FitnessStandard
{
    /**
     * @return list<array{type: string, label: string, short: string, unit: string, kind: string, target: float|null, lowerIsBetter: bool}>
     */
    public static function measures(): array
    {
        $run = self::runType();

        return [
            [
                'type' => $run->value,
                'label' => $run->label(),
                'short' => 'Lari',
                'unit' => 'menit',
                'kind' => 'time',
                'target' => self::number('fitness.run_max_seconds'),
                'lowerIsBetter' => true,
            ],
            [
                'type' => FitnessTestType::PushUp->value,
                'label' => FitnessTestType::PushUp->label(),
                'short' => 'Push-up',
                'unit' => 'kali',
                'kind' => 'count',
                'target' => self::number('fitness.push_up_min'),
                'lowerIsBetter' => false,
            ],
            [
                'type' => FitnessTestType::SitUp->value,
                'label' => FitnessTestType::SitUp->label(),
                'short' => 'Sit-up',
                'unit' => 'kali',
                'kind' => 'count',
                'target' => self::number('fitness.sit_up_min'),
                'lowerIsBetter' => false,
            ],
            [
                'type' => FitnessTestType::TinggiBadan->value,
                'label' => FitnessTestType::TinggiBadan->label(),
                'short' => 'Tinggi',
                'unit' => 'cm',
                'kind' => 'decimal',
                'target' => self::number('body.height_min_cm'),
                'lowerIsBetter' => false,
            ],
            [
                'type' => FitnessTestType::BeratBadan->value,
                'label' => FitnessTestType::BeratBadan->label(),
                'short' => 'Berat',
                'unit' => 'kg',
                'kind' => 'decimal',
                'target' => self::number('body.weight_min_kg'),
                'lowerIsBetter' => false,
            ],
        ];
    }

    /** @return list<string> */
    public static function types(): array
    {
        return array_column(self::measures(), 'type');
    }

    /**
     * @return array{type: string, label: string, short: string, unit: string, kind: string, target: float|null, lowerIsBetter: bool}
     */
    public static function measure(string $type): array
    {
        foreach (self::measures() as $measure) {
            if ($measure['type'] === $type) {
                return $measure;
            }
        }

        throw new InvalidArgumentException("Unknown fitness measure {$type}.");
    }

    /** The run distance of the program decides which run is tested. */
    public static function runType(): FitnessTestType
    {
        return (int) ProgramContext::rule('fitness.run_distance_m', 2400) === 1500
            ? FitnessTestType::Lari1500
            : FitnessTestType::Lari2400;
    }

    /**
     * @param  array{target: float|null, lowerIsBetter: bool}  $measure
     */
    public static function meets(array $measure, float|int|string|null $value): ?bool
    {
        if ($value === null || $measure['target'] === null) {
            return null;
        }

        return $measure['lowerIsBetter']
            ? (float) $value <= $measure['target']
            : (float) $value >= $measure['target'];
    }

    /** The unit stored in fitness_tests.unit for a measure kind. */
    public static function storedUnit(string $type): string
    {
        return match (self::measure($type)['kind']) {
            'time' => 'detik',
            'count' => 'kali',
            default => self::measure($type)['unit'],
        };
    }

    /** A stored value as a teacher types it: 12:30, 35, 52,5. */
    public static function format(string $type, float|int|string|null $value): string
    {
        if ($value === null) {
            return '';
        }

        $value = (float) $value;

        return match (self::measure($type)['kind']) {
            'time' => intdiv((int) round($value), 60).':'.str_pad((string) ((int) round($value) % 60), 2, '0', STR_PAD_LEFT),
            'count' => (string) (int) round($value),
            default => str_replace('.', ',', (string) round($value, 1)),
        };
    }

    /**
     * Turn what a teacher typed into the stored value. A run time may be
     * typed as 12:30, 12.30 or 1230 (the number keyboard on a phone has no
     * colon). Blank means "not tested".
     *
     * @throws InvalidArgumentException with a message for the teacher
     */
    public static function parse(string $type, ?string $input): ?float
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        return match (self::measure($type)['kind']) {
            'time' => self::parseTime($input),
            'count' => self::parseCount($input),
            default => self::parseDecimal($type, $input),
        };
    }

    private static function parseTime(string $input): float
    {
        if (preg_match('/^(\d{1,2})[:.,\'](\d{2})$/', $input, $match)) {
            [$minutes, $seconds] = [(int) $match[1], (int) $match[2]];
        } elseif (preg_match('/^\d{3,4}$/', $input)) {
            [$minutes, $seconds] = [intdiv((int) $input, 100), (int) $input % 100];
        } else {
            throw new InvalidArgumentException('Tulis waktu sebagai menit:detik, mis. 12:30 atau 1230.');
        }

        if ($seconds > 59) {
            throw new InvalidArgumentException('Detik harus 00–59.');
        }

        $total = $minutes * 60 + $seconds;

        if ($total < 240 || $total > 1800) {
            throw new InvalidArgumentException('Waktu lari harus antara 4:00 dan 30:00.');
        }

        return (float) $total;
    }

    private static function parseCount(string $input): float
    {
        if (! preg_match('/^\d{1,3}$/', $input) || (int) $input > 300) {
            throw new InvalidArgumentException('Isi jumlah 0–300.');
        }

        return (float) $input;
    }

    private static function parseDecimal(string $type, string $input): float
    {
        $normalized = str_replace(',', '.', $input);
        [$min, $max] = $type === FitnessTestType::TinggiBadan->value ? [100, 230] : [30, 200];

        if (! is_numeric($normalized) || (float) $normalized < $min || (float) $normalized > $max) {
            throw new InvalidArgumentException("Isi angka {$min}–{$max}.");
        }

        return round((float) $normalized, 1);
    }

    private static function number(string $key): ?float
    {
        $value = ProgramContext::rule($key);

        return is_numeric($value) ? (float) $value : null;
    }
}
