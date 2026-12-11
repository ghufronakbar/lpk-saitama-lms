<?php

namespace App\Support\Exams;

use App\Models\Question;

/**
 * Checks a typed answer against a question's key.
 *
 * Short answers (isian) are written the Indonesian way: "." groups
 * thousands and "," is the decimal mark ("6.016,2"). Students also type
 * "6016,2" or "6016.2", so numeric keys are compared as numbers when the
 * question has a numeric_tolerance (0 = exact).
 */
final class AnswerChecker
{
    public static function matches(Question $question, ?string $given): bool
    {
        if ($given === null || trim($given) === '') {
            return false;
        }

        $candidates = [$question->answer_key, ...($question->accepted_answers ?? [])];

        if ($question->type === 'pilihan_ganda') {
            return strtoupper(trim($given)) === strtoupper(trim($question->answer_key));
        }

        if ($question->numeric_tolerance !== null) {
            $value = self::parseNumber($given);

            if ($value !== null) {
                foreach ($candidates as $candidate) {
                    $expected = self::parseNumber($candidate);

                    if ($expected !== null && abs($value - $expected) <= (float) $question->numeric_tolerance + 1e-9) {
                        return true;
                    }
                }
            }
        }

        $normalized = self::normalizeText($given);

        foreach ($candidates as $candidate) {
            if (self::normalizeText($candidate) === $normalized) {
                return true;
            }
        }

        return false;
    }

    /**
     * "6.016,2" → 6016.2, "6016.2" → 6016.2, "12.320" → 12320, "-5,12" → -5.12.
     * Trailing units such as "%", "°", "cm" are ignored.
     */
    public static function parseNumber(string $raw): ?float
    {
        $value = str_replace(['−', '–', ' ', "\u{00A0}"], ['-', '-', '', ''], trim($raw));
        $value = preg_replace('/[^\d.,\-]+$/u', '', $value) ?? '';

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $value)) {
            // Dots that group thousands: 1.125 = 1125, 12.320 = 12320.
            $value = str_replace('.', '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    public static function normalizeText(string $value): string
    {
        $value = str_replace(['−', '–'], '-', mb_strtolower(trim($value)));

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }
}
