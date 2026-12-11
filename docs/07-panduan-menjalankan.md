# 07 — Panduan Menjalankan dan Memakai Aplikasi

Panduan ini untuk siapa pun yang ingin **menyalakan LMS di komputer sendiri** lalu mencobanya dengan data contoh, misalnya untuk latihan presentasi. Untuk memasang di server cPanel, lihat [05-deploy-cpanel.md](05-deploy-cpanel.md).

> Semua data siswa di aplikasi ini adalah **data contoh**. Password `password` hanya untuk lokal dan demo.

---

## 1. Yang perlu dipasang dulu (sekali saja)

| Program                   | Versi                   | Cara cek                |
| ------------------------- | ----------------------- | ----------------------- |
| PHP                       | 8.3 atau lebih baru     | `php -v`                |
| Composer                  | 2.x                     | `composer -V`           |
| Node.js (lewat nvm)       | **24** (minimal 22.18)  | `node -v`               |
| Ekstensi PHP `pdo_sqlite` | bawaan PHP di Mac/Linux | `php -m \| grep sqlite` |

Node 20 membuat alat build gagal. Bila memakai nvm, aktifkan Node 24 setiap membuka terminal baru:

```bash
source ~/.nvm/nvm.sh && nvm use 24
```

Database lokal memakai **SQLite** (satu berkas, tanpa server database). Di server cPanel memakai MySQL/MariaDB.

---

## 2. Instalasi pertama

Jalankan dari folder proyek, satu per satu.

1. Pasang paket PHP:

    ```bash
    composer install
    ```

2. Buat berkas pengaturan dan kunci aplikasi:

    ```bash
    cp .env.example .env && php artisan key:generate
    ```

3. Buat database dan isi data contoh (angkatan, siswa, nilai, rapor, dan lain-lain):

    ```bash
    touch database/database.sqlite && php artisan migrate:fresh --seed
    ```

4. Pasang paket tampilan (JavaScript):

    ```bash
    npm install
    ```

5. Bangun tampilan sekali (perlu juga sebelum menjalankan tes):

    ```bash
    npm run build
    ```

---

## 3. Menyalakan aplikasi

### Cara biasa (untuk mengembangkan)

```bash
composer run dev
```

Perintah ini menyalakan server Laravel, Vite (tampilan langsung berubah saat kode diubah), dan proses pendukung lain sekaligus. Buka alamat yang muncul, biasanya **http://localhost:8000**. Hentikan dengan `Ctrl+C`.

### Cara ringan (untuk demo di laptop)

Bila tampilan sudah dibangun (`npm run build`), cukup:

```bash
php artisan serve --port=8000
```

Setelah kode tampilan berubah, jalankan `npm run build` lagi lalu muat ulang halaman.

### Membuka dari HP di jaringan Wi-Fi yang sama

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Buka `http://<IP-laptop>:8000` di HP (cek IP laptop di pengaturan Wi-Fi). Cara ini praktis untuk mencoba absensi guru dan ujian siswa di layar HP.

---

## 4. Masuk dengan akun demo

Login memakai **username** (staf) atau **NIS** (siswa), bukan email. Password semua akun demo: `password`.

| Peran             | Username            | Coba ini                                                             |
| ----------------- | ------------------- | -------------------------------------------------------------------- |
| Pimpinan          | `pimpinan`          | Dasbor "Perlu tindakan", menyetujui SP, memfinalkan rapor, log audit |
| Admin akademik    | `admin`             | Angkatan, kelas, jadwal, data siswa, dokumen, pengguna, rule set     |
| Guru              | `guru1`, `guru2`    | Jadwal hari ini, absensi, tandai bab, ujian, catatan rapor           |
| Guru FMD          | `guru3`             | Tes fisik massal, simulasi matematika, wawancara tiruan              |
| Pembimbing asrama | `asrama`            | Penghuni asrama, catat pelanggaran, jisshujikan                      |
| Siswa             | NIS, mis. `1410001` | Dasbor siswa, mengerjakan ujian, melihat poin, kesiapan, dan rapor   |

Daftar NIS lengkap ada di menu **Data Siswa** (login sebagai admin). Siswa di bawah 18 tahun baru bisa login setelah persetujuan wali dicatat.

---

## 5. Alur demo yang disarankan (±15 menit)

