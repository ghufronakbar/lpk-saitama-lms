# 06 — Log Pengembangan

Catatan kronologis setiap sesi kerja: apa yang dikerjakan, masalah yang ditemui, dan keputusan teknis kecil yang tidak masuk [01-keputusan.md](01-keputusan.md). Entri terbaru di atas.

Format entri: tanggal, fase, ringkasan, rincian, masalah & solusi, verifikasi, langkah berikutnya.

---

## 17 Desember 2026 — Audit dokumentasi teknis dan non-teknis

**Fase:** 1E (dokumentasi). **Berikutnya:** deploy demo ke subdomain mengikuti doc 05 yang sudah dikoreksi, latihan presentasi pada data yang di-reset hari itu.

### Ringkasan

Semua dokumen dicocokkan ulang dengan kode, seeder, dan data demo: dokumen teknis (README, 01, 03, 05, 07, 08) dan non-teknis (02, 09, 10, 11, 12). Skema, enum, perintah artisan, akun demo, ambang rule set, label tombol di naskah, dan tautan antardokumen sudah cocok. Ditemukan dua kesalahan yang akan menggagalkan deploy demo dan dua yang akan membuat presenter salah klik. Keempatnya sudah diperbaiki.

### Rincian

- **PHP minimal 8.4.1, bukan 8.3.** Paket Symfony 8.2 di `composer.lock` membutuhkan PHP ≥ 8.4.1 (`vendor/composer/platform_check.php`). Diperbaiki di README, doc 05, 07, 08, dan catatan K-051.
- **Server demo tidak boleh memakai `composer install --no-dev`.** `DemoCohortSeeder` memakai Faker, yang hanya ada di `require-dev`. Dengan `--no-dev`, `db:seed`, `lms:demo-reset`, dan reset otomatis pukul 02.00 gagal. Doc 05 §4.1 kini memisahkan perintah produksi dan demo.
- **Siswa adegan 8 tidak lagi disebut namanya.** Seeder memakai seed acak tetap, tetapi jumlah undian bergantung pada hari reset (hari kerja, libur), jadi nilai dan indikator kesiapan bergeser. Pada data reset 14 Des, Eman Mahendra berindikator merah, padahal naskah menyebutnya hijau. Naskah kini memilih siswa lewat item dasbor "Indikator hijau, belum diputuskan · 138-A".
- **Dagel Pradana belum di Jepang**: ia sedang pelatihan pemerintah (Tahap I). Tabel pemeran di doc 10 diperbaiki.
- Perbaikan lain:
    - doc 05: batas unggah 10 MB dipindah ke prasyarat; aplikasi wajib di akar subdomain, bukan subfolder; `public/hot` tidak boleh ikut diunggah;
    - K-052: PDF dicetak dari browser, bukan dompdf;
    - doc 03: `email_verified_at` dan tiga indeks unik;
    - doc 08: versi Vite+ dan pengecualian `#[Fillable]` di `User`;
    - doc 02: matriks akses siswa, skenario §3 diselaraskan dengan naskah 10, "Coming Soon" menjadi "Segera Hadir" seperti di aplikasi;
    - doc 10: versi singkat ±20 menit, tombol panah ‹ › dan label "Ubah";
    - doc 09: SP3 hanya bila diatur;
    - doc 12: istilah teknis diganti bahasa awam.

### Masalah & solusi

- CI GitHub (`.github/workflows/tests.yml`) masih memakai PHP 8.3, jadi `composer install` di CI akan gagal. Atas permintaan pengembang, CI dan Dependabot **dihapus** dari repositori (K-102); pemeriksaan tetap dijalankan di lokal.
- `CLAUDE.md` ada di `.gitignore`, jadi tidak ikut ke GitHub. Aturan pentingnya sudah diulang di doc 08 §6.

### Verifikasi

Klaim penting dicek ulang langsung: indikator kesiapan dihitung dengan `ReadinessIndicator` pada data sekarang, status siswa dibaca dari database, dan `platform_check.php` serta `composer.json` dibaca. `npm run check`, `npm run types:check`, `npm run build`, `vendor/bin/pint --test`, dan `php artisan test` lulus.

---

## 14 Desember 2026 — Slide langkah dengan screenshot LMS

**Fase:** 1E (bahan presentasi). **Berikutnya:** presentasi ke LPK, deploy demo ke subdomain.

### Ringkasan

Deck Canva "LMS LPK Saitama — Presentasi MVP" bertambah 12 **slide langkah**, dari 15 menjadi 27 slide. Tiap slide langkah berisi screenshot LMS dalam mode terang dan 3–4 langkah bernomor, dan diletakkan tepat setelah slide babaknya. Slide ini berguna sebagai ringkasan adegan dan sebagai cadangan bila demo langsung gagal. Urutan slide di doc 10 "Slide pendamping" dan §5 sudah diperbarui.

### Rincian

- Aplikasi dijalankan dengan data demo baru (`migrate:fresh --seed`), lalu tiap adegan diperankan dengan akun demonya (pimpinan, admin, `guru2`, `guru3`, siswa `1400001`, dan tautan wali) lewat Chrome headless yang dikendalikan dengan CDP. Tidak ada paket baru yang dipasang.
- Mode terang dipaksa lewat cookie `appearance=light`, `localStorage.appearance`, dan emulasi `prefers-color-scheme: light`.
- Ukuran: desktop 1440×900 dengan skala 2×, HP 390×844 dengan skala 3×. Ada 15 screenshot terpilih di `docs/presentasi/screenshot/`.
- Untuk slide, screenshot desktop diberi bingkai jendela browser dan screenshot HP diberi bingkai ponsel (PNG transparan). Adegan 4 memakai tiga layar HP (dasbor, aturan ujian, soal); adegan 7 memakai rapor di desktop dan rapor wali di HP.
- Slide langkah: 7–8 (adegan 1–2), 10–13 (adegan 3–5), 15–16 (adegan 6–7), 18–21 (adegan 8–9).

### Masalah & solusi

- Urutan soal dan pilihan **diacak per percobaan**, jadi klik berdasarkan teks jawaban gagal pada percobaan berikutnya. Jawaban kini dipilih lewat elemen `[role="radio"]`.
- Pada pengambilan pertama, jawaban yang terpilih salah (「ソ」 dijawab "n"). Diganti ke jawaban yang benar ("so"), karena guru bahasa Jepang di LPK akan langsung melihatnya.
- Dasbor siswa yang diambil setelah ujian dimulai menampilkan tombol "Lanjutkan", tidak cocok dengan naskah yang menyebut "Mulai". Percobaan dihapus, lalu ketiga layar HP diambil ulang berurutan.
- Mode edit Canva yang tersedia tidak bisa memilih font. Teks slide langkah memakai font bawaan Canva, sedikit berbeda dari judul slide lain. Bila perlu, samakan di Canva.

### Verifikasi

Ke-27 slide dicek lewat thumbnail: urutan babak → langkah benar, gambar tidak terpotong, teks tidak menabrak gambar. Data demo di-reset lagi setelah pengambilan screenshot. `npm run check`, `npm run types:check`, `npm run build`, `vendor/bin/pint --test`, dan `php artisan test` lulus.

---

## 14 Desember 2026 — Catatan batasan MVP dan slide presentasi

**Fase:** 1E (bahan presentasi). **Berikutnya:** presentasi ke LPK, deploy demo ke subdomain, lalu syarat uji coba di doc 12 §6.

### Ringkasan

Dokumen baru [12-batasan-mvp.md](12-batasan-mvp.md) mencatat apa yang belum bisa atau belum pasti di MVP, supaya tidak ada salah paham saat presentasi atau sebelum data asli masuk: konten dan data masih contoh, aturan yang perlu dikonfirmasi LPK, fitur yang belum ada, batasan teknis dan keamanan, aturan data demo, dan daftar syarat sebelum uji coba dengan data asli. Isinya menjadi dasar slide "Batasan" dan "Yang kami perlukan dari LPK" di deck presentasi.

### Rincian

- Setiap batasan dicek ke kode, bukan hanya ke dokumen:
    - tipe soal hanya pilihan ganda dan isian (`QuestionController::TYPES`);
    - email bawaan `MAIL_MAILER=log`, jadi lupa password lewat email belum jalan;
    - pengawasan ujian hanya menghitung pindah tab (`tab_switch_count`);
    - tautan rapor wali adalah signed URL 90 hari (`lms.report_link_days`) yang tidak bisa dicabut; bila rapor dibuka lagi ke draf, halaman wali kosong sampai rapor difinalkan ulang;
    - target fisik belum dibedakan menurut jenis kelamin, padahal kolom `students.gender` ada;
    - ekspor CSV baru ada di rekap kehadiran.
