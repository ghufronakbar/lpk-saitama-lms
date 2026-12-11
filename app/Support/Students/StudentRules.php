<?php

namespace App\Support\Students;

use App\Support\FormOptions;
use Illuminate\Validation\Rule;

/**
 * Validation rules for student profile data, shared by the form and the
 * import so both accept the same values.
 */
final class StudentRules
{
    /**
     * @return array<string, mixed>
     */
    public static function profile(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:50'],
            'gender' => ['required', Rule::in(array_keys(FormOptions::GENDERS))],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1960-01-01'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'province' => ['nullable', 'string', 'max:80'],
            'regency' => ['nullable', 'string', 'max:80'],
            'education_level' => ['required', Rule::in(array_keys(FormOptions::EDUCATION_LEVELS))],
            'education_major' => ['nullable', 'string', 'max:80'],
            'graduation_year' => ['nullable', 'integer', 'between:1980,'.(now()->year + 1)],
            'initial_height_cm' => ['nullable', 'numeric', 'between:100,230'],
            'initial_weight_kg' => ['nullable', 'numeric', 'between:30,200'],
            'target_level' => ['nullable', Rule::in(array_keys(FormOptions::TARGET_LEVELS))],
            'lead_source' => ['nullable', 'string', 'max:50'],
            'joined_on' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'full_name' => 'nama lengkap',
            'nickname' => 'nama panggilan',
            'gender' => 'jenis kelamin',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'phone' => 'nomor HP',
            'address' => 'alamat',
            'province' => 'provinsi',
            'regency' => 'kabupaten/kota',
            'education_level' => 'pendidikan',
            'education_major' => 'jurusan',
            'graduation_year' => 'tahun lulus',
            'initial_height_cm' => 'tinggi badan',
            'initial_weight_kg' => 'berat badan',
            'target_level' => 'target level',
            'lead_source' => 'sumber pendaftar',
            'joined_on' => 'tanggal masuk',
            'batch_id' => 'angkatan',
            'classroom_id' => 'kelas',
            'guardian_name' => 'nama wali',
            'guardian_relationship' => 'hubungan wali',
            'guardian_phone' => 'HP wali',
        ];
    }
}
