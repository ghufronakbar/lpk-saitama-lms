# 05 — Panduan Deploy ke cPanel

Panduan memasang LMS LPK Saitama di hosting cPanel (K-052). Ada dua jenis instalasi:

| Jenis        | Tujuan                                | `APP_ENV`    | Data                                         |
| ------------ | ------------------------------------- | ------------ | -------------------------------------------- |
| **Demo**     | Presentasi ke LPK (Fase 1, subdomain) | `staging`    | Data contoh lengkap (seeder demo ikut jalan) |
| **Produksi** | Dipakai sehari-hari (Fase 2)          | `production` | Data referensi saja, data asli diisi/diimpor |

Seeder `DemoCohortSeeder` **hanya** jalan bila `APP_ENV` bukan `production`, jadi data siswa palsu tidak mungkin masuk ke instalasi produksi.

---

## 1. Prasyarat server

| Kebutuhan    | Minimal                                                                                         | Cara cek di cPanel                |
| ------------ | ----------------------------------------------------------------------------------------------- | --------------------------------- |
| PHP          | **8.4.1** atau lebih baru (Laravel 13 dengan Symfony 8, K-051). PHP 8.3 ditolak `composer`.     | _MultiPHP Manager_                |
| Ekstensi PHP | bcmath, ctype, curl, dom, fileinfo, intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip, gd | _Select PHP Version → Extensions_ |
| Database     | MySQL 8 atau MariaDB 10.6+                                                                      | _MySQL Databases_                 |
| Akses SSH    | Sangat disarankan (untuk `composer` dan `artisan`)                                              | _Terminal_ atau _SSH Access_      |
| Batas unggah | `upload_max_filesize` dan `post_max_size` ≥ 12 MB (audio soal dan dokumen siswa maks. 10 MB)    | _MultiPHP INI Editor_             |
| Cron job     | 1 entri tiap menit                                                                              | _Cron Jobs_                       |
| SSL          | HTTPS aktif (AutoSSL/Let's Encrypt)                                                             | _SSL/TLS Status_                  |
| Node.js      | **Tidak perlu** di server. Front-end di-build di komputer lokal (K-056).                        | —                                 |

Jika hosting tidak menyediakan SSH, semua perintah `php artisan ...` di bawah bisa dijalankan sekali lewat cron sementara, tetapi prosesnya jauh lebih repot. Minta SSH ke penyedia hosting.

---

## 2. Struktur folder

Kode aplikasi **tidak** diletakkan di `public_html`. Hanya folder `public/` yang boleh terlihat dari internet, supaya `.env`, `storage/`, dan kode tidak bisa diunduh orang.

```
/home/USERCPANEL/
├── lms-lpk-saitama/          ← seluruh isi proyek (app, config, vendor, storage, .env, ...)
│   └── public/               ← document root subdomain
└── public_html/              ← situs utama LPK (tidak disentuh)
```

Buat subdomain (mis. `lms.lpksaitama.example`) di _Domains_, lalu set **Document Root** ke `/home/USERCPANEL/lms-lpk-saitama/public`.

Jika document root tidak bisa diarahkan ke luar `public_html`, buat symlink lewat SSH, lalu set document root subdomain ke `/home/USERCPANEL/public_html/lms`:

```bash
ln -s /home/USERCPANEL/lms-lpk-saitama/public /home/USERCPANEL/public_html/lms
```

Aplikasi harus dibuka di akar subdomain (`https://lms.lpksaitama.example`), **bukan** sebagai subfolder situs utama (`https://lpksaitama.example/lms`). Tautan di aplikasi dimulai dari akar domain, jadi di subfolder halaman akan 404.

---

## 3. Siapkan paket di komputer lokal

```bash
nvm use 24
```

```bash
npm ci
```

```bash
npm run build
```

Hasil build ada di `public/build/` dan **wajib ikut diunggah**. Tanpa folder ini halaman akan error _"Vite manifest not found"_.

Folder yang **tidak** perlu diunggah: `node_modules/`, `tests/`, `.git/`, `database/database.sqlite`, `storage/logs/*`, `.env` lokal, dan `public/hot` (ada selama `composer run dev` berjalan; bila ikut terunggah, halaman mencari aset ke komputer lokal).

Unggah sebagai satu arsip `.zip` lewat _File Manager_, lalu ekstrak ke `/home/USERCPANEL/lms-lpk-saitama/`.

---

## 4. Instalasi pertama di server (via SSH)

### 4.1 Dependensi PHP

Produksi:

```bash
cd ~/lms-lpk-saitama && composer install --no-dev --optimize-autoloader
```

Demo: **tanpa** `--no-dev`. Seeder data siswa contoh (`DemoCohortSeeder`) memakai Faker, yang hanya terpasang sebagai paket pengembangan; dengan `--no-dev`, `db:seed`, `lms:demo-reset`, dan reset otomatis pukul 02.00 akan gagal.

```bash
cd ~/lms-lpk-saitama && composer install --optimize-autoloader
```

Jika `composer` tidak tersedia di server, jalankan perintah yang sama di lokal **dengan versi PHP yang sama dengan server**, lalu unggah folder `vendor/`.

### 4.2 Database

Di _MySQL Databases_: buat database (mis. `USERCPANEL_lms`), buat user dengan password kuat, beri **ALL PRIVILEGES** ke database tersebut.

### 4.3 File `.env`

Salin dari contoh, lalu isi:

```bash
cp .env.example .env
```

```dotenv
APP_NAME="LMS LPK Saitama"
APP_ENV=production            # demo: staging
APP_DEBUG=false               # selalu false di server
APP_URL=https://lms.lpksaitama.example
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=USERCPANEL_lms
DB_USERNAME=USERCPANEL_lmsuser
DB_PASSWORD=********

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp              # akun email dari cPanel, untuk reset password
MAIL_HOST=mail.lpksaitama.example
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=noreply@lpksaitama.example
MAIL_PASSWORD=********
MAIL_FROM_ADDRESS=noreply@lpksaitama.example
MAIL_FROM_NAME="${APP_NAME}"
```

Lalu buat kunci aplikasi:

```bash
php artisan key:generate --force
```

### 4.4 Tabel dan data awal

```bash
php artisan migrate --force
```

```bash
php artisan db:seed --force
```

- Pada **demo** (`APP_ENV=staging`) perintah ini mengisi data referensi + akun demo + kurikulum/soal contoh + **data siswa contoh**.
- Pada **produksi** (`APP_ENV=production`) data siswa contoh dilewati. Akun staf demo tetap dibuat dengan password `password`, jadi **langsung ganti semua password** (lihat §7) atau hapus akun yang tidak dipakai.

### 4.4a Demo: mengisi ulang data sebelum presentasi

Tanggal data demo (sesi hari ini, absensi, rapor bulan lalu, log audit) dihitung dari hari seeder dijalankan. Demo yang dibiarkan beberapa hari akan menampilkan sesi "hari ini" yang belum diabsen dan tugas yang menumpuk. Isi ulang **pagi hari sebelum presentasi** (K-098):

```bash
cd ~/lms-lpk-saitama && php artisan lms:demo-reset --force
```

Perintah ini menghapus semua tabel lalu menjalankan seeder lagi, dan **menolak berjalan bila `APP_ENV=production`**. Semua pengguna perlu login lagi sesudahnya. Unggahan dokumen dari sesi demo sebelumnya tetap ada di `storage/app/private` dan boleh dihapus manual.

Supaya demo selalu segar, nyalakan reset otomatis setiap hari pukul 02.00 di `.env` demo (butuh cron §5):

```env
LMS_DEMO_AUTO_RESET=true
```

Lalu jalankan `php artisan optimize`. Jangan pernah mengisi variabel ini di produksi.

> Subdomain demo bisa dibuka siapa saja yang tahu alamatnya, dan akun demo memakai password `password`. Datanya fiktif, tetapi sebaiknya kunci subdomain dengan _Directory Privacy_ cPanel (password tambahan di browser) atau matikan setelah presentasi.

### 4.5 Folder penyimpanan

```bash
chmod -R 775 storage bootstrap/cache
```

```bash
php artisan storage:link
```

Berkas dokumen siswa (K-041) disimpan di disk `local` (`storage/app/private`), **bukan** di `public`, sehingga hanya bisa diunduh lewat aplikasi oleh peran yang berhak.

### 4.6 Optimasi

```bash
php artisan optimize
```

Perintah ini menyimpan cache konfigurasi, route, event, dan view. **Jalankan ulang setiap kali `.env` atau kode berubah.**

---

## 5. Cron job (wajib)

cPanel tidak punya Supervisor, jadi satu cron menjalankan scheduler Laravel setiap menit. Scheduler juga mengosongkan antrean database (`routes/console.php`), misalnya untuk notifikasi dan pembuatan PDF di fase berikutnya.

Di _Cron Jobs_ → _Add New Cron Job_ → _Once Per Minute_:

```bash
cd /home/USERCPANEL/lms-lpk-saitama && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan path PHP dengan versi di MultiPHP (mis. `/opt/cpanel/ea-php84/root/usr/bin/php`). Cek dengan `which php` di SSH.

---

## 6. Memperbarui aplikasi (deploy berikutnya)

1. Di lokal: `npm run build`, lalu buat arsip berisi file yang berubah (termasuk `public/build/`).
2. Di server:

```bash
cd ~/lms-lpk-saitama && php artisan down
```

3. Unggah dan ekstrak arsip (timpa file lama, **jangan** timpa `.env` dan `storage/`).
4. Jalankan (di demo, hilangkan `--no-dev`; lihat §4.1):

```bash
composer install --no-dev --optimize-autoloader
```

```bash
php artisan migrate --force
```

```bash
php artisan optimize
```

```bash
php artisan up
```

Catat setiap deploy di [06-log-pengembangan.md](06-log-pengembangan.md).

---

## 7. Daftar periksa keamanan

- [ ] `APP_DEBUG=false` dan `APP_ENV` benar (`staging` untuk demo, `production` untuk produksi).
- [ ] Document root mengarah ke `public/`; buka `https://.../.env` harus 404.
- [ ] HTTPS aktif dan `SESSION_SECURE_COOKIE=true`.
- [ ] Semua password akun demo (`password`) sudah diganti, terutama `pimpinan` dan `admin`. Ganti lewat menu **Pengaturan akun → Keamanan**, atau lewat SSH:

```bash
php artisan tinker --execute 'App\Models\User::where("username","admin")->first()->update(["password" => "PASSWORD-BARU"]);'
```

- [ ] `DemoCohortSeeder` tidak pernah dijalankan di produksi (dijaga otomatis oleh `APP_ENV=production`).
- [ ] `LMS_DEMO_AUTO_RESET` tidak diisi (atau `false`) di produksi.
- [ ] Dokumen siswa tersimpan di penyimpanan privat, tidak di `public/`.
- [ ] Backup harian aktif (§8).
- [ ] Penanggung jawab data (K-043) sudah ditetapkan.

---

## 8. Backup

Minimal: aktifkan _Backup_ / _JetBackup_ bawaan cPanel untuk **database** dan folder **`storage/app`**. Jika tidak tersedia, tambahkan cron harian:

```bash
mysqldump -u USERCPANEL_lmsuser -p'PASSWORD' USERCPANEL_lms | gzip > ~/backup/lms-$(date +\%F).sql.gz
```

Simpan salinan di luar server (mis. Google Drive LPK) setidaknya seminggu sekali. Backup otomatis yang lebih rapi masuk Fase 2.

---

## 9. Kebutuhan fase berikutnya

| Fitur                      | Fase | Persiapan di server                                                                                                                                                                                                      |
| -------------------------- | ---- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| PDF rapor/SP/soal          | 2    | Sampai Fase 1D dicetak dari browser (K-077, K-087), tanpa paket tambahan. Bila nanti perlu PDF dari server: paket `barryvdh/laravel-dompdf` + font **Noto Sans JP** (OFL) di `storage/fonts`, batas memori PHP ≥ 256 MB. |
| Notifikasi WhatsApp (WAHA) | 2    | WAHA tidak bisa jalan di cPanel; butuh VPS/server terpisah. LMS hanya memanggil API-nya lewat antrean.                                                                                                                   |

---

## 10. Masalah umum

| Gejala                                                            | Penyebab & solusi                                                                                                                                                                                                                                                      |
| ----------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Halaman putih / error 500                                         | Lihat `storage/logs/laravel.log`. Sering karena izin folder (`chmod -R 775 storage bootstrap/cache`) atau `.env`.                                                                                                                                                      |
| _Vite manifest not found_                                         | Folder `public/build/` belum diunggah. Jalankan `npm run build` di lokal lalu unggah.                                                                                                                                                                                  |
| Error 419 / sesi habis saat login                                 | `APP_URL` tidak sama dengan alamat yang dibuka, atau HTTPS belum aktif padahal `SESSION_SECURE_COOKIE=true`.                                                                                                                                                           |
| Perubahan `.env` tidak berpengaruh                                | Cache konfigurasi lama. Jalankan `php artisan optimize:clear` lalu `php artisan optimize`.                                                                                                                                                                             |
| Versi PHP salah (`composer` menolak)                              | Atur PHP 8.4 (minimal 8.4.1) di _MultiPHP Manager_ untuk subdomain, dan pakai path PHP yang sama di cron.                                                                                                                                                              |
| Antrean tidak jalan (notifikasi tidak keluar)                     | Cron `schedule:run` belum dibuat atau path PHP salah. Uji manual: `php artisan schedule:run`.                                                                                                                                                                          |
| Demo menampilkan sesi "hari ini" belum diabsen dan tugas menumpuk | Data demo sudah lewat beberapa hari. Jalankan `php artisan lms:demo-reset --force` (§4.4a) atau nyalakan `LMS_DEMO_AUTO_RESET=true`.                                                                                                                                   |
| Tautan rapor wali menampilkan 403                                 | Tautan sudah lewat 90 hari, `APP_KEY` diganti (semua tautan lama batal), atau alamat yang dibuka berbeda dari `APP_URL` saat tautan dibuat (http vs https). Buka rapor di LMS dan kirim ulang tautannya (K-088). **Jangan mengganti `APP_KEY`** setelah rapor dikirim. |