- Ditemukan satu celah yang layak ditutup sebelum data asli: **password sementara tidak wajib diganti** saat login pertama. Dicatat di §6 sebagai syarat uji coba, belum dibuat.
- Ditautkan dari `README.md`, `docs/README.md` (beserta aturan memperbaruinya), dan doc 02 §5.
- **Deck Canva** "LMS LPK Saitama — Presentasi MVP" (15 slide, 16:9, latar terang dengan aksen merah dan biru tua): judul, kondisi sekarang, alur siswa, peran, alur demo, empat slide babak, prinsip, batasan, kebutuhan dari LPK, rencana, langkah berikutnya, penutup. Urutan pemakaiannya di antara adegan dicatat di doc 10 bagian "Slide pendamping".

### Masalah & solusi

- Generator desain Canva **membuang isi `points`** di outline: dua draf pertama hanya berisi judul dan deskripsi, dengan kotak dan titik timeline kosong. Solusi: semua poin ditulis di `description` dengan baris "•", karena bagian itu selalu tampil. Dua draf gagal masih ada di akun Canva (judul "Demo LMS LPK Saitama") dan bisa dihapus.
- Teks isi hasil generator berukuran 31 px dan terlalu kecil untuk proyektor. Diperbesar menjadi 44 px lewat mode edit; slide terpadat (babak 3 dan 4) tetap berakhir di sekitar 830 px tanpa menabrak hiasan.

### Verifikasi

`npm run check`, `npm run types:check`, `npm run build`, `vendor/bin/pint --test`, dan `php artisan test` (130 tes) lulus. Ke-15 slide dicek lewat thumbnail.

---

## 11 Desember 2026 — Diagram use case dan alur

**Fase:** 1E (bahan presentasi). **Berikutnya:** presentasi ke LPK dari laptop, deploy demo ke subdomain, lalu Fase 2.

### Ringkasan

Dokumen baru [11-diagram-alur.md](11-diagram-alur.md) berisi diagram supaya alur lebih mudah dibaca orang non-teknis: use case per peran (pimpinan dan admin, guru dan asrama, siswa dan wali) beserta tabel akses, gambaran besar dari catatan harian ke keputusan, perjalanan status siswa, serta flowchart absensi, ujian, tes fisik, poin dan SP, rapor, kesiapan, seleksi 8 tahap, tonggak sampai alumni, dan akun/login. Naskah presentasi (doc 10) mendapat peta alur 4 babak.

### Rincian

- Diagram ditulis dengan Mermaid di Markdown (tampil sebagai gambar di GitHub). Warna kotak mengikuti peran dan sama dengan warna profil browser di naskah.
- Isi diagram dicocokkan dengan kode:
    - hak akses dari middleware `role:` di `routes/web.php`;
    - perpindahan status dari `Lifecycle`, `ReadinessController`, `SelectionTracker`, dan `JourneyController::MOVES`;
    - ambang SP dari rule set (SP1 20, SP2 10; SP3 tidak diatur);
    - pembahasan ujian terbuka saat ujian ditutup atau jam tutup lewat;
    - rapor hanya difinalkan pimpinan.
- `docs/diagram/build.py` membuat `diagram-alur.html` dan `naskah-presentasi.html` dari doc 11 dan 10. Halaman ini memuat marked + mermaid dari jsDelivr (perlu internet), bisa dibuka di browser biasa, dan bisa dicetak ke PDF. Markdown tetap sumber utama; jalankan ulang skrip setelah mengubah doc 10/11.
- `.claude/launch.json` mendapat konfigurasi `docs` (server statis folder `docs/` di port 8020) untuk memeriksa halaman diagram di panel browser.

### Masalah & solusi

| Masalah                                                                                          | Solusi                                                                                                                                                                                               |
| ------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Use case dalam subgraph melebar ke samping (4.000 px) sehingga tulisan sangat kecil              | Mermaid mengabaikan `direction` di subgraph yang punya garis ke luar. Diganti tata letak aktor di kiri dengan garis ke tiap use case; pimpinan cukup diberi panah "juga bisa semua pekerjaan admin". |
| Delapan garis "gugur" di diagram seleksi membuatnya kusut                                        | Diganti alur berulang: ikut tahap → input hasil → gugur/lolos → sudah tahap 8? Urutan tahap ditulis di bawah diagram.                                                                                |
| Diagram status dan alumni terlalu lebar dalam arah kiri-ke-kanan                                 | Dibuat vertikal; tonggak alumni dikelompokkan per status yang dihasilkan.                                                                                                                            |
| Halaman HTML yang dibuka dari disk di panel browser aplikasi tampil sebagai cuplikan tanpa skrip | Diperiksa lewat server statis lokal (`docs` di launch.json). Ke-15 diagram (14 di doc 11, 1 di doc 10) tergambar tanpa galat sintaks.                                                                |

### Verifikasi

Semua diagram dirender dengan mermaid 11 dan diperiksa tampilannya di browser. `npm run check` untuk format dokumen.

---

## 11 Desember 2026 — Naskah presentasi demo

**Fase:** 1E (persiapan presentasi sebelum deploy). **Berikutnya:** presentasi ke LPK dari laptop, deploy demo ke subdomain, lalu Fase 2.

### Ringkasan

Dokumen baru [10-naskah-presentasi.md](10-naskah-presentasi.md) untuk presenter: persiapan H-1 dan 30 menit sebelum, jumlah profil browser (6 profil + incognito, versi minimal 4), akun per peran dan tokoh cerita (username/NIS dan password demo), 9 adegan dengan tombol yang diklik dan poin bicara, jawaban pertanyaan yang mungkin muncul, serta rencana cadangan.

### Rincian

- Setiap adegan ditelusuri di browser dengan data hasil reset 11 Des 2026 dan peran masing-masing (pimpinan, admin, guru2, guru3, asrama, siswa `1400001`). Nama tombol di naskah sama dengan yang tampil.
- Siswa `1400001` mengerjakan tryout 140-A sampai nilai keluar. Kolom "Pindah tab" bertambah saat halaman ujian ditinggalkan.
- Tabel "Sesi per hari" menentukan sesi yang diabsen di adegan 3. Selasa–Kamis dan Sabtu ada sesi bahasa, Jumat sesi FMD. Minggu dan Senin tidak ada sesi, jadi mundur dengan "Hari sebelumnya", karena absensi hari lalu tetap bisa diisi.
- Naskah dibuat tahan terhadap tanggal reset: angkatan 142 mulai Selasa pertama bulan depan, rapor yang dibahas adalah rapor bulan lalu, dan tiap adegan punya cara memilih siswa pengganti.
- Tautan ke naskah ditambahkan di `docs/README.md`, `README.md`, 02 §3, dan 07 §5.

### Masalah & solusi

| Masalah                                                                                                                   | Solusi                                                                                                                              |
| ------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Tombol kumpulkan ujian di layar HP hanya berupa ikon tanpa nama, sehingga pembaca layar dan presenter sulit menyebutnya   | `aria-label="Selesai"` pada tombol di kepala halaman ujian (`pages/exams/take.tsx`). Naskah menyebutnya "ikon kirim di kanan atas". |
| "Buat sesi" dari halaman angkatan 142 memakai tanggal bawaan hari ini, di luar periode angkatan, sehingga hasilnya 0 sesi | Dicatat di naskah: isi tanggal mulai angkatan. Perilaku aplikasi tidak diubah.                                                      |
| Reset data menghapus semua login (tabel sesi ikut dibuat ulang)                                                           | Urutan persiapan: reset dulu, baru login semua profil.                                                                              |

### Verifikasi

`php artisan test`, `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build`. Data demo di-reset setelah penelusuran.

---

## 11 Desember 2026 — Fase 1E: halaman Pengguna serta Lembaga & Rule Set

**Fase:** 1E (tambahan sebelum deploy demo). **Berikutnya:** deploy demo ke subdomain, presentasi ke LPK, lalu Fase 2.

### Ringkasan

Dua modul Pengaturan yang masih berupa halaman rencana kini jadi. **Pengguna:** kelola akun staf (buat dengan password sementara, ubah peran, reset, nonaktifkan dengan alasan) dan akun siswa (cari, reset, nonaktifkan). **Lembaga & Rule Set:** profil lembaga untuk kop rapor/SP, penanggung jawab perlindungan data, dan ambang seleksi lewat formulir berlabel dengan versi baru dan aktivasi. Ditambah tiga panduan baru untuk pengguna dan tim teknis. Keputusan desain: K-099–K-101.

### Yang dikerjakan

