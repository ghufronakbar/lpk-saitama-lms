<?php

/*
|--------------------------------------------------------------------------
| LMS LPK Saitama — module registry
|--------------------------------------------------------------------------
|
| Single source of truth for the sidebar navigation, role access and the
| development phase of every module. Status values:
|
|   siap    : built and usable
|   rencana : planned for MVP (Fase 1); shows a "planned features" page
|   segera  : "Coming Soon" (Fase 2–3)
|
| When a module is built, change its status to "siap" and point its
| route to a real controller in routes/web.php.
|
| @see docs/02-spesifikasi-mvp.md
| @see docs/04-fase-pengembangan.md
|
*/

$all = ['pimpinan', 'admin', 'guru', 'pembimbing_asrama', 'siswa'];
$management = ['pimpinan', 'admin'];
$staff = ['pimpinan', 'admin', 'guru', 'pembimbing_asrama'];

return [

    'app_name' => 'LMS LPK Saitama',

    // Signed report-card links sent to guardians expire after this many days (K-088).
    'report_link_days' => 90,

    // Demo installation only: rebuild the demo data nightly at 02:00 (K-098).
    'demo_auto_reset' => (bool) env('LMS_DEMO_AUTO_RESET', false),

    'groups' => [
        'utama' => 'Utama',
        'akademik' => 'Akademik',
        'siswa' => 'Siswa',
        'penilaian' => 'Penilaian',
        'pembinaan' => 'Pembinaan',
        'seleksi' => 'Seleksi & Alumni',
        'pengaturan' => 'Pengaturan',
        'segera' => 'Segera Hadir',
    ],

    'modules' => [

        'dashboard' => [
            'title' => 'Dasbor',
            'group' => 'utama',
            'icon' => 'LayoutGrid',
            'path' => 'dashboard',
            'route' => 'dashboard',
            'status' => 'siap',
            'phase' => '0',
            'roles' => $all,
            'description' => 'Ringkasan sesuai peran: angka angkatan, kehadiran, kesiapan seleksi, dan hal yang perlu perhatian.',
        ],

        'angkatan' => [
            'title' => 'Program & Angkatan',
            'group' => 'akademik',
            'icon' => 'Layers',
            'path' => 'angkatan',
            'route' => 'batches.index',
            'status' => 'siap',
            'phase' => '0',
            'roles' => ['pimpinan', 'admin', 'guru'],
            'description' => 'Daftar program dan angkatan beserta jumlah siswa dan progres minggu.',
        ],

        'kelas-jadwal' => [
            'title' => 'Kelas & Jadwal',
            'group' => 'akademik',
            'icon' => 'CalendarDays',
            'path' => 'kelas-jadwal',
            'route' => 'schedule.index',
            'status' => 'siap',
            'phase' => '1A',
            'roles' => $all,
            'description' => 'Kelas per angkatan, template jadwal dinamis, dan sesi harian.',
            'features' => [
                'Kelas per angkatan dengan shift pagi/siang/penuh dan guru wali',
                'Template jadwal: slot per hari, bisa ditandai "belum fix"',
                'Bawaan: Selasa–Kamis & Sabtu 08:00–10:00, 10:15–11:15, 12:15–14:00; Jumat FMD',
                'Jisshujikan sebagai sesi khusus penghuni asrama',
                'Generate sesi kelas dari template untuk rentang tanggal',
            ],
            'decisions' => ['K-030', 'K-031'],
        ],

        'kurikulum' => [
            'title' => 'Kurikulum & Materi',
            'group' => 'akademik',
            'icon' => 'BookOpen',
            'path' => 'kurikulum',
            'route' => 'curriculum.index',
            'status' => 'siap',
            'phase' => '0',
            'roles' => $all,
            'description' => 'Bab 0 (kana) dan bab 1–35 dalam tiga tingkat; bab kritis seleksi ditandai.',
        ],

        'absensi' => [
            'title' => 'Absensi',
            'group' => 'akademik',
            'icon' => 'ClipboardCheck',
            'path' => 'absensi',
            'route' => 'attendance.index',
            'status' => 'siap',
            'phase' => '1A',
            'roles' => $all,
            'description' => 'Absensi per sesi oleh guru, cepat di HP, dan rekap jam belajar.',
            'features' => [
                'Daftar sesi hari ini untuk guru dan pembimbing asrama',
                'Absen satu kelas dalam satu layar: hadir, terlambat, izin, sakit, alpa',
                'Tandai bab yang diajarkan pada sesi',
                'Rekap kehadiran per siswa dan per kelas',
                'Jam belajar dihitung otomatis dari absensi',
            ],
            'decisions' => ['K-006', 'K-033'],
        ],

        'siswa' => [
            'title' => 'Data Siswa',
            'group' => 'siswa',
            'icon' => 'Users',
            'path' => 'siswa',
            'route' => 'students.index',
            'status' => 'siap',
            'phase' => '0',
            'roles' => $staff,
            'description' => 'Daftar dan profil siswa: angkatan, status perjalanan, wali, kebugaran, disiplin, seleksi.',
        ],

        'dokumen' => [
            'title' => 'Dokumen & MCU',
            'group' => 'siswa',
            'icon' => 'FileCheck2',
            'path' => 'dokumen',
            'route' => 'documents.index',
            'status' => 'siap',
            'phase' => '1A',
            'roles' => $management,
            'description' => 'Checklist dokumen seleksi dan status pra-MCU/MCU (tanpa hasil lab).',
            'features' => [
                'Checklist: KTP, KK, akta, ijazah, AK1, akun SIAPkerja, izin orang tua, paspor, dll.',
                'Unggah berkas opsional ke penyimpanan privat',
                'Status pra-MCU dan MCU: lolos / perlu tindak lanjut / tidak lolos',
                'Impor siswa dari Excel/CSV',
                'Persetujuan wali otomatis diminta untuk siswa di bawah 18 tahun',
            ],
            'decisions' => ['K-040', 'K-041', 'K-042'],
        ],

        'bank-soal' => [
            'title' => 'Bank Soal',
            'group' => 'penilaian',
            'icon' => 'Library',
            'path' => 'bank-soal',
            'route' => 'questions.index',
            'status' => 'siap',
            'phase' => '1B',
            'roles' => ['pimpinan', 'admin', 'guru'],
            'description' => 'Soal kana, kosakata, tata bahasa, menyimak, matematika, dan pengetahuan program.',
            'features' => [
                'Soal pilihan ganda dan isian, dengan gambar dan audio',
                'Teks furigana dengan notasi {漢字|かんじ}',
                'Kategori dan tautan ke bab kurikulum',
                'Penanda konten contoh (mock) vs konten asli',
            ],
            'decisions' => ['K-013', 'K-014'],
        ],

        'ujian' => [
            'title' => 'Ujian & Tryout',
            'group' => 'penilaian',
            'icon' => 'PenLine',
            'path' => 'ujian',
            'route' => 'exams.index',
            'status' => 'siap',
            'phase' => '1B',
            'roles' => ['pimpinan', 'admin', 'guru', 'siswa'],
            'description' => 'Satu mesin ujian untuk kuis bab, tryout IM Japan, simulasi matematika, dan contoh JFT-Basic/JLPT.',
            'features' => [
                'Format tes (blueprint): bagian, durasi, navigasi, batas putar audio, cara skor',
                'Mode CBT di HP/PC: timer dari server, audio sekali putar, catat pindah tab',
                'Mode kertas: cetak soal + lembar jawaban PDF, nilai diinput guru',
                'Tryout bahasa IM Japan bab 1–12 dengan batas percobaan dari rule set',
                'Simulasi matematika 50 soal / 30 menit / ambang 35',
            ],
            'decisions' => ['K-020', 'K-021', 'K-022', 'K-023'],
        ],

        'kebugaran' => [
            'title' => 'Kebugaran (FMD)',
            'group' => 'penilaian',
            'icon' => 'Activity',
            'path' => 'kebugaran',
            'route' => 'fitness.index',
            'status' => 'siap',
            'phase' => '1C',
            'roles' => ['pimpinan', 'admin', 'guru', 'siswa'],
            'description' => 'Catatan lari 2,4 km, push-up, sit-up, tinggi, dan berat dengan grafik terhadap target.',
            'features' => [
                'Input massal per kelas setiap Jumat FMD',
                'Grafik tren per siswa dengan garis target rule set',
                'Penanda siswa yang belum memenuhi ambang',
            ],
            'decisions' => ['K-023'],
        ],

        'wawancara' => [
            'title' => 'Wawancara Tiruan',
            'group' => 'penilaian',
            'icon' => 'MessagesSquare',
            'path' => 'wawancara',
            'route' => 'interviews.index',
            'status' => 'siap',
            'phase' => '1C',
            'roles' => ['pimpinan', 'admin', 'guru', 'siswa'],
            'description' => 'Rubrik wawancara IM Japan dinilai guru.',
            'features' => [
                'Rubrik: penampilan, sikap, komunikasi, motivasi, rencana wirausaha, pengetahuan program',
                'Nilai 1–5 per kriteria + umpan balik',
                'Bank materi pengetahuan program yang diperbarui admin',
            ],
            'decisions' => ['K-027'],
        ],

        'disiplin' => [
            'title' => 'Poin Disiplin & SP',
            'group' => 'pembinaan',
            'icon' => 'ShieldAlert',
            'path' => 'disiplin',
            'route' => 'discipline.index',
            'status' => 'siap',
            'phase' => '1C',
            'roles' => $all,
            'description' => 'Poin mulai 30, SP1 di 20, SP2 di 10, dengan persetujuan atasan.',
            'features' => [
                'Katalog pelanggaran dan prestasi (kelas, asrama, umum)',
                'Saldo poin per siswa',
                'Usulan SP otomatis saat melewati ambang, disetujui pimpinan, bisa dicetak',
            ],
            'decisions' => ['K-026'],
        ],

        'rapor' => [
            'title' => 'Rapor Bulanan',
            'group' => 'pembinaan',
            'icon' => 'FileText',
            'path' => 'rapor',
            'route' => 'report-cards.index',
            'status' => 'siap',
            'phase' => '1D',
            'roles' => ['pimpinan', 'admin', 'guru', 'siswa'],
            'description' => 'Rapor bulanan dari data yang ada, difinalkan lalu dikirim ke wali.',
            'features' => [
                'Draf otomatis: kehadiran, nilai bahasa, matematika, kebugaran, wawancara, disiplin',
                'Catatan guru dan target bulan depan',
                'Finalisasi (isi dibekukan) dan cetak A4 / simpan PDF dari browser',
                'Tautan bertanda tangan untuk wali + tombol "Kirim via WhatsApp"',
            ],
            'decisions' => ['K-025', 'K-034'],
        ],

        'kesiapan' => [
            'title' => 'Kesiapan Seleksi',
            'group' => 'seleksi',
            'icon' => 'Gauge',
            'path' => 'kesiapan',
            'route' => 'readiness.index',
            'status' => 'siap',
            'phase' => '1D',
            'roles' => ['pimpinan', 'admin', 'guru', 'siswa'],
            'description' => 'Indikator hijau/kuning/merah dari rule set; keputusan rekomendasi oleh guru atau atasan.',
            'features' => [
                'Indikator dari simulasi matematika, kebugaran, tryout bahasa, kehadiran, poin, dokumen, pra-MCU',
                'Keputusan rekomendasi dengan alasan dan jejak audit',
            ],
            'decisions' => ['K-024'],
        ],

        'seleksi' => [
            'title' => 'Pelacak Seleksi',
            'group' => 'seleksi',
            'icon' => 'Route',
            'path' => 'seleksi',
            'route' => 'selection.index',
            'status' => 'siap',
            'phase' => '1D',
            'roles' => ['pimpinan', 'admin', 'guru'],
            'description' => 'Jadwal rekrutmen resmi dan hasil 8 tahap seleksi IM Japan per siswa.',
            'features' => [
                'Jadwal rekrutmen per lokasi dengan rule set yang berlaku',
                'Hasil per tahap: administrasi, matematika, fisik, ketahanan, wawancara, MCU, bahasa, paspor',
                'Corong per angkatan: direkomendasikan → lolos per tahap → berangkat',
            ],
            'decisions' => ['K-004', 'K-023'],
        ],

        'alumni' => [
            'title' => 'Perjalanan & Alumni',
            'group' => 'seleksi',
            'icon' => 'Plane',
            'path' => 'alumni',
            'route' => 'journey.index',
            'status' => 'siap',
            'phase' => '1D',
            'roles' => ['pimpinan', 'admin', 'guru'],
            'description' => 'Pendalaman materi, Tahap I–II, CoE, berangkat, di Jepang, pulang, alumni.',
            'features' => [
                'Tonggak perjalanan pasca-seleksi per siswa',
                'Sertifikat bahasa (JFT-Basic, JLPT)',
                'Daftar alumni dan status terakhir',
            ],
            'decisions' => ['K-004', 'K-005'],
        ],

        'pengaturan-lembaga' => [
            'title' => 'Lembaga & Rule Set',
            'group' => 'pengaturan',
            'icon' => 'Settings2',
            'path' => 'pengaturan/lembaga',
            'route' => 'institution.edit',
            'status' => 'siap',
            'phase' => '1E',
            'roles' => $management,
            'description' => 'Profil legal lembaga, penanggung jawab data, dan ambang seleksi bertanggal.',
            'features' => [
                'Profil lembaga: nama, badan hukum, alamat, izin, NIB, akreditasi, VIN (kop rapor dan SP)',
                'Rule set per program: ambang matematika, fisik, usia, tes bahasa, disiplin, kehadiran, kesiapan; versi baru dan aktivasi',
                'Penanggung jawab perlindungan data dan versi teks persetujuan (pimpinan)',
            ],
            'decisions' => ['K-007', 'K-023', 'K-043', 'K-100', 'K-101'],
        ],

        'pengguna' => [
            'title' => 'Pengguna',
            'group' => 'pengaturan',
            'icon' => 'UserCog',
            'path' => 'pengaturan/pengguna',
            'route' => 'users.index',
            'status' => 'siap',
            'phase' => '1E',
            'roles' => $management,
            'description' => 'Akun staf dan siswa, peran, aktif/nonaktif, reset password.',
            'features' => [
                'Buat akun staf dengan password sementara (akun siswa dari Data Siswa)',
                'Atur peran, nonaktifkan dengan alasan, aktifkan kembali',
                'Reset password staf dan siswa',
            ],
            'decisions' => ['K-054', 'K-055', 'K-058', 'K-099'],
        ],

        'log-audit' => [
            'title' => 'Log Audit',
            'group' => 'pengaturan',
            'icon' => 'ScrollText',
            'path' => 'pengaturan/log-audit',
            'route' => 'audit-logs.index',
            'status' => 'siap',
            'phase' => '1E',
            'roles' => $management,
            'gate' => 'view-audit-log',
            'description' => 'Siapa membuka data sensitif siswa, siapa memutuskan apa, dan siapa mengubah data siswa.',
            'features' => [
                'Akses data: profil, dokumen, kebugaran, kesiapan, rapor (termasuk wali dari tautan)',
                'Keputusan: rekomendasi, SP, nilai, rapor final, hasil seleksi, tonggak perjalanan',
                'Saring per jenis, pengguna, siswa (NIS/nama), dan tanggal',
            ],
            'decisions' => ['K-043', 'K-095', 'K-100'],
        ],

        // ---- Coming Soon (Fase 2–3) -------------------------------------

        'integrasi-crm' => [
            'title' => 'Integrasi CRM',
            'group' => 'segera',
            'icon' => 'Link2',
            'path' => 'segera/integrasi-crm',
            'status' => 'segera',
            'phase' => '3',
            'roles' => $management,
            'description' => 'Siswa otomatis masuk LMS saat ditetapkan ke angkatan di CRM; status seleksi dan keberangkatan dikirim balik.',
            'decisions' => ['K-002'],
        ],

        'pembayaran' => [
            'title' => 'Status Pembayaran',
            'group' => 'segera',
            'icon' => 'Wallet',
            'path' => 'segera/pembayaran',
            'status' => 'segera',
            'phase' => '3',
            'roles' => $management,
            'description' => 'Status cicilan dari CRM (hanya baca).',
            'decisions' => ['K-002'],
        ],

        'notifikasi-wa' => [
            'title' => 'Notifikasi WhatsApp Otomatis',
            'group' => 'segera',
            'icon' => 'MessageCircle',
            'path' => 'segera/notifikasi-whatsapp',
            'status' => 'segera',
            'phase' => '2',
            'roles' => $management,
            'description' => 'Rapor, SP, dan hasil tryout dikirim otomatis lewat WAHA dengan nomor terpisah.',
            'decisions' => ['K-034'],
        ],

        'simulator-jft' => [
            'title' => 'Simulator JFT-Basic & JLPT',
            'group' => 'segera',
            'icon' => 'GraduationCap',
            'path' => 'segera/simulator-jft-jlpt',
            'status' => 'segera',
            'phase' => '2',
            'roles' => $management,
            'description' => 'Simulasi lengkap dengan skor skala dan aturan navigasi resmi.',
            'decisions' => ['K-005', 'K-020'],
        ],

        'aplikasi-offline' => [
            'title' => 'Aplikasi Offline (PWA)',
            'group' => 'segera',
            'icon' => 'Smartphone',
            'path' => 'segera/aplikasi-offline',
            'status' => 'segera',
            'phase' => '2',
            'roles' => $management,
            'description' => 'Bisa dipasang di HP, notifikasi push, paket audio offline.',
            'decisions' => ['K-033'],
        ],

        'portal-alumni' => [
            'title' => 'Portal Alumni',
            'group' => 'segera',
            'icon' => 'Globe',
            'path' => 'segera/portal-alumni',
            'status' => 'segera',
            'phase' => '3',
            'roles' => $management,
            'description' => 'Tonggak bahasa di Jepang, program kewirausahaan, alumni sebagai penguji wawancara.',
            'decisions' => ['K-004'],
        ],

        'latihan-pengucapan' => [
            'title' => 'Latihan Pengucapan & AI',
            'group' => 'segera',
            'icon' => 'Mic',
            'path' => 'segera/latihan-pengucapan',
            'status' => 'segera',
            'phase' => '3',
            'roles' => $management,
            'description' => 'Shadowing dengan skor otomatis dan umpan balik AI yang selalu ditinjau guru.',
        ],
    ],
];