Urutan ini sama dengan skenario presentasi di [02-spesifikasi-mvp.md](02-spesifikasi-mvp.md#3-skenario-demo-presentasi). Setiap langkahnya sudah diuji otomatis. Naskah lengkap untuk presentasi (profil browser, akun, tombol yang diklik, poin bicara, rencana cadangan) ada di [10-naskah-presentasi.md](10-naskah-presentasi.md).

1. **Pimpinan** → Dasbor: angkatan berjalan, corong seleksi angkatan 137, daftar "Perlu tindakan".
2. **Admin** → Program & Angkatan → buat angkatan baru → kelas → jadwal dari template → sesi minggu ini muncul.
3. **Guru** (di HP) → sesi hari ini → Absen → tandai bab yang diajarkan.
4. **Guru** → Ujian & Tryout → buka tryout bab 1–12 → **siswa** login di HP dan mengerjakan → nilai muncul otomatis.
5. **Guru FMD** → Kebugaran → input hasil lari satu kelas → grafik siswa terhadap target 12 menit.
6. **Pembimbing asrama** → catat pelanggaran sampai poin siswa turun ke 20 → usulan SP1 → **pimpinan** menyetujui.
7. **Pimpinan** → Rapor Bulanan → finalkan → salin tautan wali / "Kirim via WhatsApp".
8. **Pimpinan** → Kesiapan Seleksi → rekomendasikan siswa hijau → Pelacak Seleksi → catat tahap sampai berangkat dan alumni.
9. Tutup dengan menu **Segera Hadir** sebagai peta jalan.

Tambahan bila ditanya soal tata kelola: **Pengaturan → Pengguna** (buat/nonaktifkan akun), **Lembaga & Rule Set** (ubah ambang seleksi), **Log Audit** (siapa membuka data siapa).

---

## 6. Mengulang data demo

Data demo bisa dibuat ulang kapan saja. Tanggal angkatan menyesuaikan hari ini, jadi data selalu terlihat "baru".

Di lokal:

```bash
php artisan migrate:fresh --seed
```

Di server demo (menolak berjalan bila `APP_ENV=production`):

```bash
php artisan lms:demo-reset --force
```

Semua perubahan selama mencoba (akun baru, nilai, rapor) akan hilang, dan semua pengguna perlu login lagi. Server demo bisa diisi ulang otomatis tiap pukul 02.00 dengan `LMS_DEMO_AUTO_RESET=true` di `.env`.

---

## 7. Pemeriksaan sebelum menyerahkan perubahan

Jalankan kelimanya; semuanya harus bersih.

```bash
php artisan test
```

```bash
vendor/bin/pint
```

```bash
npm run types:check
```

```bash
npm run check
```

```bash
npm run build
```

Tes otomatis memakai seluruh data demo, jadi butuh ±1,5 menit.

---

## 8. Masalah yang sering muncul

| Gejala                                                       | Penyebab dan solusi                                                                                                                                    |
| ------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `Unable to locate file in Vite manifest`                     | Tampilan belum dibangun setelah ada halaman baru. Jalankan `npm run build` (atau `composer run dev`).                                                  |
| `npm run build` gagal dengan galat sintaks aneh              | Node terlalu lama. Jalankan `nvm use 24`.                                                                                                              |
| Login gagal padahal password benar                           | Pakai username/NIS, bukan email. Akun mungkin dinonaktifkan (cek **Pengaturan → Pengguna**) atau siswa di bawah 18 tahun belum punya persetujuan wali. |
| Halaman 403 "tidak punya akses"                              | Peran itu memang tidak boleh membuka halaman tersebut. Lihat matriks akses di [02-spesifikasi-mvp.md](02-spesifikasi-mvp.md).                          |
| Data terlihat kosong atau tanggal aneh                       | Data demo dibuat beberapa hari lalu. Jalankan `php artisan migrate:fresh --seed`.                                                                      |
| Setelah menambah route, tampilan galat `... is not exported` | Bangkitkan ulang fungsi route: `php artisan wayfinder:generate --with-form`.                                                                           |
| Tes kehabisan memori                                         | `phpunit.xml` sudah memakai 512 MB. Bila tes dijalankan dengan cara lain, tambahkan `-d memory_limit=512M`.                                            |
