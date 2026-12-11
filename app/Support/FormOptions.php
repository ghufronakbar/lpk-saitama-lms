<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\Program;
use App\Models\ScheduleTemplate;
use App\Models\User;

/**
 * Option lists for select inputs, shaped as {value, label} for the frontend.
 */
final class FormOptions
{
    public const TARGET_LEVELS = [
        'JFT_A1' => 'JFT-Basic A1',
        'JLPT_N5' => 'JLPT N5',
        'JFT_A2' => 'JFT-Basic A2',
        'JLPT_N4' => 'JLPT N4',
    ];

    public const BATCH_STATUSES = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    public const SHIFTS = [
        'penuh' => 'Penuh (semua slot)',
        'pagi' => 'Pagi',
        'siang' => 'Siang',
    ];

    public const GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    public const EDUCATION_LEVELS = [
        'SMA' => 'SMA/MA',
        'SMK_TEKNIS' => 'SMK teknik',
        'SMK_NONTEKNIS' => 'SMK non-teknik',
        'D3' => 'D3',
        'S1' => 'S1',
        'LAINNYA' => 'Lainnya',
    ];

    public const RELATIONSHIPS = [
        'ayah' => 'Ayah',
        'ibu' => 'Ibu',
        'wali' => 'Wali',
        'kakak' => 'Kakak',
        'paman' => 'Paman',
        'bibi' => 'Bibi',
        'kakek' => 'Kakek',
        'nenek' => 'Nenek',
        'pasangan' => 'Suami/istri',
        'lainnya' => 'Lainnya',
    ];

    /** K-042, K-043: versioned consent records. */
    public const CONSENT_TYPES = [
        'data_pribadi' => 'Pengolahan data pribadi',
        'kontak_wali' => 'Menghubungi wali',
        'notifikasi_whatsapp' => 'Notifikasi WhatsApp',
        'persetujuan_wali_minor' => 'Persetujuan wali (siswa < 18 tahun)',
    ];

    public const DOCUMENT_STATUSES = [
        'belum' => 'Belum ada',
        'ada' => 'Ada, belum dicek',
        'terverifikasi' => 'Terverifikasi',
        'ditolak' => 'Ditolak / perlu diganti',
    ];

    /** K-040: status only, never lab results. */
    public const MEDICAL_TYPES = [
        'pra_mcu' => 'Pra-MCU',
        'pemeriksaan_fisik' => 'Pemeriksaan fisik',
        'mcu_resmi' => 'MCU resmi',
    ];

    public const MEDICAL_RESULTS = [
        'lolos' => 'Lolos',
        'tindak_lanjut' => 'Perlu tindak lanjut',
        'tidak_lolos' => 'Tidak lolos',
    ];

    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * @param  array<string|int, string>  $map
     * @return list<array{value: string, label: string}>
     */
    public static function fromMap(array $map): array
    {
        return collect($map)->map(fn (string $label, string|int $value) => ['value' => (string) $value, 'label' => $label])->values()->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function teachers(): array
    {
        return User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name])
            ->all();
    }

    /**
     * Teachers and dorm supervisors: anyone who can lead a session.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function sessionLeads(): array
    {
        return User::query()
            ->whereIn('role', [UserRole::Guru, UserRole::PembimbingAsrama])
            ->where('is_active', true)
            ->orderBy('role')
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name.($user->role === UserRole::PembimbingAsrama ? ' (asrama)' : '')])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function programs(): array
    {
        return Program::query()->orderBy('sort_order')->get(['id', 'name'])
            ->map(fn (Program $program) => ['value' => (string) $program->id, 'label' => $program->name])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function templates(): array
    {
        return ScheduleTemplate::query()->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'is_default'])
            ->map(fn (ScheduleTemplate $template) => ['value' => (string) $template->id, 'label' => $template->name.($template->is_default ? ' (bawaan)' : '')])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function batches(): array
    {
        return Batch::query()->orderByDesc('number')->get(['id', 'number', 'name', 'status'])
            ->map(fn (Batch $batch) => ['value' => (string) $batch->id, 'label' => $batch->displayName().' · '.(self::BATCH_STATUSES[$batch->status] ?? $batch->status)])
            ->all();
    }

    /**
     * Classrooms of batches that are running or planned.
     *
     * @return list<array{value: string, label: string, batchId: int}>
     */
    public static function openClassrooms(): array
    {
        return Classroom::query()
            ->with('batch:id,number,name')
            ->whereHas('batch', fn ($query) => $query->whereIn('status', ['berjalan', 'direncanakan']))
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Classroom $classroom) => ['value' => (string) $classroom->id, 'label' => 'Kelas '.$classroom->name, 'batchId' => $classroom->batch_id])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function units(): array
    {
        return CurriculumUnit::query()->orderBy('sequence')->get(['id', 'code', 'title'])
            ->map(fn (CurriculumUnit $unit) => ['value' => (string) $unit->id, 'label' => $unit->title])
            ->all();
    }
}