1. **Pengguna** (`UserController`, `pages/users/index.tsx`, route `pengaturan/pengguna`):
    - Tab Staf dan Siswa, pencarian, saringan peran dan status; baris menunjukkan peran, kelas wali, login terakhir, 2FA, alasan nonaktif.
    - Akun baru dan reset password memakai dialog "tampil sekali" yang sama dengan Data Siswa (`CredentialsDialog`, kini punya teks untuk staf).
    - Kolom baru `users.deactivated_at` dan `deactivated_reason`; `StudentRegistrar::syncAccountActivation` tidak lagi mengaktifkan akun yang diblokir manual (K-099).
    - Menonaktifkan atau me-reset password menghapus sesi database akun itu.
    - Pencatatan: `user.created/updated/password_reset/deactivated/activated`; untuk siswa memakai subjek siswa sehingga muncul di "Log akses" profilnya.
2. **Lembaga & Rule Set** (`InstitutionController`, `RuleSetController`, `pages/settings-institution/*`):
    - `app/Support/Rules/RuleCatalog`: daftar semua ambang dengan label, satuan, dan batas; formulir dan validasi dibuat dari daftar ini. Kunci yang tidak dikenal tetap disimpan.
    - Waktu lari diisi menit:detik dan disimpan dalam detik; dokumen wajib berupa pilihan; urutan SP dan benar minimal diperiksa.
    - Salin → versi baru tidak aktif; Aktifkan → versi lama diberi tanggal akhir kemarin; versi aktif atau yang dipakai jadwal rekrutmen tidak bisa dihapus.
    - Setting baru `privacy.pic_user_id` menggantikan `privacy.pic_role`; gate `view-audit-log` (pimpinan + penanggung jawab) dipakai route, menu, dan tautan "Log akses". Navigasi kini mendukung kunci `gate` per modul.
    - Pencatatan: `settings.saved`, `settings.privacy_saved`, `rule_set.saved` (dengan daftar nilai lama → baru), `rule_set.activated`, `rule_set.deleted`.
3. **Panduan baru:** [07-panduan-menjalankan.md](07-panduan-menjalankan.md), [08-teknologi.md](08-teknologi.md), [09-fungsi-aplikasi.md](09-fungsi-aplikasi.md).

### Masalah & solusi

| Masalah                                                                             | Solusi                                                                                                                                                                                              |
| ----------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Setelah versi rule set baru dibuat, rule set aktif "hilang" (ambang terbaca kosong) | `activeRuleSet` memakai `where('is_active')` di luar `latestOfMany`, jadi yang dipilih tanggal terbaru dari semua versi. Diganti `ofMany(..., fn ($q) => $q->where(...))`. Ditemukan oleh tes baru. |
| Seluruh suite tes kehabisan memori (128 MB) walau tiap file lulus                   | Tiap tes mengisi data demo lengkap; puncak memori ±123 MB. `phpunit.xml` kini memakai `memory_limit` 512M.                                                                                          |
| Rule set Caregiver berlabel "Berlaku" padahal baru mulai April 2027                 | Label menjadi "Aktif mulai 1 Apr 2027" bila tanggal mulai di masa depan.                                                                                                                            |

### Verifikasi

- `php artisan test`: 130 tes lulus (7 tes baru di `SettingsPagesTest`).
- `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build` bersih.
- Browser: admin membuat akun guru (password tampil sekali), menonaktifkan dengan alasan, mengubah waktu lari di rule set aktif (validasi urutan SP muncul, lalu tersimpan); ketiga halaman di lebar 375 px tanpa overflow. Data demo diisi ulang setelahnya.

---

## 11 Desember 2026 — Fase 1E (dasbor, log audit, uji demo) selesai

**Fase:** 1E → selesai, kecuali deploy demo ke cPanel (perlu akses server; panduan siap). **Berikutnya:** deploy demo ke subdomain, presentasi ke LPK, lalu Fase 2.

### Ringkasan

Setiap dasbor kini dimulai dari daftar "Perlu tindakan" yang langsung membuka halaman kerjanya. Siswa melihat ujian yang bisa dikerjakan, progres 8 butir kesiapan, poin, dan rapor terakhir. Pimpinan punya halaman log audit untuk akses data, keputusan, dan perubahan data, dan keputusan yang sebelumnya belum tercatat kini dicatat per siswa. Semua halaman tiap peran ditelusuri otomatis di lebar HP; masalah tata letak yang ditemukan diperbaiki di 40 halaman. Data demo bisa diisi ulang di server dengan satu perintah. Keputusan desain: K-094–K-098.

### Yang dikerjakan

1. **Dasbor** (`DashboardController`, `pages/dashboard.tsx`):
    - Komponen baru `components/lms/task-list.tsx` (ikon + kata per jenis, jumlah, seluruh baris bisa diklik), `exam-action.tsx` (tombol Mulai/Lanjutkan/Coba lagi dipakai bersama halaman Ujian saya), dan `StatCard` dengan `href`.
    - Pimpinan/admin: tugas SP, rapor bulan lalu per kelas (belum dibuat/draf/belum dikirim), siswa hijau belum diputuskan, direkomendasikan belum terdaftar seleksi, dokumen belum dicek; tautan ke corong lengkap dan halaman angkatan.
    - Guru: tugas absensi 7 hari, nilai ujian kertas, catatan rapor kelas wali; kartu "Kelas yang diampu" dengan tautan rekap absen, kebugaran, kesiapan; tombol "Input tes" pada sesi tes fisik.
    - Siswa: ujian terbuka, progres kesiapan dengan nilai dan target, poin dengan ambang dari rule set (tidak di-hardcode lagi), nilai ujian terakhir, rapor final terakhir.
    - `app/Support/Exams/StudentExamList` (daftar ujian siswa, dipakai dasbor dan Ujian saya) dan `SelectionTracker::candidates()` (dipakai dasbor dan halaman seleksi).
2. **Log audit** (`AuditLogController`, `pages/audit-logs/index.tsx`, `app/Support/Audit/AuditCatalog`):
    - Route `pengaturan/log-audit` khusus pimpinan; modul "Log Audit" di `config/lms.php` (grup Pengaturan).
    - Saringan jenis (dengan jumlah), pengguna, siswa (NIS/nama; ikut mencakup rapor siswa itu), tanggal; 50 baris per halaman.
    - Tautan "Log akses" di profil siswa untuk pimpinan.
    - Pencatatan baru: `discipline.recorded`, `discipline_rule.saved`, `interview.recorded/updated/deleted`, `exam.paper_scored` (hanya bila nilai berubah), `selection.round_saved`, `selection.registered` dan `selection.stage_recorded` per siswa (hanya bila hasil/nilai berubah), `selection.participation_removed`, `journey.certificate_recorded/deleted`.
3. **Data demo:** `DemoAuditSeeder` menurunkan ±1.200 catatan log dari data demo 60 hari terakhir (K-097).
4. **Deploy demo:** perintah `php artisan lms:demo-reset` (menolak di produksi), jadwal opsional pukul 02.00 lewat `LMS_DEMO_AUTO_RESET`, panduan §4.4a dan baris masalah umum di docs/05.
5. **Tampilan HP:** 81 grid responsif di 40 halaman dan komponen diberi `grid-cols-1`; daftar jadwal dasbor disusun ulang (jam + isi satu baris, tombol di baris bawah).

### Masalah & solusi

| Masalah                                                                        | Solusi                                                                                                                                        |
| ------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Kartu "Nilai ujian terakhir" dan "Ujian & tryout" melebar ke kanan di HP       | Grid tanpa kolom dasar memakai `auto`, jadi teks panjang ikut melebarkan kolom. Semua grid responsif diberi `grid-cols-1` (`minmax(0, 1fr)`). |
| Grafik poin di halaman disiplin siswa melebar di HP                            | Penyebab sama (grid pembungkus); ikut terperbaiki.                                                                                            |
| Tautan "Rekap absen" di dasbor guru membuka 404                                | Halaman rekap memakai ID kelas, bukan nama. Diperbaiki; ditemukan oleh tes baru.                                                              |
| Kartu poin di dasbor siswa membuka halaman staf (403)                          | Diarahkan ke `/disiplin`, halaman poin milik siswa sendiri.                                                                                   |
| Pembimbing asrama melihat tautan "Grafik lengkap" kebugaran yang ditolak (403) | Tautan disembunyikan untuk peran itu.                                                                                                         |
| Hitungan per jenis log memuat semua baris                                      | Diganti `GROUP BY action`.                                                                                                                    |
| Penelusuran otomatis tersangkut di tautan unduhan templat impor                | Penelusur melewati respons yang bukan HTML.                                                                                                   |

### Verifikasi

