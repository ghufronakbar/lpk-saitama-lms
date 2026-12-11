<?php

namespace App\Support\Students;

use App\Models\Student;
use App\Support\FormOptions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Turns spreadsheet rows into validated student profiles. Headers are
 * matched loosely ("Nama Lengkap*", "nama_lengkap" and "NAMA LENGKAP" are
 * the same column) and common spellings are normalized (L/Laki-laki,
 * 31/12/2007, "SMK teknik", "JFT A1", "ya").
 */
final class StudentImport
{
    public const MAX_ROWS = 300;

    /** Column key => [label, aliases, required]. */
    public const COLUMNS = [
        'full_name' => ['Nama lengkap', ['nama', 'nama_lengkap', 'nama_siswa'], true],
        'nickname' => ['Nama panggilan', ['panggilan', 'nama_panggilan'], false],
        'gender' => ['Jenis kelamin (L/P)', ['jk', 'jenis_kelamin', 'kelamin', 'gender'], true],
        'birth_place' => ['Tempat lahir', ['tempat_lahir'], false],
        'birth_date' => ['Tanggal lahir', ['tanggal_lahir', 'tgl_lahir', 'lahir'], true],
        'phone' => ['No. HP', ['hp', 'no_hp', 'nomor_hp', 'telepon', 'no_wa', 'whatsapp'], false],
        'email' => ['Email', ['email', 'e_mail'], false],
        'address' => ['Alamat', ['alamat'], false],
        'regency' => ['Kabupaten/kota', ['kabupaten', 'kota', 'kabupaten_kota', 'kab_kota'], false],
        'province' => ['Provinsi', ['provinsi'], false],
        'education_level' => ['Pendidikan', ['pendidikan', 'pendidikan_terakhir'], true],
        'education_major' => ['Jurusan', ['jurusan'], false],
        'graduation_year' => ['Tahun lulus', ['tahun_lulus', 'lulus'], false],
        'initial_height_cm' => ['Tinggi (cm)', ['tinggi', 'tinggi_cm', 'tinggi_badan'], false],
        'initial_weight_kg' => ['Berat (kg)', ['berat', 'berat_kg', 'berat_badan'], false],
        'lives_in_dorm' => ['Asrama (ya/tidak)', ['asrama', 'tinggal_di_asrama'], false],
        'target_level' => ['Target level', ['target', 'target_level'], false],
        'lead_source' => ['Sumber pendaftar', ['sumber', 'sumber_pendaftar'], false],
        'guardian_name' => ['Nama wali', ['nama_wali', 'wali', 'nama_orang_tua'], true],
        'guardian_relationship' => ['Hubungan wali', ['hubungan_wali', 'hubungan'], false],
        'guardian_phone' => ['HP wali', ['hp_wali', 'no_hp_wali', 'telepon_wali'], false],
    ];

