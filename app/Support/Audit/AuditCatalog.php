<?php

namespace App\Support\Audit;

/**
 * Names and kinds of the actions written to the audit log (K-043, K-095).
 * Three kinds: opening sensitive data, decisions about a student, and other
 * changes to student data. An action missing here still shows, by its code.
 */
final class AuditCatalog
{
    public const CATEGORIES = [
        'akses' => 'Akses data',
        'keputusan' => 'Keputusan',
        'perubahan' => 'Perubahan data',
    ];

    /** @var array<string, array{0: string, 1: string}> action => [label, category] */
    public const ACTIONS = [
        // Opening sensitive data.
        'student.viewed' => ['Membuka profil siswa', 'akses'],
        'student.document.downloaded' => ['Mengunduh dokumen siswa', 'akses'],
        'fitness.viewed' => ['Membuka grafik kebugaran', 'akses'],
        'readiness.viewed' => ['Membuka kesiapan siswa', 'akses'],
        'journey.viewed' => ['Membuka perjalanan siswa', 'akses'],
        'report_card.viewed' => ['Membuka rapor', 'akses'],
        'report_card.guardian_viewed' => ['Wali membuka rapor dari tautan', 'akses'],

        // Decisions about a student.
        'student.status.changed' => ['Mengubah status siswa', 'keputusan'],
        'readiness.decided' => ['Memutuskan rekomendasi seleksi', 'keputusan'],
        'warning.approved' => ['Menyetujui SP', 'keputusan'],
        'warning.rejected' => ['Menolak usulan SP', 'keputusan'],
        'discipline.recorded' => ['Mencatat poin disiplin', 'keputusan'],
        'interview.recorded' => ['Menilai wawancara tiruan', 'keputusan'],
        'interview.updated' => ['Mengubah nilai wawancara', 'keputusan'],
        'exam.paper_scored' => ['Menginput nilai ujian kertas', 'keputusan'],
        'report_card.finalized' => ['Memfinalkan rapor', 'keputusan'],
        'report_card.reopened' => ['Membuka kembali rapor', 'keputusan'],
        'selection.registered' => ['Mendaftarkan ke seleksi resmi', 'keputusan'],
        'selection.stage_recorded' => ['Mencatat hasil tahap seleksi', 'keputusan'],
        'selection.participation_removed' => ['Membatalkan pendaftaran seleksi', 'keputusan'],
        'journey.milestone_recorded' => ['Mencatat tonggak perjalanan', 'keputusan'],

        // Other changes to student data.
        'student.created' => ['Menambah siswa', 'perubahan'],
        'student.updated' => ['Mengubah data siswa', 'perubahan'],
        'student.imported' => ['Mengimpor siswa', 'perubahan'],
        'student.password_reset' => ['Mereset password siswa', 'perubahan'],
        'student.guardian.created' => ['Menambah wali', 'perubahan'],
        'student.guardian.updated' => ['Mengubah data wali', 'perubahan'],
        'student.guardian.deleted' => ['Menghapus wali', 'perubahan'],
        'student.consent.recorded' => ['Mencatat persetujuan', 'perubahan'],
        'student.consent.revoked' => ['Mencabut persetujuan', 'perubahan'],
        'student.medical.recorded' => ['Mencatat status pra-MCU/MCU', 'perubahan'],
        'student.medical.deleted' => ['Menghapus status pra-MCU/MCU', 'perubahan'],
        'student.document.updated' => ['Mengubah dokumen siswa', 'perubahan'],
        'fitness.recorded' => ['Menyimpan hasil tes fisik', 'perubahan'],
        'discipline.record_deleted' => ['Menghapus catatan poin', 'perubahan'],
        'discipline_rule.saved' => ['Mengubah katalog poin', 'perubahan'],
        'interview.deleted' => ['Menghapus sesi wawancara', 'perubahan'],
        'report_card.sent' => ['Menandai rapor terkirim', 'perubahan'],
        'selection.round_saved' => ['Menyimpan jadwal rekrutmen', 'perubahan'],
        'journey.milestone_deleted' => ['Menghapus tonggak perjalanan', 'perubahan'],
        'journey.certificate_recorded' => ['Mencatat sertifikat bahasa', 'perubahan'],
        'journey.certificate_deleted' => ['Menghapus sertifikat bahasa', 'perubahan'],

        // Accounts and settings (K-099–K-101).
        'user.created' => ['Membuat akun staf', 'perubahan'],
        'user.updated' => ['Mengubah akun', 'perubahan'],
        'user.password_reset' => ['Mereset password staf', 'perubahan'],
        'user.deactivated' => ['Menonaktifkan akun', 'perubahan'],
        'user.activated' => ['Mengaktifkan akun', 'perubahan'],
        'settings.saved' => ['Mengubah profil lembaga', 'perubahan'],
        'settings.privacy_saved' => ['Mengubah penanggung jawab data / versi persetujuan', 'perubahan'],
        'rule_set.saved' => ['Mengubah rule set', 'perubahan'],
        'rule_set.activated' => ['Mengaktifkan rule set', 'perubahan'],
        'rule_set.deleted' => ['Menghapus rule set', 'perubahan'],
    ];

    /** Readable names for the keys stored in `properties`. */
    private const PROPERTY_LABELS = [
        'type' => 'jenis',
        'types' => 'jenis',
        'decision' => 'keputusan',
        'indicator' => 'indikator',
        'fields' => 'kolom',
        'to' => 'status baru',
        'stage' => 'tahap',
        'result' => 'hasil',
        'date' => 'tanggal',
        'students' => 'siswa',
        'count' => 'jumlah',
        'file' => 'berkas',
        'status' => 'status',
        'nis' => 'NIS',
        'round' => 'jadwal',
        'points' => 'poin',
        'rule' => 'catatan',
        'score' => 'nilai',
        'exam' => 'ujian',
        'level' => 'level',
        'lolos' => 'lolos',
        'gugur' => 'gugur',
        'menunggu' => 'menunggu',
        'reason' => 'alasan',
        'name' => 'nama',
        'username' => 'username',
        'role' => 'peran',
        'changes' => 'perubahan',
        'pic' => 'penanggung jawab',
        'version' => 'versi',
    ];

    public static function label(string $action): string
    {
        return self::ACTIONS[$action][0] ?? $action;
    }

    public static function category(string $action): string
    {
        return self::ACTIONS[$action][1] ?? 'perubahan';
    }

    /**
     * @return list<string>
     */
    public static function actionsIn(string $category): array
    {
        return array_keys(array_filter(self::ACTIONS, fn (array $entry) => $entry[1] === $category));
    }

    /**
     * "jenis: ktp · status: terverifikasi" from the stored properties.
     *
     * @param  array<string, mixed>|null  $properties
     */
    public static function describe(?array $properties): string
    {
        return collect($properties ?? [])
            ->map(function (mixed $value, string $key) {
                $value = match (true) {
                    is_bool($value) => $value ? 'ya' : 'tidak',
                    is_array($value) => $key !== 'changes' && array_is_list($value) && count($value) > 5 ? count($value).' item' : implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value)),
                    $value === null => '—',
                    default => (string) $value,
                };

                return (self::PROPERTY_LABELS[$key] ?? $key).': '.$value;
            })
            ->implode(' · ');
    }
}