- `php artisan test`: 123 tes lolos (20.517 asersi), termasuk 7 tes baru di `tests/Feature/DashboardAuditTest.php` (tugas dasbor membuka halaman yang benar, kelas guru, dasbor siswa, log audit hanya untuk pimpinan, saringan, pencatatan per siswa, reset demo ditolak di produksi).
- `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build`: lolos.
- Browser:
    - Semua halaman yang bisa dibuka tiap peran ditelusuri otomatis di lebar 375 px, mengikuti satu tautan per pola halaman: pimpinan 57, admin 55, guru1 39, guru3 40, asrama 11, siswa 13 + 19. Hasilnya tanpa overflow, tanpa 403/500.
    - Dasbor pimpinan di laptop: 22 tautan dicek, semuanya 200.
    - guru3 di HP: dari dasbor "Absen" → simpan → toast.
    - Siswa `1400001` di HP: tombol "Mulai" tryout dari dasbor → halaman persiapan.
    - Pimpinan: profil siswa → "Log akses" → log tersaring.
- Data demo diisi ulang (`migrate:fresh --seed`) setelah uji browser.

### Langkah berikutnya

1. Deploy demo ke subdomain cPanel sesuai docs/05 (butuh akses cPanel), lalu `lms:demo-reset --force` pagi hari sebelum presentasi.
2. Presentasi ke LPK memakai skenario docs/02 §3.
3. Setelah presentasi: konsep final, kurikulum resmi, dan data asli untuk Fase 2.

---

## 10 Desember 2026 — Fase 1D (rapor, kesiapan, seleksi, perjalanan) selesai

**Fase:** 1D → selesai. **Berikutnya:** 1E (dasbor per peran, log audit, uji demo end-to-end, deploy demo).

### Ringkasan

Rapor bulanan kini dibuat sebagai draf per kelas dari data LMS. Guru menulis catatan dan target, pimpinan memfinalkan (isi dibekukan), lalu tautan rapor dikirim ke wali lewat WhatsApp dan dibuka tanpa login. Indikator kesiapan 8 butir dihitung dari rule set, dan guru/pimpinan memutuskan rekomendasi dengan alasan. Jadwal rekrutmen menyimpan hasil 8 tahap per siswa, dan corong per angkatan menunjukkan berapa yang direkomendasikan, lolos per tahap, dan berangkat. Siswa yang lolos dilacak sampai alumni. Keputusan desainnya dicatat sebagai K-086–K-093.

### Yang dikerjakan

1. **Aturan bersama**:
    - `app/Support/Students/Lifecycle`: perpindahan status siswa selalu tercatat di `student_status_logs`; `forward()` hanya memajukan status sesuai urutan perjalanan.
    - `app/Support/Reports/MonthlyReport`: isi rapor satu bulan (kehadiran, bahasa per aspek dan per ujian, matematika, tes fisik awal/akhir bulan vs target, wawancara, disiplin), daftar bulan per kelas.
    - `app/Support/Readiness/ReadinessIndicator`: 8 butir kesiapan dengan kueri per kelas sekaligus (tanpa N+1); butir tanpa ambang rule set = "tidak dinilai".
    - `app/Support/Selection/SelectionTracker` (status partisipasi dari hasil tahap, tahap yang masih terbuka) dan `SelectionFunnel` (corong per angkatan; versi ringkas untuk dasbor).
2. **Rapor** (`ReportCardController`, `report-cards/*`, `components/lms/report-card.tsx`, `share-buttons.tsx`):
    - Daftar per kelas dan bulan: buat draf, finalkan semua yang lengkap, status per siswa (catatan, final, terkirim, dibuka wali), tombol WhatsApp dan salin tautan.
    - Halaman rapor: pratinjau dokumen A4, catatan guru dan target ("Simpan & berikutnya"), finalisasi, kirim ke wali, buka kembali, navigasi antarsiswa.
    - Halaman cetak (tanpa layout) untuk staf, siswa, dan wali; siswa melihat rapornya sendiri yang sudah final.
    - Tautan wali `rapor-wali/{id}` bertanda tangan, 90 hari (`config/lms.php` `report_link_days`), dibatasi 60 permintaan/menit.
3. **Kesiapan** (`ReadinessController`, `readiness/*`): tabel per kelas dengan ikon 8 butir, filter warna, keputusan terakhir; halaman siswa dengan rincian butir, formulir keputusan + alasan, dan riwayat keputusan beserta salinan indikator. Siswa diarahkan ke halamannya sendiri.
4. **Seleksi** (`SelectionController`, `selection/*`, `components/lms/selection.tsx`): corong per angkatan (batang satu warna, 8 tahap menjorok), jumlah siswa direkomendasikan yang belum terdaftar, daftar jadwal; halaman jadwal dengan pendaftaran peserta, input hasil per tahap untuk semua peserta (nilai matematika otomatis lolos/gugur dari `math.min_correct`, "Isi yang kosong: lolos"), dan tabel hasil 8 tahap.
5. **Perjalanan & alumni** (`JourneyController`, `journey/*`): tab pasca-seleksi dan alumni dengan jumlah per status, halaman siswa dengan linimasa tonggak (rincian penempatan/usaha), sertifikat bahasa, dan riwayat seleksi.
6. **Migrasi** `2026_12_10_200001_add_viewed_at_to_report_cards`; kunci rule set baru `readiness.required_documents` (docs/03).
7. Modul Rapor Bulanan, Kesiapan Seleksi, Pelacak Seleksi, dan Perjalanan & Alumni di `config/lms.php` menjadi `siap`. Dasbor kini memakai `SelectionFunnel::summary()`, jadi angkanya sama dengan halaman seleksi.
8. **Data demo** (`DemoCohortSeeder`):
    - Rapor November: 139-A final semua (17 terkirim, 6 sudah dibuka wali), 138-A draf (sebagian sudah ada catatan).
    - Tes fisik kini berprogres dari awal angkatan, dokumen wajib dan pra-MCU angkatan 138/139 sebagian besar lengkap, jadi indikator kesiapan bervariasi (138-A: hijau, kuning, dan merah).
    - Dua keputusan kesiapan baru di 139-A (satu direkomendasikan, satu belum siap).

### Masalah & solusi

- **Indikator hampir semua merah** di data demo awal: tes fisik hanya diisi 8 Jumat terakhir dari nilai awal yang sama, dan dokumen/pra-MCU acak. Diperbaiki dengan progres tes fisik yang deterministik sejak awal angkatan dan kelengkapan dokumen yang terarah.
- **`Collection::loadMissing` tidak ada** di koleksi biasa: indikator membungkus siswa dengan `Eloquent\Collection` dulu.
- **Seeder gagal "no such column: demo_outcome"**: model hasil seeder membawa atribut bantu, sehingga `update()` ikut menyimpannya. Diperbaiki dengan `fresh()` sebelum `Lifecycle::move`.
- **Tes lama yang kadang gagal** (`ExamEngineTest::test_access_rules`): `ExamBuilder` mengacak soal tanpa seed, jadi ujian kelas lain kadang memakai soal yang sama. Tes kini memilih soal yang tidak muncul di ujian mana pun yang terlihat oleh siswa luar.
- **Form rapor membawa teks siswa sebelumnya** saat "Simpan & berikutnya": komponen kini di-_key_ per rapor, dan setelah simpan nilai baru menjadi acuan "belum disimpan" (tombol Finalkan langsung aktif).
- **Klik cepat di dialog hasil tahap** hanya menyimpan klik terakhir karena setter memakai data lama; kini memakai `setData((data) => …)`.
- **Tahap bawaan dialog** melompati tahap yang hasilnya masih "menunggu"; kini "menunggu" dihitung belum selesai.
- **Label corong** dibuat huruf kecil semua ("wawancara im japan", "mcu"); kini hanya huruf pertama yang dikecilkan dan singkatan tetap.
- **Berangkat 0 di angkatan 137** memang benar (seleksi 20 Okt, 10 siswa masih pelatihan Tahap I), tetapi membingungkan; baris berangkat kini menampilkan "10 dalam persiapan".
- **Tanggal di masa depan**: sertifikat demo dibuat 10 bulan setelah berangkat (angkatan 124 → Jan 2027) dan usaha alumni 96 dua bulan setelah pulang (Feb 2027). Sertifikat dipindah ke masa Tahap II, tanggal usaha dibatasi hari ini, dan tonggak baru ditolak bila bertanggal di masa depan (`before_or_equal:today`, input `max`).

### Verifikasi

- `php artisan test`: **116 tes lolos**. Tes baru `tests/Feature/ReportSelectionTest.php` (12 tes):
    - rapor 140-A dari draf sampai final, isi beku, terkirim, dibuka wali tanpa login, tautan diubah/tanpa tanda tangan/kedaluwarsa ditolak;
    - rapor dibuka kembali tersembunyi dari wali;
    - siswa hanya melihat rapornya yang final;
    - indikator mengikuti rule set, keputusan oleh guru (admin 403, alasan wajib), status siswa maju dan mundur;
    - jadwal seleksi: pendaftaran, gugur matematika → aktif, lolos 8 tahap → `lolos_seleksi`;
    - corong angkatan 137 dihitung dari database;
    - tonggak hanya memajukan status, tanggal masa depan ditolak, sertifikat, tab alumni;
    - dasbor memakai corong yang sama; format nomor WhatsApp; data demo tanpa tanggal masa depan.