    /**
     * @param  list<list<string>>  $rows  first row = headers
     * @return array{rows: list<array<string, mixed>>, errors: list<array{line: int, name: string, messages: list<string>}>, missingColumns: list<string>}
     */
    public static function parse(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn (array $row) => implode('', $row) !== ''));
        $header = array_shift($rows) ?? [];
        $map = self::mapHeader($header);

        $missing = collect(self::COLUMNS)
            ->filter(fn (array $column, string $key) => $column[2] && ! in_array($key, $map, true))
            ->map(fn (array $column) => $column[0])
            ->values()
            ->all();

        if ($missing !== []) {
            return ['rows' => [], 'errors' => [], 'missingColumns' => $missing];
        }

        $valid = [];
        $errors = [];
        $seen = [];

        foreach (array_slice($rows, 0, self::MAX_ROWS) as $index => $row) {
            $line = $index + 2; // header is line 1
            $raw = [];

            foreach ($map as $position => $key) {
                $raw[$key] = $row[$position] ?? '';
            }

            [$data, $messages] = self::normalize($raw);

            $validator = Validator::make($data, [
                ...StudentRules::profile(),
                'guardian_name' => ['required', 'string', 'max:120'],
                'guardian_relationship' => ['required', Rule::in(array_keys(FormOptions::RELATIONSHIPS))],
                'guardian_phone' => ['nullable', 'string', 'max:20'],
            ], [], StudentRules::attributes());

            $messages = [...$messages, ...$validator->errors()->all()];

            $fingerprint = Str::lower(trim((string) ($data['full_name'] ?? ''))).'|'.($data['birth_date'] ?? '');

            if (isset($seen[$fingerprint])) {
                $messages[] = 'Sama dengan baris '.$seen[$fingerprint].' di berkas ini.';
            } elseif ($messages === [] && ($existing = self::existingNis($data))) {
                $messages[] = 'Sudah terdaftar dengan NIS '.$existing.'.';
            }

            $seen[$fingerprint] ??= $line;

            if ($messages !== []) {
                $errors[] = ['line' => $line, 'name' => (string) ($raw['full_name'] ?? ''), 'messages' => array_values(array_unique($messages))];

                continue;
            }

            $valid[] = ['line' => $line, ...$data];
        }

        if (count($rows) > self::MAX_ROWS) {
            $errors[] = ['line' => self::MAX_ROWS + 2, 'name' => '', 'messages' => ['Maksimal '.self::MAX_ROWS.' siswa sekali impor; sisanya dilewati.']];
        }

        return ['rows' => $valid, 'errors' => $errors, 'missingColumns' => []];
    }

    /**
     * CSV template with headers and two example rows.
     */
    public static function template(): string
    {
        $headers = array_map(fn (array $column) => $column[0].($column[2] ? '*' : ''), self::COLUMNS);
        $examples = [
            ['Contoh Budi Santoso', 'Budi', 'L', 'Magelang', '2006-03-14', '081234567890', '', 'Jl. Contoh No. 1', 'Kab. Magelang', 'Jawa Tengah', 'SMK teknik', 'Teknik Mesin', '2024', '168', '60', 'ya', 'JFT A1', 'Sekolah', 'Contoh Sutrisno', 'ayah', '081298765432'],
            ['Contoh Dewi Lestari', 'Dewi', 'P', 'Temanggung', '15/08/2007', '', '', '', 'Kab. Temanggung', 'Jawa Tengah', 'SMA', 'IPA', '2025', '155', '48', 'tidak', 'JFT A1', 'Media sosial', 'Contoh Sumiyati', 'ibu', '085612345678'],
        ];

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';', '"', '');

        foreach ($examples as $example) {
            fputcsv($out, $example, ';', '"', '');
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /**
     * @param  list<string>  $header
     * @return array<int, string> column position => field key
     */
    private static function mapHeader(array $header): array
    {
        $aliases = [];

        foreach (self::COLUMNS as $key => [$label, $names]) {
            foreach ([$key, self::slug($label), ...$names] as $name) {
                $aliases[$name] = $key;
            }
        }

        $map = [];

        foreach ($header as $position => $title) {
            $slug = self::slug($title);

            if (isset($aliases[$slug]) && ! in_array($aliases[$slug], $map, true)) {
                $map[$position] = $aliases[$slug];
            }
        }

        return $map;
    }

    private static function slug(string $title): string
    {
        $title = preg_replace('/\(.*?\)|\*/', '', Str::lower($title)) ?? '';

        return trim(preg_replace('/[^a-z0-9]+/', '_', $title) ?? '', '_');
    }

    /**
     * @param  array<string, string>  $raw
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private static function normalize(array $raw): array
    {
        $messages = [];
        $data = array_map(fn ($value) => ($value = trim((string) $value)) === '' ? null : $value, $raw);

        $data['gender'] = match (Str::lower((string) ($data['gender'] ?? ''))) {
            'l', 'lk', 'laki-laki', 'laki laki', 'pria', 'male' => 'L',
            'p', 'pr', 'perempuan', 'wanita', 'female' => 'P',
            default => $data['gender'] ?? null,
        };

        if (isset($data['birth_date'])) {
            $date = self::date($data['birth_date']);

            if ($date === null) {
                $messages[] = 'Tanggal lahir "'.$data['birth_date'].'" tidak dikenali (pakai 2007-12-31 atau 31/12/2007).';
            } else {
                $data['birth_date'] = $date;
            }
        }

        if (isset($data['education_level'])) {
            $level = self::education($data['education_level']);

            if ($level === null) {
                $messages[] = 'Pendidikan "'.$data['education_level'].'" tidak dikenali. Untuk SMK tulis "SMK teknik" atau "SMK non-teknik".';
            } else {
                $data['education_level'] = $level;
            }
        }

        if (isset($data['target_level'])) {
            $data['target_level'] = self::targetLevel($data['target_level']);
        }

        $data['lives_in_dorm'] = in_array(Str::lower((string) ($data['lives_in_dorm'] ?? '')), ['ya', 'y', 'yes', '1', 'true', 'asrama'], true);
        $data['guardian_relationship'] = self::relationship($data['guardian_relationship'] ?? null);

        foreach (['initial_height_cm', 'initial_weight_kg'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = str_replace(',', '.', $data[$key]);
            }
        }

        if (isset($data['phone'])) {
            $data['phone'] = self::phone($data['phone']);
        }

        if (isset($data['guardian_phone'])) {
            $data['guardian_phone'] = self::phone($data['guardian_phone']);
        }

        return [$data, $messages];
    }

    private static function date(string $value): ?string
    {
        if (is_numeric($value) && (float) $value > 10000 && (float) $value < 80000) {
            return SpreadsheetReader::excelDate((float) $value);
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'j/n/Y', 'j-n-Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);

                if ($date !== null && $date->format($format) === $value) {
                    return $date->toDateString();
                }
            } catch (Throwable) {
                // Try the next format.
            }
        }

        return null;
    }

    private static function education(string $value): ?string
    {
        $value = Str::lower($value);

        return match (true) {
            str_contains($value, 'non') && str_contains($value, 'smk') => 'SMK_NONTEKNIS',
            str_contains($value, 'smk') && (str_contains($value, 'tekni') || str_contains($value, 'teknik')) => 'SMK_TEKNIS',
            in_array($value, ['sma', 'ma', 'sma/ma', 'smu', 'slta'], true) => 'SMA',
            in_array($value, ['d3', 'diploma', 'diploma 3'], true) => 'D3',
            in_array($value, ['s1', 'sarjana'], true) => 'S1',
            in_array($value, ['lainnya', 'paket c'], true) => 'LAINNYA',
            in_array(Str::upper($value), array_keys(FormOptions::EDUCATION_LEVELS), true) => Str::upper($value),
            default => null,
        };
    }

    private static function targetLevel(string $value): string
    {
        $value = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $value) ?? '');

        return match (true) {
            str_ends_with($value, 'A1') => 'JFT_A1',
            str_ends_with($value, 'A2') => 'JFT_A2',
            str_ends_with($value, 'N5') => 'JLPT_N5',
            str_ends_with($value, 'N4') => 'JLPT_N4',
            default => $value,
        };
    }

    private static function relationship(?string $value): string
    {
        $value = Str::lower(trim((string) $value));

        return match (true) {
            $value === '' => 'wali',
            in_array($value, ['bapak', 'ayah kandung', 'bpk'], true) => 'ayah',
            in_array($value, ['ibu kandung', 'bu'], true) => 'ibu',
            array_key_exists($value, FormOptions::RELATIONSHIPS) => $value,
            default => 'lainnya',
        };
    }

    private static function phone(string $value): string
    {
        $digits = preg_replace('/[^0-9+]/', '', $value) ?? $value;

        // Excel often drops the leading 0 of "0812...".
        return preg_match('/^8\d{8,12}$/', $digits) ? '0'.$digits : $digits;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function existingNis(array $data): ?string
    {
        return Student::query()
            ->whereRaw('lower(full_name) = ?', [Str::lower((string) $data['full_name'])])
            ->whereDate('birth_date', $data['birth_date'])
            ->value('nis');
    }
}
