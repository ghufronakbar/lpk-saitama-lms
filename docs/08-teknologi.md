# 08 — Teknologi dan Arsitektur

Ringkasan teknis untuk pengembang yang melanjutkan proyek ini: teknologi yang dipakai, alasannya, susunan kode, dan aturan yang harus dijaga. Keputusan lengkap beserta nomornya ada di [01-keputusan.md](01-keputusan.md).

---

## 1. Gambaran besar

LMS ini satu aplikasi **Laravel** yang menyajikan halaman **React** lewat **Inertia**. Tidak ada API terpisah dan tidak ada aplikasi mobile terpisah: tampilan web dibuat responsif dan nyaman di HP.

```mermaid
flowchart LR
    B[Browser / HP] -- HTTPS --> L[Laravel 13<br/>route, controller, validasi]
    L -- props JSON --> I[Inertia 3]
    I --> R[Halaman React 19 + TypeScript]
    L --> DB[(SQLite lokal<br/>MySQL/MariaDB di cPanel)]
    L --> F[Disk privat<br/>storage/app/private]
    C[Cron cPanel tiap menit] --> S[Scheduler Laravel<br/>antrean + tugas terjadwal]
    S --> DB
```

Alasan utamanya: target hosting **cPanel** (K-052). Di cPanel tidak ada Node.js di server, Redis, websocket, maupun proses yang terus berjalan. Jadi:

- Tampilan dibangun di komputer pengembang, lalu hasil build diunggah (K-056). Tidak ada SSR.
- Antrean, cache, dan sesi disimpan di **database**.
- Satu cron tiap menit menjalankan scheduler, yang sekaligus mengosongkan antrean (`routes/console.php`).

---

## 2. Teknologi yang dipakai

### Server (PHP)

| Teknologi         | Versi   | Dipakai untuk                                                                   |
| ----------------- | ------- | ------------------------------------------------------------------------------- |
| PHP               | ≥ 8.4.1 | Bahasa server                                                                   |
| Laravel           | 13      | Kerangka utama: route, ORM Eloquent, validasi, antrean, scheduler               |
| Laravel Fortify   | 1.x     | Login dengan **username** (bukan email), lupa password, 2FA opsional untuk staf |
| Inertia (Laravel) | 3       | Mengirim data dari controller ke halaman React tanpa API terpisah               |
| Laravel Wayfinder | 0.1     | Membuat fungsi TypeScript untuk setiap route, jadi URL di front-end bertipe     |
| PHPUnit           | 12      | Tes otomatis                                                                    |
| Pint              | 1.x     | Merapikan gaya kode PHP                                                         |
| Larastan          | 3.x     | Analisis statis PHP                                                             |

### Tampilan (JavaScript)

| Teknologi         | Versi        | Dipakai untuk                                                |
| ----------------- | ------------ | ------------------------------------------------------------ |
| React             | 19           | Komponen halaman                                             |
| TypeScript        | 5            | Tipe untuk props halaman dan route                           |
| Tailwind CSS      | 4            | Gaya tampilan                                                |
| shadcn/ui + Radix | —            | Komponen dasar yang aksesibel (dialog, select, menu)         |
| lucide-react      | —            | Ikon                                                         |
| sonner            | 2            | Notifikasi singkat (toast) dari server                       |
| Vite+ (`vp`)      | 1.8 (Vite 8) | Build, server pengembangan, format, dan lint dalam satu alat |

Node.js **24** dipakai hanya di komputer pengembang (lewat nvm). Tidak ada pustaka grafik: grafik tren dan corong dibuat sendiri dengan SVG/HTML di `resources/js/components/lms/`.

### Data

| Lingkungan | Database                | Catatan                                                                    |
| ---------- | ----------------------- | -------------------------------------------------------------------------- |
| Lokal, tes | SQLite                  | Tes memakai SQLite di memori                                               |
| cPanel     | MySQL 8 / MariaDB 10.6+ | Migrasi ditulis agar jalan di keduanya; hindari fitur khusus satu database |

---

## 3. Susunan folder

