<?php

namespace Database\Seeders;

use App\Enums\SessionType;
use App\Models\DisciplineRule;
use App\Models\Program;
use App\Models\RuleSet;
use App\Models\ScheduleTemplate;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Institution settings, programs, the IM Japan rule set, the default schedule
 * template and the discipline catalog.
 *
 * Values follow docs/01-keputusan.md; anything marked "Sementara" or
 * "Terbuka" there is meant to be edited by an admin later.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $programs = $this->programs();
        $this->ruleSets($programs['IM_JAPAN'], $programs['CAREGIVER']);
        $this->scheduleTemplate($programs['IM_JAPAN']);
        $this->disciplineRules($programs['IM_JAPAN']);
    }

    private function settings(): void
    {
        // Legal fields are intentionally empty: filled in after the concept is final (K-007).
        $settings = [
            'institution.name' => 'LPK Saitama',
            'institution.legal_name' => null,
            'institution.address' => 'Kabupaten Magelang, Jawa Tengah',
            'institution.nib' => null,
            'institution.license' => null,
            'institution.accreditation' => null,
            'institution.vin' => null,
            // Data protection officer: null = the head (K-043, K-100).
            'privacy.pic_user_id' => null,
            'privacy.consent_version' => '2026-12-v1',
            'notifications.whatsapp_mode' => 'manual',
        ];

        foreach ($settings as $key => $value) {
            Setting::put($key, $value);
        }
    }

    /**
     * @return array<string, Program>
     */
    private function programs(): array
    {
        $rows = [
            ['code' => 'IM_JAPAN', 'name' => 'Persiapan Magang IM Japan', 'status' => 'aktif', 'duration_weeks' => 17, 'sort_order' => 1,
                'target_levels' => ['JFT_A1', 'JLPT_N5', 'JFT_A2', 'JLPT_N4'],
                'description' => 'Persiapan seleksi program magang IM Japan (G-to-G Kemnaker): bahasa Jepang, matematika, fisik-mental-disiplin, dan wawancara.'],
            ['code' => 'CAREGIVER', 'name' => 'Persiapan Caregiver (Kaigo)', 'status' => 'draf', 'duration_weeks' => 24, 'sort_order' => 2,
                'target_levels' => ['JFT_A2', 'JLPT_N4'],
                'description' => 'Draf. Jalur perawat lansia; di sistem 育成就労 butuh A2.2 sebelum mulai bekerja.'],
            ['code' => 'TOKUTEI_GINOU', 'name' => 'Persiapan Tokutei Ginou (SSW)', 'status' => 'draf', 'duration_weeks' => 24, 'sort_order' => 3,
                'target_levels' => ['JFT_A2', 'JLPT_N4'],
                'description' => 'Draf. Persiapan pekerja berketerampilan spesifik: JFT-Basic A2 dan tes keterampilan sektor.'],
        ];

        $programs = [];

        foreach ($rows as $row) {
            $programs[$row['code']] = Program::query()->updateOrCreate(['code' => $row['code']], $row);
        }

        return $programs;
    }

    private function ruleSets(Program $imJapan, Program $caregiver): void
    {
        RuleSet::query()->updateOrCreate(
            ['program_id' => $imJapan->id, 'name' => 'Standar IM Japan 2026'],
            [
                'source' => 'imjapan.id (syarat & alur), BPVP Padang 2026, Kemnaker 2025',
                'effective_from' => '2026-01-01',
                'is_active' => true,
                'notes' => 'Angka antarsumber berbeda (lihat laporan riset). Ambang tes bahasa dan target internal adalah asumsi LPK.',
                'rules' => [
                    'math' => ['questions' => 50, 'minutes' => 30, 'min_correct' => 35, 'internal_target' => 38],
                    'fitness' => ['run_distance_m' => 2400, 'run_max_seconds' => 720, 'push_up_min' => 35, 'sit_up_min' => 25],
                    'body' => ['height_min_cm' => 158, 'weight_min_kg' => 50],
                    'age' => ['min_sma_months' => 222, 'min_smk_months' => 216, 'max_years' => 26],
                    'language_test' => ['max_attempts' => 3, 'pass_percent' => 70],
                    'discipline' => ['start_points' => 30, 'sp1_at' => 20, 'sp2_at' => 10],
                    'interview' => ['ready_average' => 3.5, 'min_score' => 2],
                    'attendance' => ['min_percent' => 85],
                    'readiness' => [
                        'recent_simulations' => 3,
                        'required_documents' => ['ktp', 'kk', 'akta_lahir', 'ijazah', 'ak1', 'akun_siapkerja', 'izin_orang_tua', 'surat_pernyataan', 'pas_foto'],
                    ],
                ],
            ],
        );

        RuleSet::query()->updateOrCreate(
            ['program_id' => $caregiver->id, 'name' => 'Draf Caregiver'],
            [
                'source' => 'Draf internal — belum dipakai',
                'effective_from' => '2027-04-01',
                'is_active' => true,
                'rules' => [
                    'fitness' => ['run_distance_m' => 1500, 'run_max_seconds' => 660, 'push_up_min' => 20, 'sit_up_min' => 15],
                    'body' => ['height_min_cm' => 150, 'weight_min_kg' => 40],
                    'discipline' => ['start_points' => 30, 'sp1_at' => 20, 'sp2_at' => 10],
                    'attendance' => ['min_percent' => 85],
                ],
            ],
        );
    }

    private function scheduleTemplate(Program $program): void
    {
        $template = ScheduleTemplate::query()->updateOrCreate(
            ['name' => 'Jadwal standar IM Japan'],
            [
                'program_id' => $program->id,
                'is_default' => true,
                'description' => 'Bawaan sementara (K-030): kelas Selasa–Kamis dan Sabtu, Jumat FMD, Minggu–Senin libur. Jisshujikan belum fix.',
            ],
        );

        $template->slots()->delete();

        $classDays = [2, 3, 4, 6]; // Selasa, Rabu, Kamis, Sabtu
        $order = 0;

        foreach ($classDays as $day) {
            $template->slots()->createMany([
                ['day_of_week' => $day, 'starts_at' => '08:00', 'ends_at' => '10:00', 'session_type' => SessionType::Bahasa, 'label' => 'Sesi 1 — Bab baru', 'sort_order' => ++$order],
                ['day_of_week' => $day, 'starts_at' => '10:15', 'ends_at' => '11:15', 'session_type' => SessionType::Bahasa, 'label' => 'Sesi 2 — Latihan', 'sort_order' => ++$order],
                ['day_of_week' => $day, 'starts_at' => '12:15', 'ends_at' => '14:00', 'session_type' => SessionType::Kaiwa, 'label' => 'Sesi 3 — Kaiwa & review', 'sort_order' => ++$order],
                ['day_of_week' => $day, 'starts_at' => '19:30', 'ends_at' => '21:00', 'session_type' => SessionType::Jisshujikan, 'label' => 'Jisshujikan', 'audience' => 'asrama', 'is_tentative' => true, 'notes' => 'Jam belum fix', 'sort_order' => ++$order],
            ]);
        }

        $template->slots()->createMany([
            ['day_of_week' => 5, 'starts_at' => '08:00', 'ends_at' => '09:00', 'session_type' => SessionType::FmdMatematika, 'label' => 'FMD — Simulasi matematika', 'sort_order' => ++$order],
            ['day_of_week' => 5, 'starts_at' => '09:15', 'ends_at' => '11:00', 'session_type' => SessionType::FmdFisik, 'label' => 'FMD — Latihan & tes fisik', 'sort_order' => ++$order],
            ['day_of_week' => 5, 'starts_at' => '13:00', 'ends_at' => '14:30', 'session_type' => SessionType::FmdWawancara, 'label' => 'FMD — Wawancara tiruan', 'is_tentative' => true, 'notes' => 'Setelah salat Jumat; jam belum fix', 'sort_order' => ++$order],
        ]);
    }

    private function disciplineRules(Program $program): void
    {
        $rules = [
            ['TERLAMBAT', 'pelanggaran', 'Terlambat masuk kelas', -2, 'ringan', 'kelas'],
            ['ALPA', 'pelanggaran', 'Tidak hadir tanpa keterangan', -5, 'sedang', 'umum'],
            ['HP_KELAS', 'pelanggaran', 'Memakai HP di kelas tanpa izin', -2, 'ringan', 'kelas'],
            ['TIDAK_PR', 'pelanggaran', 'Tidak mengerjakan PR', -1, 'ringan', 'kelas'],
            ['JAM_MALAM', 'pelanggaran', 'Melanggar jam malam asrama', -5, 'sedang', 'asrama'],
            ['KAMAR_KOTOR', 'pelanggaran', 'Kamar asrama tidak rapi', -2, 'ringan', 'asrama'],
            ['TIDAK_SOPAN', 'pelanggaran', 'Sikap tidak sopan', -5, 'sedang', 'umum'],
            ['MEROKOK', 'pelanggaran', 'Merokok di area LPK', -10, 'berat', 'umum'],
            ['NILAI_SEMPURNA', 'prestasi', 'Nilai sempurna pada kuis/tryout', 2, null, 'kelas'],
            ['BANTU_TEMAN', 'prestasi', 'Membantu teman belajar', 1, null, 'umum'],
            ['KAMAR_TERBAIK', 'prestasi', 'Kamar terbersih minggu ini', 2, null, 'asrama'],
        ];

        foreach ($rules as [$code, $type, $name, $points, $severity, $appliesTo]) {
            DisciplineRule::query()->updateOrCreate(['code' => $code], [
                'program_id' => $program->id,
                'type' => $type,
                'name' => $name,
                'points' => $points,
                'severity' => $severity,
                'applies_to' => $appliesTo,
            ]);
        }
    }
}