- Pemeriksaan lain lolos: `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build`, `php artisan migrate:fresh --seed`.
- Browser (pimpinan):
    - daftar rapor 139-A (21 final, 17 terkirim, 6 dibuka wali);
    - pesan `wa.me` ke `62…` dengan tautan;
    - tautan wali dibuka tanpa cookie (200, tanpa pengguna), tautan diubah → 403, halaman cetak lengkap sampai tanda tangan;
    - catatan rapor 138-A disimpan lalu difinalkan, "Simpan & berikutnya" pindah ke siswa berikutnya dengan form kosong;
    - kesiapan 138-A dan keputusan "Belum siap" dengan alasan;
    - corong 137 dan 124;
    - dialog hasil pemeriksaan fisik (5 lolos, 1 gugur);
    - halaman perjalanan, alumni, dan linimasa siswa di Jepang.
- Data demo direset (`migrate:fresh --seed`) setelah uji browser.

### Langkah berikutnya

- Fase 1E: dasbor per peran dengan tautan aksi, halaman log audit, uji skenario demo end-to-end di HP, deploy demo ke cPanel.
- PDF rapor dari server (dompdf + Noto Sans JP) bisa ditambahkan bila LPK membutuhkannya. Ini perlu izin memasang paket.
- Daftar dokumen wajib kesiapan (`readiness.required_documents`) dan format rapor perlu dicek LPK.

---

## 10 Desember 2026 — Fase 1C (FMD dan disiplin) selesai

**Fase:** 1C → selesai. **Berikutnya:** 1D (rapor, kesiapan, seleksi).

### Ringkasan

Guru kini menginput hasil tes fisik Jumat untuk satu kelas sekaligus, dan setiap siswa punya grafik tren dengan garis target dari rule set. Wawancara tiruan dinilai dengan rubrik 6 kriteria. Poin disiplin dicatat dari katalog, dan saat saldo mencapai ambang, sistem otomatis mengusulkan SP yang kemudian disetujui pimpinan dan bisa dicetak. Keputusan desainnya dicatat sebagai K-080–K-085.

### Yang dikerjakan

1. **Aturan bersama** (`app/Support/Fmd`, `app/Support/Discipline`):
    - `FitnessStandard`: daftar ukuran (lari menurut `fitness.run_distance_m`, push-up, sit-up, tinggi, berat), target dari rule set, parser input (`12:30`, `12.30`, `1230`, `52,5`) dengan batas wajar, dan format tampilan.
    - `InterviewRubric`: 6 kriteria dengan deskripsi level 1/3/5, 10 pertanyaan latihan, hasil Siap/Perlu latihan dari `interview.ready_average` dan `interview.min_score` (kunci rule set baru).
    - `DisciplineLedger`: saldo, ambang SP1/SP2/(SP3), status ("Aman"/"Ambang SPx" + sisa poin ke level berikutnya), usulan SP otomatis dengan alasan, dan cakupan catatan per peran.
2. **Kebugaran** (`FitnessController`, `fitness/index`, `fitness/edit`, `fitness/show`):
    - Ringkasan per kelas: nilai terakhir, ikon memenuhi/belum, perubahan dari tes sebelumnya, simulasi matematika terakhir dari mesin ujian, dan filter "hanya yang belum memenuhi".
    - Input massal per kelas dan tanggal: pilih jenis tes, Enter turun ke bawah, cek format dan target langsung per sel, nilai tes sebelumnya sebagai petunjuk, sel kosong menghapus (K-080).
    - Halaman siswa: kartu nilai terakhir, grafik tren tiap tes + simulasi matematika dengan garis target, dan tabel riwayat. Siswa hanya melihat miliknya; staf yang membuka dicatat di log audit.
3. **Grafik tren** (`components/lms/trend-chart.tsx`): SVG buatan sendiri tanpa pustaka. Satu warna, garis 2px, titik dengan cincin, grid tipis, label nilai terakhir, garis referensi putus-putus, crosshair + tooltip (juga dengan tombol panah), dan sumbu dibalik untuk lari.
4. **Wawancara tiruan** (`InterviewController`, `interviews/index`, `interviews/form`, `interviews/student`):
    - Daftar per kelas (jumlah sesi, hasil terakhir, perubahan dari sesi pertama) + sesi terbaru dengan batang nilai per kriteria.
    - Formulir: tombol 1–5 per kriteria dengan deskripsi rubrik tersorot, rata-rata dan hasil langsung, sesi sebelumnya, dan pertanyaan latihan (K-081).
    - Halaman siswa: nilai terakhir, umpan balik, riwayat, apa yang dinilai, dan pertanyaan latihan.
5. **Disiplin** (`DisciplineController`, `DisciplineRuleController`, `WarningLetterController`, `discipline/*`):
    - Tab saldo poin (batang saldo dengan tanda ambang), surat peringatan, dan catatan terbaru; filter kelas/penghuni asrama.
    - Dialog "Catat poin": satu jenis catatan untuk banyak siswa, saldo sebelum → sesudah, dan peringatan bila memunculkan usulan SP (K-083).
    - Halaman siswa: saldo, status, grafik saldo dengan garis ambang SP, SP, dan riwayat.
    - Katalog poin untuk pimpinan/admin (K-082).
    - Persetujuan SP oleh pimpinan (alasan wajib saat menolak) dan halaman cetak SP A4 (K-084, K-085).
6. **Migrasi** `2026_12_10_100001_add_decision_note_to_warning_letters` (docs/03).
7. Modul Kebugaran, Wawancara Tiruan, dan Poin Disiplin & SP di `config/lms.php` menjadi `siap`. Dasbor menautkan "SP menunggu persetujuan" ke antrean SP; profil siswa menautkan ke grafik kebugaran dan riwayat poin. `NativeSelect` kini mendukung `<optgroup>`.
8. **Data demo** (`DemoCohortSeeder`):
    - Tinggi dan berat badan di tes pertama dan terakhir tiap siswa.
    - Wawancara untuk angkatan 137–140 dihitung lewat `InterviewRubric` (153 sesi).
    - Tiga siswa bermasalah sampai SP1 lewat `DisciplineLedger::propose`: satu menunggu persetujuan (`1380010`), satu ditolak dengan catatan (`1390005`), satu disetujui (`1400007`).
    - Siswa `1400003` (140-A) sengaja di **22 poin**: satu "Terlambat" (−2) memunculkan usulan SP1 saat demo.

### Masalah & solusi

- **Riwayat dan grafik saldo terbalik**: relasi `Student::disciplineRecords()` sudah berurutan terbaru dulu (`latest('occurred_on')`), jadi `orderBy('occurred_on')` hanya menjadi urutan kedua. Akibatnya saldo dijumlah dari catatan terbaru, dan rincian di surat SP ikut terbalik. Diperbaiki dengan `reorder()`, dan tes kini memeriksa urutan grafik, riwayat, dan rincian SP.
- **Target tanpa rule set**: `FitnessStandard` tidak memakai angka bawaan bila rule set tidak mengisi target, sehingga tidak ada ambang yang di-hardcode. Tes unit memastikan target kosong menghasilkan "tanpa penilaian", bukan "belum memenuhi".
- **Status katalog**: checkbox yang tidak dicentang tidak terkirim, jadi `is_active` di form ubah memakai pilihan Aktif/Nonaktif.
- **Tanda minus**: alasan SP dan toast memakai "−" (minus), sama dengan tampilan poin.

### Verifikasi

- `php artisan test`: **104 tes lolos**. Tes baru:
    - `tests/Feature/FmdDisciplineTest.php` (10 tes): input lari 24 siswa dalam berbagai format + grafik siswa; input salah ditolak per sel; target dari rule set; akses siswa; rubrik wawancara; pelanggaran 22 → 20 memunculkan usulan SP1, disetujui pimpinan, dicetak; penolakan + usulan ulang; cakupan per peran; katalog; tampilan siswa.
    - `tests/Unit/FitnessStandardTest.php` (18 kasus): parser, format, target, dan hasil wawancara.
- Pemeriksaan lain lolos: `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build`, `php artisan migrate:fresh --seed`.
- Browser:
    - guru3 menginput lari 20 siswa kelas 141-A (salah ketik `12:75` ditandai merah), tersimpan dengan toast; ringkasan menunjukkan 10/24 memenuhi;
    - grafik siswa `1410010`: 11:42 di atas garis target 12:00 (sumbu dibalik);
    - guru1 mencatat "Terlambat" untuk `1400003`: dialog menampilkan 22 → 20 dan "usul SP1", lalu toast usulan SP;
    - pimpinan menyetujui di tab SP dan membuka halaman cetak SP;
    - formulir wawancara (rata-rata langsung, rubrik tersorot, sesi sebelumnya);
    - siswa `1400007` di tampilan HP: saldo 13, ambang SP1, grafik, dan riwayat.