| Lokasi                             | Isi                                                                                                                             |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| `config/lms.php`                   | **Registry modul**: menu, grup, peran yang boleh akses, status (`siap`/`rencana`/`segera`), fase                                |
| `routes/web.php`                   | Semua route halaman, dibatasi middleware `role:...` atau `can:...`                                                              |
| `routes/console.php`               | Jadwal: pengosong antrean tiap menit, isi ulang demo opsional pukul 02.00                                                       |
| `app/Http/Controllers/`            | Satu controller per area (siswa, absensi, ujian, rapor, seleksi, pengguna, rule set, ...)                                       |
| `app/Models/`                      | Model Eloquent (atribut `#[Unguarded]`, kecuali `User` yang memakai `#[Fillable]`; diisi hanya dari data yang sudah divalidasi) |
| `app/Enums/`                       | Status dan jenis dengan label Indonesia (`LifecycleStatus`, `SelectionStage`, `UserRole`, ...)                                  |
| `app/Support/`                     | Logika bisnis yang dipakai bersama (lihat bagian 4)                                                                             |
| `database/migrations/`             | Skema; dijelaskan di [03-skema-database.md](03-skema-database.md)                                                               |
| `database/seeders/`                | Data referensi, akun staf, kurikulum dan bank soal contoh, angkatan contoh, log audit contoh                                    |
| `resources/js/pages/`              | Halaman Inertia, satu folder per area                                                                                           |
| `resources/js/components/lms/`     | Komponen khusus LMS: formulir, badge status, grafik, kartu tugas, audio menyimak                                                |
| `resources/js/routes/`, `actions/` | Hasil Wayfinder (jangan diubah manual; buat ulang dengan `php artisan wayfinder:generate --with-form`)                          |
| `tests/Feature/`                   | Tes per fase; memakai seluruh data demo                                                                                         |
| `docs/`                            | Dokumentasi ini                                                                                                                 |

---

## 4. Logika bisnis penting (`app/Support/`)

| Bagian                                                         | Tugas                                                                                                                                           |
| -------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| `ProgramContext`                                               | Program aktif (IM Japan) dan **ambang seleksi** dari rule set aktif: `ProgramContext::rule('fitness.run_max_seconds', 720)`.                    |
| `Rules/RuleCatalog`                                            | Daftar semua ambang rule set beserta label, satuan, dan batas; dipakai formulir dan validasi halaman Rule Set.                                  |
| `Navigation`                                                   | Menyusun menu samping per peran dari `config/lms.php` (bisa memakai `gate`).                                                                    |
| `Schedule/SessionGenerator`                                    | Membuat sesi kelas dari template jadwal per minggu.                                                                                             |
| `Attendance/Roster`                                            | Daftar siswa yang harus diabsen pada satu sesi.                                                                                                 |
| `Exams/` (`ExamBuilder`, `ExamScorer`, ...)                    | Satu mesin ujian: menyusun soal dari cetak biru, menilai otomatis, lembar kertas, generator soal matematika.                                    |
| `Fmd/` (`FitnessStandard`, `InterviewRubric`)                  | Menilai tes fisik terhadap ambang rule set dan rubrik wawancara tiruan.                                                                         |
| `Discipline/DisciplineLedger`                                  | Menghitung sisa poin dan memicu usulan SP1/SP2/SP3.                                                                                             |
| `Reports/MonthlyReport`                                        | Menyusun rapor bulanan dari data yang sudah ada.                                                                                                |
| `Readiness/ReadinessIndicator`                                 | 8 butir kesiapan (hijau/kuning/merah) dari rule set.                                                                                            |
| `Selection/` (`SelectionTracker`, `SelectionFunnel`)           | Peserta seleksi per tahap dan corong per angkatan.                                                                                              |
| `Students/` (`StudentRegistrar`, `StudentImport`, `Lifecycle`) | Akun siswa dan password awal, aturan aktif/nonaktif (persetujuan wali, nonaktif manual), impor dari spreadsheet, perpindahan status perjalanan. |
| `Audit/AuditCatalog`                                           | Daftar semua aksi log audit beserta label dan jenisnya.                                                                                         |

---

## 5. Keamanan dan privasi

- **Tanpa registrasi publik.** Akun dibuat admin (K-054). Login dengan username/NIS, dibatasi percobaan per menit. 2FA opsional untuk staf.
- **Peran** disimpan di satu kolom `users.role`. Route dibatasi middleware `role:pimpinan,admin,...`; log audit memakai gate `view-audit-log` (pimpinan + penanggung jawab data).
- **Wali tidak punya akun.** Rapor dikirim lewat tautan bertanda tangan (`signed URL`) yang kedaluwarsa (K-088).
- **Data sensitif** (identitas, dokumen, kesehatan, keputusan) dicatat di `audit_logs` lewat `AuditLog::record(...)`. Yang disimpan hanya **status** kesehatan, bukan hasil lab (K-040).
- **Berkas** (dokumen siswa, audio soal) disimpan di disk privat `storage/app/private` dan hanya diunduh lewat controller yang memeriksa hak akses.
- **Siswa di bawah 18 tahun** baru bisa login setelah persetujuan wali dicatat (K-042). Akun yang dinonaktifkan manual tetap nonaktif (K-099).
- **Data demo** hanya diisi bila `APP_ENV` bukan `production`; perintah `lms:demo-reset` menolak berjalan di produksi.
- **Hak cipta:** konten contoh orisinal dan bertanda `is_sample`. Tidak ada isi atau audio Minna no Nihongo atau buku lain (K-013).

