<?php

namespace App\Support\Rules;

use App\Enums\DocumentType;

/**
 * Every threshold a rule set can hold, with its label, unit and sensible
 * bounds (K-023, K-101). The settings form is built from this list and the
 * server validates against it; keys not listed here are kept untouched.
 */
final class RuleCatalog
{
    /**
     * type: int | decimal | duration (seconds, entered as m:ss) | documents.
     *
     * @var array<string, array{title: string, fields: array<string, array{label: string, type: string, unit?: string, min?: float|int, max?: float|int, step?: float, hint?: string}>}>
     */
    public const GROUPS = [
        'math' => [
            'title' => 'Matematika',
            'fields' => [
                'math.questions' => ['label' => 'Jumlah soal', 'type' => 'int', 'unit' => 'soal', 'min' => 1, 'max' => 200],
                'math.minutes' => ['label' => 'Waktu', 'type' => 'int', 'unit' => 'menit', 'min' => 1, 'max' => 300],
                'math.min_correct' => ['label' => 'Benar minimal untuk lolos', 'type' => 'int', 'unit' => 'benar', 'min' => 0, 'max' => 200, 'hint' => 'Dipakai simulasi FMD, kesiapan, dan hasil tahap matematika.'],
                'math.internal_target' => ['label' => 'Target internal LPK', 'type' => 'int', 'unit' => 'benar', 'min' => 0, 'max' => 200, 'hint' => 'Margin aman di atas syarat resmi. Boleh dikosongkan.'],
            ],
        ],
        'fitness' => [
            'title' => 'Fisik',
            'fields' => [
                'fitness.run_distance_m' => ['label' => 'Jarak lari', 'type' => 'int', 'unit' => 'meter', 'min' => 100, 'max' => 10000],
                'fitness.run_max_seconds' => ['label' => 'Waktu lari maksimal', 'type' => 'duration', 'unit' => 'menit:detik', 'min' => 60, 'max' => 3600, 'hint' => 'Contoh 12:00.'],
                'fitness.push_up_min' => ['label' => 'Push-up minimal', 'type' => 'int', 'unit' => 'kali', 'min' => 0, 'max' => 200],
                'fitness.sit_up_min' => ['label' => 'Sit-up minimal', 'type' => 'int', 'unit' => 'kali', 'min' => 0, 'max' => 200],
            ],
        ],
        'body' => [
            'title' => 'Tinggi dan berat badan',
            'fields' => [
                'body.height_min_cm' => ['label' => 'Tinggi minimal', 'type' => 'int', 'unit' => 'cm', 'min' => 100, 'max' => 220],
                'body.weight_min_kg' => ['label' => 'Berat minimal', 'type' => 'int', 'unit' => 'kg', 'min' => 30, 'max' => 150],
            ],
        ],
        'age' => [
            'title' => 'Usia',
            'fields' => [
                'age.min_sma_months' => ['label' => 'Usia minimal lulusan SMA/MA', 'type' => 'int', 'unit' => 'bulan', 'min' => 144, 'max' => 480, 'hint' => '222 bulan = 18 tahun 6 bulan.'],
                'age.min_smk_months' => ['label' => 'Usia minimal lulusan SMK', 'type' => 'int', 'unit' => 'bulan', 'min' => 144, 'max' => 480, 'hint' => '216 bulan = 18 tahun.'],
                'age.max_years' => ['label' => 'Usia maksimal', 'type' => 'int', 'unit' => 'tahun', 'min' => 17, 'max' => 60],
            ],
        ],
        'language_test' => [
            'title' => 'Tes bahasa',
            'fields' => [
                'language_test.max_attempts' => ['label' => 'Kesempatan tes', 'type' => 'int', 'unit' => 'kali', 'min' => 1, 'max' => 10, 'hint' => 'Termasuk tes pertama. Juga bawaan batas percobaan ujian.'],
                'language_test.pass_percent' => ['label' => 'Nilai lulus internal', 'type' => 'int', 'unit' => '%', 'min' => 1, 'max' => 100],
            ],
        ],
        'discipline' => [
            'title' => 'Poin disiplin',
            'fields' => [
                'discipline.start_points' => ['label' => 'Poin awal', 'type' => 'int', 'unit' => 'poin', 'min' => 1, 'max' => 1000],
                'discipline.sp1_at' => ['label' => 'Usulan SP1 bila poin turun ke', 'type' => 'int', 'unit' => 'poin', 'min' => 0, 'max' => 1000],
                'discipline.sp2_at' => ['label' => 'Usulan SP2 bila poin turun ke', 'type' => 'int', 'unit' => 'poin', 'min' => 0, 'max' => 1000],
                'discipline.sp3_at' => ['label' => 'Usulan SP3 bila poin turun ke', 'type' => 'int', 'unit' => 'poin', 'min' => 0, 'max' => 1000, 'hint' => 'Opsional (K-084).'],
            ],
        ],
        'interview' => [
            'title' => 'Wawancara tiruan',
            'fields' => [
                'interview.ready_average' => ['label' => 'Rata-rata minimal "Siap"', 'type' => 'decimal', 'unit' => 'dari 5', 'min' => 1, 'max' => 5, 'step' => 0.1],
                'interview.min_score' => ['label' => 'Nilai terendah yang masih boleh', 'type' => 'int', 'unit' => 'dari 5', 'min' => 1, 'max' => 5],
            ],
        ],
        'attendance' => [
            'title' => 'Kehadiran',
            'fields' => [
                'attendance.min_percent' => ['label' => 'Kehadiran minimal', 'type' => 'int', 'unit' => '%', 'min' => 1, 'max' => 100, 'hint' => 'Syarat kesiapan dan batas "perlu perhatian".'],
            ],
        ],
        'readiness' => [
            'title' => 'Indikator kesiapan',
            'fields' => [
                'readiness.recent_simulations' => ['label' => 'Simulasi matematika yang dinilai', 'type' => 'int', 'unit' => 'terakhir', 'min' => 1, 'max' => 10],
                'readiness.required_documents' => ['label' => 'Dokumen wajib terverifikasi', 'type' => 'documents'],
            ],
        ],
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function fields(): array
    {
        return array_merge(...array_map(fn (array $group) => $group['fields'], array_values(self::GROUPS)));
    }

    /**
     * Groups for the form, with the current values filled in.
     *
     * @param  array<string, mixed>  $rules
     * @return list<array<string, mixed>>
     */
    public static function form(array $rules): array
    {
        return array_values(array_map(fn (array $group) => [
            'title' => $group['title'],
            'fields' => array_values(array_map(fn (string $key, array $field) => [
                'key' => $key,
                ...$field,
                'value' => data_get($rules, $key),
            ], array_keys($group['fields']), $group['fields'])),
        ], self::GROUPS));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function documentOptions(): array
    {
        return DocumentType::options();
    }

    /**
     * Validation rules for the submitted `rules.*` values (dots in the keys
     * are sent as "__" so they stay flat in the request).
     *
     * @return array<string, list<mixed>>
     */
    public static function validation(): array
    {
        $rules = [];

        foreach (self::fields() as $key => $field) {
            $name = 'rules.'.self::param($key);

            $rules[$name] = match ($field['type']) {
                'documents' => ['nullable', 'array'],
                'decimal' => ['nullable', 'numeric', 'min:'.$field['min'], 'max:'.$field['max']],
                default => ['nullable', 'integer', 'min:'.$field['min'], 'max:'.$field['max']],
            };

            if ($field['type'] === 'documents') {
                $rules[$name.'.*'] = ['string', 'in:'.implode(',', DocumentType::values())];
            }
        }

        return $rules;
    }

    /**
     * Friendly attribute names for the validator.
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        $names = [];

        foreach (self::fields() as $key => $field) {
            $names['rules.'.self::param($key)] = strtolower($field['label']);
        }

        return $names;
    }

    public static function param(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    /**
     * Merge submitted values into the stored rules. Empty fields remove the
     * threshold; keys this catalog does not know stay as they were.
     *
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $submitted  keyed by param()
     * @return array<string, mixed>
     */
    public static function merge(array $stored, array $submitted): array
    {
        foreach (self::fields() as $key => $field) {
            $value = $submitted[self::param($key)] ?? null;

            if ($value === null || $value === '' || $value === []) {
                data_forget($stored, $key);

                continue;
            }

            data_set($stored, $key, match ($field['type']) {
                'documents' => array_values(array_unique($value)),
                'decimal' => (float) $value,
                default => (int) $value,
            });
        }

        // Drop groups that became empty.
        return array_filter($stored, fn ($value) => $value !== []);
    }

    /**
     * "math.min_correct: 35 → 36" lines between two versions, for the audit log.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<string>
     */
    public static function diff(array $before, array $after): array
    {
        $lines = [];

        foreach (array_keys(self::fields()) as $key) {
            $old = data_get($before, $key);
            $new = data_get($after, $key);

            if ($old != $new) {
                $lines[] = $key.': '.self::show($old).' → '.self::show($new);
            }
        }

        return $lines;
    }

    private static function show(mixed $value): string
    {
        return match (true) {
            $value === null => 'kosong',
            is_array($value) => count($value).' dokumen',
            default => (string) $value,
        };
    }
}