- Data demo direset (`migrate:fresh --seed`) setelah uji browser.

### Langkah berikutnya

- Fase 1D: draf rapor bulanan (kehadiran, nilai, kebugaran, wawancara, disiplin), indikator kesiapan + keputusan rekomendasi, jadwal rekrutmen dan hasil 8 tahap.
- Target tes fisik perempuan belum ada di rule set (semua siswa demo laki-laki). Perlu angka dari LPK bila ada siswa perempuan.
- Format nomor SP dan isi surat perlu dicek LPK sebelum dipakai sungguhan.

---

## 9 Desember 2026 — Fase 1B (mesin ujian) selesai

**Fase:** 1B → selesai. **Berikutnya:** 1C (FMD dan disiplin).

### Ringkasan

Satu mesin ujian kini dipakai untuk kuis bab, tryout IM Japan, simulasi matematika, dan contoh JFT-Basic. Admin menyusun format tes. Guru membuat ujian untuk satu kelas, lalu soal dipilih otomatis per bagian. Siswa mengerjakan di HP/PC dengan waktu yang dipegang server, dan nilainya keluar otomatis. Untuk yang mengerjakan di kertas, guru mencetak soal lalu menginput jumlah benar per bagian. Keputusan desainnya dicatat sebagai K-070–K-079.

### Yang dikerjakan

1. **Migrasi** `2026_12_08_200001_add_exam_runtime_columns`: `exams.max_attempts`, `exam_attempts.current_section`, `exam_attempts.section_started_at` (docs/03).
2. **Bank soal** (`QuestionController`, `questions/*`):
    - Tambah, ubah, dan hapus soal; filter kategori/bab; validasi furigana.
    - Gambar dan audio di disk privat; audio bisa berupa berkas atau naskah TTS.
    - Kotak pilihan yang kosong dibuang dan hurufnya diurutkan ulang; kunci ikut pindah.
    - Soal yang sudah dipakai ujian tidak bisa dihapus.
3. **Format tes** (`ExamBlueprintController`, `exams/blueprints`):
    - Editor bagian dinamis: kategori, topik matematika, jumlah soal, menit per bagian.
    - Pengaturan navigasi, batas putar audio, acak soal/opsi, dan cara skor.
    - Tiap format menunjukkan stok soal tersedia vs dibutuhkan; yang kurang ditandai kuning.
    - Hanya pimpinan/admin yang bisa mengubah (K-079).
4. **Ujian** (`ExamController`, `ExamBuilder`, `exams/index`, `exams/show`):
    - Membuat ujian dari format tes dengan rentang bab, paket matematika bergiliran, dan judul otomatis.
    - Status draf/dibuka/ditutup; susun ulang dan hapus hanya selama belum ada percobaan (K-070).
    - Halaman detail guru: kartu ringkasan, hasil per siswa (percobaan terbaik, riwayat, pindah tab, mode), dan tab "Soal & kunci" dengan persentase benar per butir soal.
5. **CBT** (`ExamAttemptController`, `ExamScorer`, `AttemptPaper`, `exams/prepare`, `exams/take`, `exams/result`):
    - Halaman persiapan: aturan, daftar bagian, sisa percobaan, dan cek suara Jepang.
    - Timer dari server + jeda 20 detik; percobaan yang ditinggal dinilai saat dibuka (K-071).
    - Jawaban dikirim per pilihan lewat `fetch` (`lib/http.ts`); antrean dikirim ulang tiap 4 detik dan saat online.
    - Navigasi terkunci per bagian dengan pindah otomatis (K-072); batas putar audio dihitung server (K-073).
    - Urutan soal/opsi diacak per percobaan (K-074); pindah tab dicatat (K-078).
    - Halaman hasil: nilai, nilai per bagian, riwayat, dan pembahasan setelah ujian ditutup (K-076).
6. **Kertas** (`ExamPaperController`, `exams/print`, `exams/paper`):
    - Halaman cetak A4: naskah, lembar jawaban kosong/bernama, kunci + naskah menyimak untuk guru.
    - Grid input jumlah benar per bagian; Enter turun ke baris berikutnya; total dan persen langsung dihitung (K-077).
7. **Soal contoh** (`QuestionBankSeeder`):
    - 279 soal orisinal: kana 26, kosakata 35, tata bahasa 32, ungkapan 12, menyimak 12 (naskah TTS dengan dua pembicara), membaca 8, pengetahuan program 4, matematika 150.
    - Format baru "Kuis kana"; bagian membaca JFT jadi 8 soal.
8. **Data demo** (`DemoCohortSeeder::exams()`):
    - Riwayat: simulasi matematika kertas mingguan (angkatan 137–141) dan dua tryout CBT (137–139).
    - Ujian berjalan: tryout 140-A (campuran; ada nilai kertas, percobaan ulang, dan pindah tab; siswa `1400001` sengaja belum mengerjakan untuk demo), kuis kana 141-A, contoh JFT 139-A, dan draf kuis bab 5–6 untuk 140-B.
9. **Pemutar TTS**: `speakable()` membuang label pembicara (`男：`) dan markup furigana sebelum dibacakan (rate 0,9, suara ja-JP).
10. Modul "Ujian & Tryout" di `config/lms.php` menjadi `siap`. Dasbor siswa tidak lagi menampilkan percobaan yang masih berlangsung.

### Masalah & solusi

- **Huruf pilihan setelah diacak** tampil `A C D B` karena memakai kunci asli. Sekarang huruf mengikuti posisi di layar, dan kunci tetap disimpan dengan huruf aslinya (K-074).
- **Pindah tab ikut terhitung saat reload**, dan permintaannya bisa gagal kalau siswa pindah aplikasi saat sinyal lemah. Sekarang dihitung saat siswa kembali ke halaman (K-078).
- **Ujian kertas yang sudah dinilai** masih berlabel "Dikerjakan di kertas" di riwayat siswa. Label itu kini hanya muncul untuk ujian kertas yang masih dibuka dan belum dinilai, dan ujian itu tampil di "Bisa dikerjakan".
- **Simpan jawaban bersamaan**: versi pertama menolak `flush()` kedua saat pengiriman masih berjalan, sehingga "Kumpulkan" bisa salah melapor gagal. Sekarang pengiriman berjalan satu per satu: `flush()` menunggu pengiriman yang sedang berjalan.
- **Tipe TypeScript**: `PaperSection & {questions: X[]}` tetap bertipe soal lama. Diganti `Omit<PaperSection, 'questions'> & {…}`.
- **Halaman tanpa layout** (`exams/take`, `exams/print`): `Component.layout = null` tidak andal, jadi ditangani di resolver layout `app.tsx`.
- **Seeder**: kolom `classroom_id`/`status` jadi ambigu setelah join ke `students`, jadi diberi nama tabel.

### Verifikasi

- `php artisan test`: **76 tes lolos**. Tes baru di `tests/Feature/ExamEngineTest.php` (8 tes):
    - guru membuat dan membuka tryout dari format tes;
    - siswa mengerjakan CBT dengan skor otomatis 32/45 → lulus, pembahasan baru terbuka setelah ditutup;
    - batas percobaan dari rule set;
    - timer server, jeda, dan status kedaluwarsa;
    - bagian terkunci dan batas putar audio;
    - nilai kertas;
    - form bank soal;
    - hak akses.
- Pemeriksaan lain lolos: `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build`, `php artisan migrate:fresh --seed`.
- Browser:
    - guru2: daftar ujian, detail + analisis butir soal, input nilai kertas (36/45 → 80%), halaman cetak;
    - siswa `1400001` di tampilan HP (375 px): persiapan → mulai → jawaban tersimpan (200) → reload tetap di tempat → kumpulkan → hasil tanpa pembahasan;
    - siswa `1390021` di JFT: pindah bagian 1→2→3, audio diputar sekali, setelah reload tetap terkunci.

### Langkah berikutnya

- Fase 1C: input tes fisik massal + grafik tren, wawancara tiruan, poin disiplin + usulan SP.
- Simulasi matematika di FMD (1C) memakai mesin ujian yang sudah ada.
- Belum diuji: suara TTS di HP Android/iOS sungguhan (hanya browser desktop). Perlu dicek di perangkat kelas sebelum presentasi.

---

## 8 Desember 2026 — Fase 1A (akademik inti) selesai

**Fase:** 1A → selesai. **Berikutnya:** 1B (mesin ujian).

### Ringkasan