---

## 6. Aturan kode yang wajib dijaga

1. **Bahasa:** UI, dokumen, pesan galat, dan label enum dalam Bahasa Indonesia. Kode, nama tabel/kolom, class, dan komentar dalam bahasa Inggris. Nilai enum di database memakai istilah domain Indonesia (`aktif`, `di_jepang`).
2. **Tanggal immutable:** `CarbonImmutable` dipakai di seluruh aplikasi. Selalu tampung hasil: `$d = $d->addDay()`.
3. **Ambang tidak di-hardcode:** semua batas (matematika, fisik, usia, disiplin, kehadiran) dibaca dari rule set lewat `ProgramContext::rule()`.
4. **Modul baru** cukup ditambah di `config/lms.php`. Modul berstatus `rencana`/`segera` otomatis mendapat halaman rencana; ubah ke `siap` dan isi `route` saat halamannya jadi.
5. **Route di front-end** selalu lewat Wayfinder (`@/routes/...`). Setelah menambah route: `php artisan wayfinder:generate --with-form`.
6. **Teks Jepang** diberi `lang="ja"`; furigana memakai `<ruby>`.
7. **Grid responsif** selalu dimulai dengan `grid-cols-1` agar kolom tidak melebar di HP.
8. **Keputusan baru** dicatat di 01 (K-xxx) sebelum atau bersamaan dengan kodenya; tabel berubah → perbarui 03; pekerjaan selesai → centang 04 dan tulis entri di 06.

---

## 7. Tes dan pemeriksaan kualitas

| Perintah              | Memeriksa                                                               |
| --------------------- | ----------------------------------------------------------------------- |
| `php artisan test`    | 130 tes fitur dan unit (data demo lengkap di SQLite memori, ±1,5 menit) |
| `vendor/bin/pint`     | Gaya kode PHP                                                           |
| `npm run types:check` | Tipe TypeScript                                                         |
| `npm run check`       | Format dan lint front-end (perbaiki otomatis: `npm run check:fix`)      |
| `npm run build`       | Build produksi tampilan (juga dibutuhkan tes yang merender halaman)     |

Tes penting: `LmsAccessTest` (setiap peran hanya membuka yang boleh dibuka; bila struktur seeder berubah, tes ini yang pertama gagal), lalu satu berkas per fase: `AcademicCoreTest`, `ExamEngineTest`, `FmdDisciplineTest`, `ReportSelectionTest`, `DashboardAuditTest`, `SettingsPagesTest`. Skenario demo dipetakan ke tes di [04-fase-pengembangan.md](04-fase-pengembangan.md).

---

## 8. Hosting dan operasi

| Hal            | Lokal                                | cPanel                                                         |
| -------------- | ------------------------------------ | -------------------------------------------------------------- |
| Server web     | `php artisan serve`                  | Apache cPanel, `public/` sebagai document root                 |
| Database       | SQLite                               | MySQL/MariaDB                                                  |
| Antrean        | `database`                           | `database`, dikosongkan scheduler tiap menit                   |
| Cache, sesi    | `database`                           | `database`                                                     |
| Email          | `log` (ditulis ke log)               | SMTP hosting                                                   |
| Build tampilan | `npm run build` / `composer run dev` | Dibangun di lokal, folder `public/build` diunggah              |
| Data demo      | `php artisan migrate:fresh --seed`   | `php artisan lms:demo-reset --force` (opsional otomatis 02.00) |

Langkah lengkap pemasangan, cron, pembaruan, dan backup: [05-deploy-cpanel.md](05-deploy-cpanel.md).

---

## 9. Rencana teknis berikutnya

Modul "Segera Hadir" di menu adalah peta jalan: integrasi CRM, status pembayaran, notifikasi WhatsApp otomatis (WAHA), simulator JFT-Basic/JLPT lengkap, aplikasi offline (PWA), portal alumni, dan latihan pengucapan dengan AI. Rinciannya ada di Fase 2 dan 3 pada [04-fase-pengembangan.md](04-fase-pengembangan.md).
