# LMS LPK Saitama

Learning Management System untuk LPK Saitama: persiapan seleksi magang **IM Japan**, mulai dari kelas bahasa Jepang, FMD (fisik, matematika, wawancara), disiplin, rapor, kesiapan seleksi, sampai pelacakan alumni.

> Status: **Fase 0 dan 1A–1E selesai, MVP siap demo** (akademik inti; mesin ujian CBT/kertas; FMD: tes fisik massal + grafik tren, wawancara tiruan; poin disiplin + SP; rapor bulanan + tautan wali via WhatsApp; indikator kesiapan + rekomendasi; seleksi 8 tahap + corong per angkatan; perjalanan sampai alumni; dasbor "Perlu tindakan" per peran; log audit pimpinan; pengaturan pengguna, lembaga, dan rule set). Tinggal deploy demo ke subdomain cPanel ([docs/05](docs/05-deploy-cpanel.md)), lalu Fase 2. Semua data siswa di repo ini adalah **data contoh**.

Dokumentasi lengkap ada di [`docs/`](docs/README.md). Mulai dari:

- [Panduan menjalankan](docs/07-panduan-menjalankan.md): instalasi, akun demo, alur demo.
- [Teknologi](docs/08-teknologi.md): arsitektur, susunan kode, aturan kode.
- [Fungsi aplikasi](docs/09-fungsi-aplikasi.md): penjelasan untuk pembaca non-teknis.
- [Naskah presentasi](docs/10-naskah-presentasi.md): profil browser, akun, dan alur demo langkah demi langkah.
- [Diagram alur](docs/11-diagram-alur.md): use case per peran dan flowchart tiap proses (versi siap buka di browser: `docs/diagram/diagram-alur.html`).
- [Batasan MVP](docs/12-batasan-mvp.md): apa yang belum ada di MVP dan syarat sebelum uji coba dengan data asli.

## Teknologi

Laravel 13 (PHP ≥ 8.4.1) · Inertia 3 · React 19 · TypeScript · Tailwind 4 · shadcn/ui · Fortify · Wayfinder. Target hosting: cPanel (lihat [docs/05-deploy-cpanel.md](docs/05-deploy-cpanel.md)).

## Menjalankan di lokal

Kebutuhan: PHP 8.4.1+, Composer, Node.js 24 (lewat nvm; minimal 22.18).

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

```bash
touch database/database.sqlite && php artisan migrate:fresh --seed
```

```bash
nvm use && npm install
```

```bash
composer run dev
```

Buka alamat yang ditampilkan (biasanya http://localhost:8000). `composer run dev` menjalankan semua proses pengembangan (server Laravel, Vite, dll.) sekaligus.

Untuk mengulang data demo dari awal (tanggal angkatan menyesuaikan hari ini):

```bash
php artisan migrate:fresh --seed
```

Di server demo pakai `php artisan lms:demo-reset --force`, yang menolak berjalan bila `APP_ENV=production` (K-098).

## Akun demo

Password semua akun: `password` (hanya lokal/demo).

| Peran             | Username                        |
| ----------------- | ------------------------------- |
| Pimpinan          | `pimpinan`                      |
| Admin akademik    | `admin`                         |
| Guru              | `guru1`, `guru2`, `guru3` (FMD) |
| Pembimbing asrama | `asrama`                        |
| Siswa             | NIS, mis. `1410001`             |

## Pemeriksaan sebelum commit/deploy

```bash
php artisan test
```

```bash
vendor/bin/pint
```

```bash
npm run types:check && npm run check && npm run build
```

## Struktur penting

| Lokasi                           | Isi                                                                 |
| -------------------------------- | ------------------------------------------------------------------- |
| `config/lms.php`                 | Registry modul: menu, peran yang boleh akses, status, fase          |
| `app/Support/Navigation.php`     | Menyusun menu sidebar per peran dari registry                       |
| `app/Support/ProgramContext.php` | Program aktif (IM Japan) dan ambang seleksi dari rule set           |
| `app/Enums/`                     | Status siswa, jenis sesi, tahap seleksi, dll. (label Indonesia)     |
| `database/seeders/`              | Data referensi, akun demo, kurikulum/soal contoh, data siswa contoh |
| `resources/js/pages/`            | Halaman Inertia (dashboard, students, batches, curriculum, ...)     |
| `resources/js/components/lms/`   | Komponen khusus LMS (badge status, grafik, kartu)                   |
| `docs/`                          | Keputusan, spesifikasi, skema, fase, deploy, log, panduan           |