Admin kini bisa menyiapkan angkatan dari nol, dan guru bisa mengabsen dari HP. Admin membuat angkatan dan kelas, memilih template jadwal, lalu sesi dua minggu langsung terbentuk. Siswa ditambah lewat form atau impor Excel/CSV, lengkap dengan akun login, wali, checklist dokumen, dan persetujuan. Guru mengabsen per sesi sekaligus menandai bab yang diajarkan, dan dari situ terbentuk progres kurikulum dan rekap kehadiran. Sebelumnya di sesi yang sama, lembar contoh matematika dari LPK diolah menjadi generator soal, dan TTS disetujui untuk audio sementara.

### Masukan LPK (8 Des 2026)

- **Contoh soal matematika** (foto lembar tes) → K-014 diperbarui: 50 soal isian singkat, 30 menit, urutan topik tetap. `App\Support\Exams\MathSheetGenerator` membuat paket soal orisinal dengan angka berbeda, dan jawabannya dihitung dengan aritmetika bilangan bulat (tidak diketik manual). `QuestionBankSeeder` membuat 3 paket × 50 soal + format tes "Matematika IM Japan (format LPK)". Total bank soal demo 171 soal. Tes: `tests/Unit/MathSheetTest.php`.
- **Audio** → K-013: pakai **TTS** dulu. Soal menyimak menyimpan naskah Jepang orisinal (`audio_source = tts`) dan dibacakan suara ja-JP bawaan browser di Fase 1B.
- **Jadwal** dan **daftar isi Tekisuto** belum ada → tetap memakai template jadwal yang bisa diubah dan bab contoh (daftar "Masih menunggu" di 01).

### Yang dikerjakan

1. **Program & angkatan**:
    - Dialog tambah/ubah program, angkatan, dan kelas (`ProgramController`, `BatchController`, `ClassroomController`).
    - Halaman detail angkatan `batches/show` menampilkan kelas, statistik, dan daftar siswa.
    - Nomor angkatan berikutnya disarankan otomatis. Rencana selesai dihitung dari durasi program.
    - Angkatan/kelas hanya bisa dihapus bila belum ada siswa atau absensi.
2. **Jadwal**:
    - Editor template `schedule/templates`: grid 7 hari, slot bisa untuk beberapa hari sekaligus, slot satu audiens tidak boleh tumpang tindih, template bisa disalin, hanya satu template bawaan.
    - `SessionGenerator` dipakai saat kelas dibuat (14 hari mulai hari ini, atau mulai tanggal angkatan bila belum mulai) dan dari tombol "Buat sesi" (rentang bebas, maks. 120 hari).
    - Sesi asrama (jisshujikan) dibuat satu per tanggal untuk semua kelas.
    - Halaman `schedule/index` menampilkan tampilan mingguan per kelas atau asrama, tambah/ubah/hapus sesi, dan dialog **libur per tanggal** (status `batal`, K-036). Siswa hanya melihat kelasnya (+ asrama bila tinggal di asrama).
3. **Absensi** (`AttendanceController`, `Roster`):
    - Daftar sesi per tanggal, dengan sesi milik pengguna di atas.
    - Halaman absen: semua siswa terisi Hadir secara bawaan, tombol H/T/I/S/A besar, catatan per siswa, bab yang diajarkan disarankan otomatis (bab berikutnya, atau bab pertama untuk kelas baru), dan bar simpan yang menempel di bawah.
    - Rekap per kelas/asrama: persentase, jam belajar, dan siswa di bawah batas kehadiran dari rule set. Bisa diunduh CSV (`;` + BOM agar langsung terbaca Excel).
    - Halaman "Absensi saya" untuk siswa.
    - Hak akses: guru = sesi kelas, pembimbing asrama = jisshujikan, manajemen = semua (`ClassSession::canBeManagedBy`).
4. **Siswa**:
    - Form tambah/ubah (`students/form`). `StudentRegistrar` membuat NIS (nomor angkatan + urutan), akun login, enrollment, wali utama, log status, dan checklist 11 dokumen dalam satu transaksi.
    - Profil (`StudentRecordController`): wali, persetujuan (versi dari pengaturan, bisa dicabut), ubah status (berhenti → enrollment ditutup), dan MCU. Semua tercatat di log audit.
    - Dokumen: status + unggah berkas ke disk privat, unduhan diaudit. Halaman matriks `documents/index` dengan filter "hanya yang belum lengkap".
5. **Impor siswa** (`StudentImportController`, `StudentImport`, `SpreadsheetReader`):
    - Pembaca XLSX tanpa paket tambahan (ZipArchive + SimpleXML; shared strings, inline string, tanggal Excel). CSV dengan deteksi `;`/`,` dan fallback Windows-1252.
    - Normalisasi jenis kelamin, tanggal (3 format), pendidikan (SMK wajib jenis teknik/non-teknik), hubungan wali, dan nomor HP.
    - Pratinjau disimpan di cache database 30 menit, dengan token sekali pakai. Setelah impor muncul lembar akun berisi NIS + password awal yang bisa dicetak.
6. **Kurikulum**: admin mengubah bab dan isi bab (kosakata, pola kalimat). Kartu progres per kelas menampilkan bab yang sudah diajarkan, bab kritis seleksi, bab terakhir, dan bab berikutnya. Pilih kelas untuk melihat tanggal tiap bab diajarkan.
7. **Dasbor**: tombol "Absen" langsung di daftar sesi guru dan pembimbing asrama; sesi `batal` tampil sebagai "Libur".
8. **Komponen bersama** (`resources/js/components/lms/`): `form.tsx` (Field, NativeSelect, ChoiceChips, FormDialog), `batch-forms.tsx`, `schedule-dialogs.tsx`, `attendance.tsx`, `student-records.tsx`.
9. **Modul** `kelas-jadwal`, `absensi`, `dokumen` → status `siap` di `config/lms.php`.
10. **Data demo**: sesi dan absensi kelas berjalan sekarang dibuat sejak tanggal mulai angkatan (sebelumnya hanya 20 hari terakhir), sehingga progres bab dan rekap terlihat seperti kelas yang sungguh berjalan. Hasilnya 597 sesi dan ±10.000 baris absensi, dengan seeding tetap ±4 detik.
11. **Keputusan baru**: K-035 (shift = label), K-036 (libur = status `batal`), K-037 (alur absensi), K-038 (impor siswa), K-059 (password awal acak sekali tampil), K-060 (cost bcrypt password awal).

### Masalah & solusi

- **Hari terakhir hilang dari rentang tanggal (SQLite).** Kolom `date` tersimpan sebagai `2026-12-22 00:00:00`, sehingga `whereBetween('session_date', ['…', '2026-12-22'])` tidak memasukkan tanggal 22. Akibatnya, generate ulang menggandakan sesi di hari terakhir, rekap tidak memasukkan hari ini, dan tampilan minggu kehilangan hari Minggu. Ditemukan oleh tes. Solusi: scope `ClassSession::onDates($dari, $sampai)` (`>= dari` dan `< sampai + 1 hari`) dipakai di semua tempat; aman juga di MySQL.
- **Impor 300 siswa bisa melewati batas waktu cPanel.** Hash bcrypt cost 12 ±200 ms per akun, sehingga 300 siswa ±60 detik. Solusi (K-060): password awal di-hash cost 10 (±4× lebih cepat), lalu ditingkatkan otomatis saat login pertama. Karena login memakai `Fortify::authenticateUsing` kustom, rehash ditambahkan sendiri di callback tersebut. Request impor juga memanggil `set_time_limit(180)` bila diizinkan hosting.
- **Kelas untuk angkatan yang belum mulai tidak mendapat sesi.** Rentang 14 hari dimulai dari hari ini lalu dipotong ke tanggal angkatan, sehingga hasilnya kosong. Solusi: mulai dari tanggal yang lebih akhir antara hari ini dan tanggal mulai angkatan.
- **Pesan "34 sesi dibuat" vs kartu kelas "30 sesi".** Angka itu ikut menghitung sesi asrama. Solusi: `SessionGenerator` memisahkan hitungan kelas dan asrama ("30 sesi kelas dibuat (+4 sesi asrama)").
- **Kelas baru: bab bawaan "Tanpa bab".** Solusi: kelas yang belum pernah menandai bab disarankan bab pertama (Hiragana).
- **Progres bab kelas 138-A tampil 0/37** walau sudah minggu ke-15, karena data demo hanya mencakup 20 hari terakhir (masa review). Diperbaiki di seeder (poin 10).
- `vendor/bin/pint --dirty` butuh Git (proyek belum memakai Git), jadi dijalankan tanpa `--dirty`. Rute GET impor dinamai `importMethod` oleh Wayfinder karena `import` adalah kata kunci.

### Verifikasi

- `php artisan test`: **68 tes / 19.669 assertion, lulus**. 14 tes baru di `tests/Feature/AcademicCoreTest.php`: angkatan → kelas → sesi dua minggu, generate ulang tidak dobel, sesi di luar periode angkatan, libur tetap libur setelah generate ulang, slot bentrok, salin template, absensi + bab + rekap + CSV + progres kurikulum, akses sesi asrama, akun siswa dan siswa di bawah umur, ubah status, dokumen privat + audit, impor CSV dengan baris bermasalah, pembaca XLSX, hak edit kurikulum, rehash password saat login.
- `vendor/bin/pint`, `npm run types:check`, `npm run check`, `npm run build`: bersih. `php artisan migrate:fresh --seed`: berhasil.
- Browser (`php artisan serve --port=8010`):
    - **admin** membuat Angkatan 143, lalu Kelas 143-A + template bawaan (30 sesi kelas untuk 8–21 Des), lalu mengimpor CSV berisi 20 siswa (1 di bawah 18 tahun). Hasilnya NIS 1430001–1430020 dan lembar password.
    - **guru1** membuka sesi 143-A: Hiragana sudah terpilih, 2 klik untuk siswa terlambat/sakit, lalu simpan (±4 klik untuk 20 siswa). Rekap kelas dan progres kurikulum ikut berubah.
    - **asrama** melihat sesi jisshujikan (58 penghuni) dengan tanda "belum fix".
    - **siswa 1410001** melihat jadwal kelas 141-A dan riwayat absensinya.

### Catatan terbuka

- Di data demo satu guru menjadi wali dua kelas yang berjalan di jam yang sama, karena semua kelas memakai template yang sama. Jumlah guru dan kelas paralel perlu dikonfirmasi LPK sebelum menambah deteksi bentrok guru ("Masih menunggu" no. 7 di 01).

### Langkah berikutnya

Fase 1B: bank soal (CRUD, furigana, gambar), editor format tes, ujian CBT dengan timer server, pemutar TTS untuk soal menyimak, dan mode kertas.

---

## 8 Desember 2026 — Fase 0 selesai

**Fase:** 0 (Fondasi) → selesai. **Berikutnya:** Fase 1A.

### Ringkasan

Dari riset sampai aplikasi yang bisa dicoba: dokumentasi keputusan dan spesifikasi, skema database lengkap, proyek Laravel, data demo realistis, serta halaman baca untuk dasbor, siswa, angkatan, dan kurikulum. Modul Fase 1–3 tampil di menu sebagai halaman rencana atau _Coming Soon_.

### Yang dikerjakan

1. **Riset**: laporan gambaran LMS untuk LPK IM Japan beserta 26 pertanyaan terbuka (`docs/riset/`).
2. **Keputusan**: jawaban LPK atas 26 pertanyaan diolah menjadi K-001 s.d. K-058 ([01-keputusan.md](01-keputusan.md)).
3. **Spesifikasi MVP** ([02](02-spesifikasi-mvp.md)), **skema database** ([03](03-skema-database.md)), **fase** ([04](04-fase-pengembangan.md)), **deploy cPanel** ([05](05-deploy-cpanel.md)).
4. **Proyek**: starter kit React resmi Laravel 13 (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui, Fortify, Wayfinder). Fitur auth: 2FA + konfirmasi password; registrasi publik, verifikasi email, dan passkey tidak dipasang.
5. **Database**: 37 tabel domain dalam 5 migrasi (`2026_12_08_100001`–`100005`), 11 enum di `app/Enums`, 38 model dengan relasi dan cast.
6. **Autentikasi**: login dengan username/NIS (tidak peka huruf besar/kecil), akun nonaktif ditolak, `last_login_at` dicatat, email opsional (K-057). Hapus akun sendiri dihapus (K-058).
7. **Akses**: middleware `role:...`, registry modul `config/lms.php` (status `siap` / `rencana` / `segera`), menu sidebar dibangun di server per peran (`App\Support\Navigation`).
8. **Seeder**:
    - `ReferenceDataSeeder`: pengaturan lembaga, 3 program, rule set "Standar IM Japan 2026", template jadwal, katalog disiplin.
    - `StaffSeeder`: 6 akun staf demo.
    - `CurriculumSeeder`: kana + 35 bab contoh, dengan isi bab 1–3.
    - `QuestionBankSeeder`: ±29 soal contoh dan 5 format tes.
    - `DemoCohortSeeder`: 9 angkatan dan 123 siswa, lengkap dengan absensi, kebugaran, ujian, wawancara, disiplin, SP, seleksi, dan perjalanan sampai alumni.
    - Tanggal angkatan dihitung relatif terhadap hari ini, jadi demo selalu terlihat "sedang berjalan".
9. **Halaman** (Inertia + React):
    - `dashboard` dengan 4 tampilan per peran.
    - `students/index` dengan pencarian dan filter, serta `students/show` berisi profil lengkap dan grafik kebugaran terhadap target.
    - `batches/index` (program, rule set, angkatan), `curriculum/index` (furigana via `<ruby>`), `modules/placeholder`, dan `error` (403/404 berbahasa Indonesia).
10. **Bahasa**: `lang/id/*` dan `lang/id.json` untuk pesan login, validasi, dan reset password.
11. **cPanel**: scheduler menjalankan `queue:work --stop-when-empty` tiap menit (`routes/console.php`), karena cPanel tidak punya Supervisor.
12. **Tes**: `tests/Feature/LmsAccessTest.php` (akses per peran, isi dasbor, audit log, pembatasan pembimbing asrama, semua halaman placeholder). Tes bawaan disesuaikan ke login username. Total **41 tes / 453 assertion, lulus**.

### Masalah & solusi

| Masalah                                                                                                        | Solusi                                                                                                                                                                                               |
| -------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `laravel new` gagal di langkah `check:fix`: tooling Vite+ butuh Node ≥ 22.18, mesin memakai Node 20.           | Pakai Node 24 lewat nvm (`.nvmrc` = 24). Proyek dibuat dengan `composer create-project` + `LARAVEL_INSTALLER_DEFER_HOOKS=1`, lalu `php artisan install:features`.                                    |
| Seeder demo error `Cannot assign CarbonImmutable to property of type Carbon`.                                  | Starter kit memakai `Date::use(CarbonImmutable::class)`. Tipe diganti ke `CarbonInterface`, dan semua loop tanggal diubah ke bentuk `$d = $d->addDay()` (tanggal immutable tidak berubah di tempat). |
| Ronde seleksi untuk angkatan lama tidak punya `registration_deadline`, sehingga seeder error `copy() on null`. | Kolom diisi untuk ronde lama, dan dibuat fallback ke tanggal tes.                                                                                                                                    |
| `LmsAccessTest` lulus sendirian tetapi gagal saat seluruh tes dijalankan.                                      | Database in-memory sudah dimigrasi oleh kelas tes lain, sehingga properti `$seed` tidak dijalankan. Seeding dipindah ke `setUp()`.                                                                   |
| Dasbor guru menampilkan semua sesi dan kelas angkatan lama sebagai "wali kelas".                               | Sesi difilter per `teacher_id`; wali kelas hanya untuk angkatan berjalan/direncanakan.                                                                                                               |
| Grafik kebugaran tidak selebar kolom, dan arah "lebih baik" pada lari terbalik dibanding push-up/sit-up.       | Garis memakai SVG yang direntang (stroke tidak ikut melebar), titik dibuat dengan HTML, dan sumbu lari dibalik: naik selalu berarti lebih baik.                                                      |
| Beberapa rujukan keputusan di UI salah nomor (mis. K-050 untuk data kesehatan).                                | Semua rujukan di kode dicocokkan ulang dengan 01-keputusan.md; rujukan di `config/lms.php` dicek otomatis.                                                                                           |

### Verifikasi

- `php artisan migrate:fresh --seed` berhasil (±3 detik untuk seeder demo).
- `php artisan test`: 41 lulus. `npx tsc --noEmit` dan `npm run check` bersih. `npm run build` berhasil.
- Dicoba di browser (`php artisan serve`):
    - `pimpinan`: dasbor, data siswa, profil siswa di Jepang, program & angkatan, kurikulum, placeholder Ujian.
    - `guru1`: jadwal hari ini hanya sesi miliknya.
    - Siswa `1410001`: dasbor siswa, menu terbatas, `/siswa` ditolak dengan halaman 403.
    - Password salah menampilkan "Username/NIS atau password salah.".
    - Tidak ada error di console.
- Belum diuji: tampilan HP sungguhan, mode terang secara menyeluruh, deploy ke cPanel.

### Langkah berikutnya

- Fase 1A: CRUD angkatan/kelas, editor template jadwal + generate sesi, form siswa + impor Excel, isi absensi per sesi.
- Menunggu dari LPK: daftar di bagian "Masih menunggu" pada [01-keputusan.md](01-keputusan.md), terutama tanggal presentasi untuk menentukan cakupan Fase 1.
