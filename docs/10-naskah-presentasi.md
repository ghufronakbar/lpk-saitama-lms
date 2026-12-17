# 10 — Naskah Presentasi Demo

Panduan presentasi MVP LMS ke LPK Saitama sebelum deploy. Isinya: persiapan, berapa profil browser, akun yang dipakai, lalu urutan adegan beserta apa yang diklik dan apa yang dikatakan. Semua data adalah **contoh** (nama siswa buatan, bertanda "Data di halaman ini adalah contoh").

Durasi: **±25 menit demo + tanya jawab**. Bila waktu sempit, jalankan adegan bertanda ★ saja (±20 menit).

> **Catatan tanggal.** Angka, nama, dan nomor halaman di naskah ini dicek pada data hasil reset **11 Desember 2026**. Tanggal data demo menyesuaikan hari reset: angkatan baru mulai Selasa pertama bulan depan, dan rapor yang dibahas adalah rapor **bulan lalu**. Bila presentasi di hari lain, beberapa angka bisa sedikit bergeser. Latihan H-1 memastikannya; bila berbeda, pilih siswa lain dengan kondisi serupa (caranya ditulis di tiap adegan).

Cara menyalakan aplikasi dijelaskan di [07-panduan-menjalankan.md](07-panduan-menjalankan.md). Penjelasan fungsi tiap menu untuk pembaca non-teknis ada di [09-fungsi-aplikasi.md](09-fungsi-aplikasi.md).

---

## Ringkasan satu halaman

| Hal                 | Isi                                                                                                     |
| ------------------- | ------------------------------------------------------------------------------------------------------- |
| Alamat di laptop    | `http://localhost:8000`                                                                                 |
| Alamat di HP        | `http://<IP-laptop>:8000` (HP dan laptop di Wi-Fi yang sama)                                            |
| Password semua akun | `password`                                                                                              |
| Login               | **Username** untuk staf, **NIS** untuk siswa (bukan email)                                              |
| Profil browser      | **6 profil** + 1 jendela penyamaran (incognito) untuk tautan wali; siswa sebaiknya di HP                |
| Reset data          | `php artisan migrate:fresh --seed` (semua login ikut terhapus, jadi login ulang)                        |
| Alur cerita         | Pimpinan melihat → admin menyiapkan → guru mengajar → siswa ujian → disiplin → rapor → seleksi → alumni |

### Peta alur presentasi

Warna kotak = profil browser yang dipakai. ★ = adegan inti bila waktu sempit. Diagram lain (use case dan alur tiap proses) ada di [11-diagram-alur.md](11-diagram-alur.md).

```mermaid
flowchart TD
    O(["Pembukaan ★"]) --> B1

    subgraph B1["Babak 1 · Melihat dan menyiapkan"]
        direction LR
        s1["1 · Dasbor pimpinan ★<br/>pimpinan"]:::pimpinan --> s2["2 · Angkatan dan jadwal<br/>admin"]:::admin
    end

    subgraph B2["Babak 2 · Mengajar dan menilai"]
        direction LR
        s3["3 · Absensi ★<br/>guru2"]:::guru --> s4["4 · Tryout di HP ★<br/>guru2 lalu siswa 1400001"]:::siswa --> s5["5 · Tes fisik<br/>guru3"]:::fmd
    end

    subgraph B3["Babak 3 · Membina dan melapor"]
        direction LR
        s6["6 · Poin sampai SP ★<br/>guru2 lalu pimpinan"]:::guru --> s7["7 · Rapor ke wali ★<br/>pimpinan lalu incognito"]:::pimpinan
    end

    subgraph B4["Babak 4 · Seleksi dan tata kelola"]
        direction LR
        s8["8 · Kesiapan, seleksi, alumni ★<br/>pimpinan"]:::pimpinan --> s9["9 · Pengaturan dan log audit<br/>admin lalu pimpinan"]:::admin
    end

    B1 --> B2 --> B3 --> B4 --> C(["Penutup: Segera Hadir ★"])

    classDef pimpinan fill:#fee2e2,stroke:#b91c1c,color:#111827
    classDef admin fill:#dbeafe,stroke:#1d4ed8,color:#111827
    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef fmd fill:#ffedd5,stroke:#c2410c,color:#111827
    classDef siswa fill:#fef9c3,stroke:#a16207,color:#111827
```

---

## 1. Akun dan profil browser

### Kenapa perlu beberapa profil

Satu profil browser hanya bisa login **satu akun** sekaligus, karena login disimpan di cookie. Supaya tidak bolak-balik logout di depan peserta, siapkan satu profil per peran. Bisa memakai:

- **Profil Chrome/Edge** (ikon profil di pojok kanan atas → Tambah), beri nama dan warna berbeda agar mudah dikenali. Cara ini paling rapi.
- **Browser berbeda** (Chrome, Edge, Firefox, Safari). Masing-masing terhitung satu profil.
- **Jendela penyamaran/incognito**: semua jendela incognito berbagi satu login. Jadi incognito hanya cukup untuk **satu** akun tambahan. Di naskah ini incognito dipakai untuk membuka tautan rapor sebagai wali (tanpa login).

### Profil yang disarankan (6 + incognito)

| #   | Nama profil (saran warna)  | Username / NIS | Password   | Siapa                                        | Dipakai di adegan |
| --- | -------------------------- | -------------- | ---------- | -------------------------------------------- | ----------------- |
| 1   | Pimpinan (merah)           | `pimpinan`     | `password` | Pimpinan LPK                                 | 1, 6, 7, 8, 9     |
| 2   | Admin (biru)               | `admin`        | `password` | Admin akademik                               | 2, 9              |
| 3   | Guru (hijau)               | `guru2`        | `password` | Sensei Dimas, wali kelas 139-A, 140-A, 141-A | 3, 4, 6           |
| 4   | Guru FMD (oranye)          | `guru3`        | `password` | Sensei Bayu, guru Fisik-Mental-Disiplin      | 5                 |
| 5   | Asrama (ungu)              | `asrama`       | `password` | Pembimbing asrama                            | 6 (opsional)      |
| 6   | Siswa (kuning) atau **HP** | `1400001`      | `password` | Latif Saefullah, Angkatan 140, kelas 140-A   | 4                 |
| —   | Jendela incognito          | tanpa login    | —          | Wali siswa membuka tautan rapor              | 7                 |

**Versi minimal (4 profil):** Pimpinan, Admin, Guru, Siswa. Guru FMD dan Asrama diganti dengan logout lalu login ulang di profil Guru (menu akun di kiri bawah → Keluar).

### Akun cadangan dan tokoh cerita

Semua siswa bisa login dengan NIS dan password `password`, kecuali yang akunnya nonaktif.

| Username / NIS                  | Nama                           | Gunanya di presentasi                                                                       |
| ------------------------------- | ------------------------------ | ------------------------------------------------------------------------------------------- |
| `guru1`                         | Sensei Rina                    | Guru cadangan; wali kelas 138-A, 140-B, 142-A                                               |
| `1400003`                       | Gamanto Pertiwi (140-A)        | Poin disiplin 22: satu catatan "Terlambat" (−2) membuatnya 20, lalu SP1 otomatis diusulkan  |
| `1380010`                       | Maras Hardiansyah              | Sudah punya SP1 yang menunggu persetujuan pimpinan                                          |
| `1390016`                       | Dadi Sitompul (139-A)          | Rapor bulan lalu sudah final, belum dikirim ke wali                                         |
| lihat adegan 8                  | Siswa 138-A berindikator hijau | Belum diputuskan. Nilai dan indikator berubah tiap reset, jadi pilih dari dasbor (adegan 8) |
| `1370001`                       | Dagel Pradana                  | Lolos seleksi, sedang pelatihan pemerintah (Tahap I); contoh mencatat tonggak perjalanan    |
| `1410001`                       | Leo Megantara (17 th)          | Contoh siswa di bawah 18 tahun: bisa login karena persetujuan wali sudah dicatat            |
| `1400017`, `1400015`, `1400019` | Siswa 140-A lain               | Belum mengerjakan tryout; pakai bila Latif sudah dipakai saat latihan                       |

Nama, NIS, poin disiplin, SP, dan status rapor siswa di tabel ini sama setiap kali di-reset; tanggalnya menyesuaikan hari reset. **Nilai ujian, hasil tes fisik, dan indikator kesiapan bisa berbeda** menurut hari reset, karena jumlah sesi dan hari libur ikut menentukan hasil acakan. Karena itu siswa untuk adegan 8 dipilih dari dasbor, bukan dari nama.

---

## 2. Persiapan

Langkah di bawah untuk presentasi dari **laptop** (sebelum deploy). Bila nanti presentasi dari server demo di subdomain: alamatnya diganti subdomain, reset memakai `php artisan lms:demo-reset --force` (lihat [05-deploy-cpanel.md](05-deploy-cpanel.md)), dan langkah menyalakan server serta mencari IP tidak perlu.

### H-1

1. Latihan seluruh naskah sekali. Banyak adegan **mengubah data** (absen tersimpan, tryout dikerjakan, SP disetujui), jadi setelah latihan **wajib reset** (langkah di bawah).
2. Siapkan HP siswa: isi baterai, sambungkan ke Wi-Fi yang sama dengan laptop.
3. Cek hari presentasi di tabel "Sesi per hari" di bawah. Adegan 3 bergantung pada hari.

### 30 menit sebelum presentasi (urutan ini penting)

1. **Reset data dulu**, sebelum login profil apa pun. Reset menghapus semua login.

    ```bash
    php artisan migrate:fresh --seed
    ```

2. **Nyalakan server** supaya bisa dibuka dari HP. Jangan memakai `composer run dev` bila memakai HP, karena tampilan dari mode pengembangan hanya terbaca di laptop. Hentikan dulu bila sedang berjalan.

    ```bash
    npm run build
    ```

    ```bash
    php artisan serve --host=0.0.0.0 --port=8000
    ```

3. **Cari IP laptop** (Mac: Pengaturan Sistem → Wi-Fi → Detail; atau `ipconfig getifaddr en0`). Buka `http://<IP-laptop>:8000` di HP. Bila macOS bertanya soal izin koneksi masuk untuk PHP, pilih Izinkan.
4. **Login semua profil** (tabel di atas) dan centang **Ingat saya**. Tanpa centang ini, login berakhir setelah 120 menit tidak dipakai.
5. Di HP, login siswa `1400001`.
6. Di setiap profil, buka halaman awal adegannya (lihat tabel "Halaman awal tiap profil").
7. Perbesar tampilan browser 110–125% bila memakai proyektor. Matikan notifikasi laptop (mode Fokus/Jangan Ganggu).

### Halaman awal tiap profil

| Profil   | Buka halaman ini                                 |
| -------- | ------------------------------------------------ |
| Pimpinan | Dasbor                                           |
| Admin    | Program & Angkatan                               |
| Guru     | Absensi                                          |
| Guru FMD | Kebugaran (FMD) → pilih Kelas 140-A              |
| Asrama   | Dasbor                                           |
| Siswa/HP | Dasbor (terlihat kartu "Ujian untuk dikerjakan") |

### Sesi per hari (menentukan adegan 3)

Jadwal contoh dibuat dari template. Data ini dicek pada data demo bawaan.

| Hari presentasi            | Sesi yang ada hari itu                                                      | Yang dibuka di adegan 3                                                                                                                   |
| -------------------------- | --------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| Selasa, Rabu, Kamis, Sabtu | Bahasa 08:00 dan 10:15, kaiwa 12:15, jisshujikan asrama 19:30               | Guru → Absensi → **Kelas 140-A · 08:00** → Absen                                                                                          |
| Jumat                      | FMD: simulasi matematika 08:00, latihan fisik 09:15, wawancara tiruan 13:00 | Guru → Absensi → **Kelas 140-A · 08:00** (FMD) → Absen. Dasbor Guru FMD juga menampilkan tombol "Input tes"                               |
| Minggu, Senin              | Tidak ada sesi                                                              | Guru → Absensi → panah **‹** (Hari sebelumnya) sampai Sabtu (atau Kamis) → Kelas 140-A → **Ubah** (sesi lampau sudah berisi absen contoh) |

Absensi hari sebelumnya tetap bisa diisi dan diubah, jadi rencana cadangan Minggu/Senin tetap mulus. Katakan saja "misalnya ini sesi hari Sabtu".

---

## 3. Alur presentasi

Format tiap adegan: **Profil** dan durasi, **Klik** (langkah di layar), **Katakan** (poin bicara, bebas diubah ke kalimat sendiri).

### Pembukaan (1 menit) ★

**Katakan:**

- "Selama ini data siswa tersebar di Excel, kertas absen, dan grup WhatsApp. LMS ini menyatukannya: dari siswa daftar, belajar, ujian, disiplin, rapor, seleksi, sampai berangkat dan jadi alumni."
- "Setiap orang login dengan perannya sendiri dan hanya melihat yang perlu ia lihat. Saya akan memerankan pimpinan, admin, guru, pembimbing asrama, dan siswa."
- "Semua nama dan nilai di layar adalah data contoh."

---

### Adegan 1 — Pimpinan: satu layar untuk pagi hari (2 menit) ★

**Profil:** Pimpinan → Dasbor ("Ringkasan LPK").

**Klik dan tunjukkan:**

1. Empat kartu atas: Siswa dalam pelatihan, Kehadiran 7 hari terakhir, Siap seleksi (indikator hijau), Di Jepang / alumni.
2. **Perlu tindakan**: SP menunggu persetujuan, rapor bulan lalu yang masih draf (138-A) dan yang final tapi belum dikirim (139-A), siswa hijau yang belum diputuskan, siswa direkomendasikan yang belum didaftarkan seleksi, dokumen yang belum dicek.
3. **Hasil seleksi** Angkatan 137: 22 siswa → 18 direkomendasikan → 16 ikut seleksi resmi → 10 lolos.

**Katakan:**

- "Pimpinan tidak perlu menanyai satu per satu. Yang menunggu keputusan langsung muncul di sini, diurutkan dari yang paling butuh tindakan."
- "Corong ini menjawab pertanyaan yang sering ditanya calon siswa dan Disnaker: dari 22 siswa, berapa yang benar-benar lolos."
- "Tiap baris bisa diklik dan langsung membuka pekerjaannya. Nanti kita kembali ke sini."

---

### Adegan 2 — Admin: menyiapkan angkatan baru (3 menit)

**Profil:** Admin → Program & Angkatan.

**Klik:**

1. Tunjukkan kartu program **Persiapan Magang IM Japan**: ambang seleksi (matematika 35/50, lari 2,4 km ≤ 12:00, push-up/sit-up, tinggi/berat, usia, disiplin, kehadiran 85%). Ini dibaca dari rule set.
2. Klik **Angkatan 142** (status Direncanakan, kelas 142-A, belum ada siswa). Perhatikan tanggal mulainya di bawah judul, mis. "5 Jan 2027 – 3 Mei 2027".
3. Klik **Buat sesi** → isi **Dari tanggal** = tanggal mulai angkatan (mis. 5 Jan 2027), **Sampai tanggal** = 11 hari kemudian (mis. 16 Jan 2027) → **Buat sesi**.
    - Penting: tanggal bawaan dialog adalah hari ini, sedangkan sesi hanya dibuat di dalam periode angkatan. Bila tidak diubah, hasilnya 0 sesi.
4. Buka menu **Kelas & Jadwal** → pilih **Kelas 142-A** → klik panah **›** (Minggu berikutnya) di samping tanggal sampai minggu tanggal mulai angkatan: sesi sudah terisi.
5. (Singkat) Menu **Data Siswa**: tombol **Siswa baru** dan **Impor Excel/CSV**.

**Katakan:**

- "Admin cukup membuat angkatan dan kelas. Jadwal tidak diketik satu per satu, tapi dibuat dari template. Hari libur tinggal dibatalkan per tanggal."
- "Ambang seleksi tidak tertanam di program. Kalau IM Japan mengubah syarat, admin mengubahnya di Pengaturan tanpa programmer. Saya tunjukkan di akhir."
- "Data siswa bisa diimpor dari Excel yang sudah ada. Siswa di bawah 18 tahun baru bisa login setelah persetujuan wali dicatat."

---

### Adegan 3 — Guru: absensi per sesi (2 menit) ★

**Profil:** Guru (`guru2`). Bila ingin menunjukkan tampilan HP, login `guru2` di HP kedua atau di profil Guru lalu kecilkan jendela.

**Klik:**

1. Menu **Absensi** → pastikan tanggal sesuai tabel "Sesi per hari".
2. Pada **Kelas 140-A · 08:00** klik **Absen (13 siswa)**.
3. **Bab yang diajarkan** → pilih bab (mis. "Bab 16 — Urutan kegiatan").
4. Klik **Semua hadir**, lalu ubah satu siswa ke **T** (terlambat) dan satu ke **I** (izin).
5. **Simpan absensi**.

**Katakan:**

- "Guru mengabsen per sesi, cukup satu ketukan per siswa. Bisa dari HP di depan kelas."
- "Bab yang diajarkan ikut dicatat, jadi progres kurikulum tiap kelas terlihat tanpa laporan terpisah."
- "Dari absen ini sistem menghitung jam belajar dan persentase kehadiran. Angka itu dipakai di rapor dan di indikator kesiapan seleksi (minimal 85%)."

---

### Adegan 4 — Guru dan siswa: tryout di HP (4 menit) ★

**Profil:** Guru (`guru2`), lalu **HP siswa** (`1400001`).

**Klik (guru):**

1. Menu **Ujian & Tryout** → **Tryout bahasa IM Japan #1 — Kelas 140-A**.
2. Tunjukkan: Sudah dinilai 7/13, rata-rata, jumlah lulus, kolom **Pindah tab**, dan baris **Latif Saefullah — Belum mengerjakan**.
3. Sebutkan tombol **Cetak** dan **Nilai kertas** (untuk ujian di kertas bila HP tidak memadai).

**Klik (HP siswa):**

1. Dasbor → kartu **Ujian untuk dikerjakan** → **Mulai**.
2. Baca singkat aturannya → **Mulai sekarang**.
3. Jawab 3–5 soal. Tunjukkan tulisan **Tersimpan**, sisa waktu, dan tombol **Daftar soal**.
4. Tekan tombol **Selesai** (di HP berupa ikon kirim di kanan atas, atau tombol "Selesai" di soal terakhir) → **Ya, kumpulkan**.
5. Nilai dan nilai per bagian langsung muncul.

**Klik (guru lagi):** muat ulang halaman tryout. Latif sekarang punya nilai dan jumlah meninggalkan halaman.

**Katakan:**

- "Siswa mengerjakan di HP sendiri. Jawaban tersimpan setiap kali memilih. Kalau sinyal putus, jawaban dikirim ulang begitu tersambung."
- "Waktu tetap berjalan walau HP dimatikan. Pindah ke aplikasi lain tercatat dan terlihat guru."
- "Nilai keluar otomatis dan langsung masuk ke kesiapan seleksi. Pembahasan baru dibuka setelah ujian ditutup, supaya soal tidak bocor ke teman yang belum mengerjakan."
- "Semua soal di demo ini buatan sendiri, bukan dari buku berhak cipta."

---

### Adegan 5 — Guru FMD: tes fisik massal (2 menit)

**Profil:** Guru FMD (`guru3`) → Kebugaran (FMD) → Kelas 140-A.

**Klik:**

1. Tunjukkan kartu atas: **Memenuhi lari** (jumlahnya berubah tiap reset, mis. 2/13), target ≤ 12:00, push-up, sit-up, simulasi matematika.
2. **Input hasil tes**. Tombol **Lari, Push-up, Sit-up, Tinggi, Berat** di atas tabel memilih kolom yang ditampilkan. Di samping tiap isian terlihat hasil tes sebelumnya.
3. Isi kolom lari **Latif Saefullah**: `1145` (artinya 11 menit 45 detik). Isi dua-tiga siswa lain bila mau.
4. **Simpan hasil** → kembali ke Kebugaran → klik **Latif Saefullah** → grafik perkembangan terhadap target.

**Katakan:**

- "Hari Jumat seluruh angkatan tes fisik. Guru FMD mengisi satu tabel per kelas, tidak perlu satu formulir per siswa."
- "Target 12 menit diambil dari rule set, bukan diketik di aplikasi. Kalau syarat berubah, semua tampilan ikut berubah."

---

### Adegan 6 — Disiplin: poin sampai SP (3 menit) ★

**Profil:** Guru (`guru2`), lalu Pimpinan.

**Klik (guru):**

1. Menu **Poin Disiplin & SP** → **Catat poin**.
2. **Jenis catatan**: "Terlambat masuk kelas (−2)".
3. Cari **Gamanto** → centang **Gamanto Pertiwi** (poin 22, terlihat di samping nama) → **Simpan catatan**.
    - Bila poinnya bukan 22: pilih siswa 140-A lain yang poinnya 21–22. Angka poin terlihat di daftar siswa pada dialog ini.
4. Muncul pemberitahuan bahwa SP1 diusulkan, karena poin turun ke 20 (ambang SP1).

**Klik (pimpinan):**

1. Muat ulang Dasbor: **SP menunggu persetujuan** bertambah → klik.
2. Di tab **Surat peringatan**: SP1 Gamanto Pertiwi (baru) dan Maras Hardiansyah (sudah ada) → **Setujui** salah satu.
3. **Cetak SP** → surat dengan kop lembaga siap dicetak atau disimpan sebagai PDF.

**Opsional (Asrama):** Dasbor asrama menampilkan penghuni asrama dan catatan disiplin terbaru. Pembimbing asrama hanya mencatat poin untuk penghuni asrama.

**Katakan:**

- "Setiap siswa mulai dengan 30 poin. Pelanggaran mengurangi, prestasi menambah, sesuai katalog yang bisa diatur."
- "Saat poin menyentuh ambang, sistem hanya **mengusulkan** SP. Keputusan tetap di tangan pimpinan, dan semuanya tercatat."

---

### Adegan 7 — Rapor bulanan ke wali tanpa akun (3 menit) ★

**Profil:** Pimpinan, lalu **jendela incognito**.

**Klik:**

1. Dasbor → **Rapor … final, belum dikirim · 139-A** (atau menu **Rapor Bulanan** → Kelas 139-A, bulan lalu).
2. Buka rapor **Dadi Sitompul**. Tunjukkan isinya: kehadiran, bahasa Jepang, matematika dasar, kebugaran, wawancara tiruan, sikap dan disiplin, catatan wali kelas, target bulan depan.
3. Tunjukkan **Kirim via WhatsApp**: membuka WhatsApp dengan pesan dan tautan sudah terisi. **Jangan dikirim** saat demo.
4. Klik **Salin tautan** → buka **jendela incognito** → tempel → rapor terbuka **tanpa login**.
5. (Opsional) Kembali ke Rapor Bulanan → Kelas **138-A** → **Finalkan 11 rapor lengkap**. Tunjukkan juga **Isi catatan** pada siswa yang belum ada catatannya.

**Katakan:**

- "Wali tidak perlu akun atau aplikasi. Mereka menerima tautan aman lewat WhatsApp dan membukanya di HP."
- "Tautan itu khusus untuk satu rapor dan tidak bisa ditebak. Rapor bisa dicetak atau disimpan sebagai PDF."
- "Alurnya: guru menulis catatan, pimpinan memfinalkan, baru dikirim ke wali."

---

### Adegan 8 — Kesiapan → seleksi → alumni (4 menit) ★

**Profil:** Pimpinan.

**Klik:**

1. Di dasbor pimpinan, klik item **Indikator hijau, belum diputuskan · 138-A** (atau menu **Kesiapan Seleksi** → Kelas **138-A** → saring indikator hijau) → klik satu siswa hijau yang belum diputuskan. Pada data reset 14 Des 2026 siswa itu **Prakosa Wacana** (`1380019`); cek namanya saat latihan H-1.
2. Tunjukkan indikator: matematika, fisik, tryout bahasa, wawancara tiruan, kehadiran, disiplin, dokumen.
3. **Keputusan rekomendasi** → pilih **Direkomendasikan** → isi **Alasan** → **Simpan keputusan**.
4. Menu **Pelacak Seleksi** → tunjukkan corong per angkatan → buka jadwal **Kab. Magelang (contoh)** (status Tes berjalan).
5. **Daftarkan peserta** → centang siswa yang baru direkomendasikan → **Daftarkan**.
6. **Input hasil tahap** → isi tahap fisik untuk beberapa peserta → simpan. Tunjukkan peserta yang gugur tidak muncul di tahap berikutnya.
7. Menu **Perjalanan & Alumni** → **Dagel Pradana** → **Catat tonggak** (tonggak berikutnya: Pelatihan Tahap II).

**Katakan:**

- "Indikator dihitung otomatis dari ambang rule set. Tapi keputusan merekomendasikan tetap dari guru atau pimpinan, dengan alasan tertulis."
- "Setelah direkomendasikan, siswa didaftarkan ke jadwal rekrutmen dan hasil tiap tahap dicatat: administrasi, matematika dasar, pemeriksaan dan ketahanan fisik, wawancara, MCU, sampai paspor."
- "Siswa tidak hilang setelah berangkat. LPK bisa terus mencatat perjalanannya di Jepang sampai jadi alumni. Ini data yang berharga untuk promosi dan laporan."

---

### Adegan 9 — Tata kelola dan keamanan data (2 menit)

**Profil:** Admin, lalu Pimpinan.

**Klik:**

1. **Pengaturan → Pengguna** (Admin): tab **Staf** dan **Siswa**. Tunjukkan **Akun staf baru**: password sementara hanya tampil sekali. Tunjukkan **Nonaktifkan** (dengan alasan). Akun tidak pernah dihapus.
2. **Pengaturan → Lembaga & Rule Set**: profil lembaga untuk kop rapor/SP. Di rule set IM Japan klik **Ubah** dan tunjukkan ambang lari (menit:detik). **Jangan disimpan.** Jelaskan **Salin** (membuat versi baru) dan **Aktifkan**.
3. **Pengaturan → Log Audit** (Pimpinan): tunjukkan bahwa tindakan tadi tercatat: siapa, kapan, apa. Contohnya "Wali membuka rapor dari tautan" (dari adegan 7), "Menyetujui SP", "Mencatat poin disiplin", dan "Membuka profil siswa".

**Katakan:**

- "Ambang seleksi disimpan sebagai versi. Versi lama tetap tersimpan, jadi kita tahu syarat mana yang berlaku saat seorang siswa dinilai."
- "Data sensitif seperti kesehatan hanya disimpan statusnya, bukan hasil lab. Setiap orang yang membuka data sensitif tercatat. Log ini hanya bisa dilihat pimpinan dan penanggung jawab data."

---

### Penutup — Segera Hadir (1 menit) ★

**Profil:** Pimpinan → kelompok menu **Segera Hadir** di sidebar.

**Katakan:**

- "Yang sudah Bapak/Ibu lihat adalah MVP yang bisa dipakai. Menu Segera Hadir adalah rencana berikutnya: integrasi CRM, status pembayaran, notifikasi WhatsApp otomatis, simulator JFT-Basic dan JLPT, aplikasi offline, portal alumni, serta latihan pengucapan dengan AI."
- "Langkah berikutnya: memasang versi demo di subdomain LPK supaya tim bisa mencoba sendiri, mengumpulkan masukan, lalu menentukan prioritas fase berikutnya."

### Slide pendamping

Deck 27 slide di Canva (judul **"LMS LPK Saitama — Presentasi MVP"**) dipakai di antara adegan. Slide menjelaskan _kenapa_, browser menunjukkan _bagaimana_. Pindah ke browser setiap kali slide babak selesai dibahas.

Setiap slide babak diikuti **slide langkah**: screenshot LMS (mode terang, data demo) dengan 3–4 langkah bernomor dari adegan itu. Bila demo langsung lancar, lewati slide langkah atau tampilkan sekilas sebagai ringkasan sebelum pindah babak. Bila server, Wi-Fi, atau HP bermasalah, jelaskan adegan lewat slide langkah (lihat §5).

| Slide | Isi                                                                          | Kapan                                                          |
| ----- | ---------------------------------------------------------------------------- | -------------------------------------------------------------- |
| 1–4   | Judul, kondisi sekarang, alur, peran                                         | Pembukaan (ganti poin bicara pembukaan)                        |
| 5     | Alur demo 4 babak                                                            | Sebelum adegan 1                                               |
| 6     | Babak 1                                                                      | Lalu adegan 1–2 di browser                                     |
| 7–8   | Langkah: dasbor pimpinan, jadwal dari template                               | Ringkasan atau cadangan adegan 1–2                             |
| 9     | Babak 2                                                                      | Lalu adegan 3–5                                                |
| 10–13 | Langkah: absensi, tryout di HP siswa, guru memantau tryout, tes fisik        | Ringkasan atau cadangan adegan 3–5                             |
| 14    | Babak 3                                                                      | Lalu adegan 6–7                                                |
| 15–16 | Langkah: poin disiplin sampai SP, rapor ke wali tanpa akun                   | Ringkasan atau cadangan adegan 6–7                             |
| 17    | Babak 4                                                                      | Lalu adegan 8–9                                                |
| 18–21 | Langkah: kesiapan seleksi, pelacak seleksi, perjalanan dan alumni, log audit | Ringkasan atau cadangan adegan 8–9                             |
| 22–26 | Prinsip, batasan, kebutuhan dari LPK, rencana, langkah berikutnya            | Penutup (menggantikan tur menu Segera Hadir bila waktu sempit) |
| 27    | Terima kasih, tanya jawab                                                    | Akhir                                                          |

Slide "Batasan" (23) dan "Yang kami perlukan dari LPK" (24) diambil dari [12-batasan-mvp.md](12-batasan-mvp.md). Pakai slide 24 untuk mengumpulkan keputusan: catat jawaban LPK langsung di [01-keputusan.md](01-keputusan.md) bagian "Masih menunggu dari LPK Saitama".

Screenshot aslinya (tanpa bingkai) ada di [presentasi/screenshot/](presentasi/screenshot/), diambil 14 Des 2026. Bila tampilan halaman berubah, ambil ulang dan ganti gambarnya di Canva supaya slide tidak berbeda dengan demo.

---

## 4. Pertanyaan yang mungkin muncul

| Pertanyaan                                  | Jawaban singkat                                                                                                                                        |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Bisa dipakai di HP?                         | Bisa. Semua halaman menyesuaikan layar HP; absen guru dan ujian siswa memang dirancang untuk HP.                                                       |
| Kalau sinyal putus saat ujian?              | Jawaban tersimpan setiap memilih dan dikirim ulang saat tersambung. Waktu tetap berjalan. Untuk kelas tanpa HP ada versi cetak dan input nilai kertas. |
| Wali perlu akun?                            | Tidak. Wali menerima tautan rapor lewat WhatsApp.                                                                                                      |
| Syarat seleksi berubah, harus ubah program? | Tidak. Ambang diubah di **Lembaga & Rule Set** dan disimpan sebagai versi baru.                                                                        |
| Siapa yang bisa melihat data kesehatan?     | Hanya peran yang berwenang. Yang disimpan hanya status, bukan hasil lab, dan setiap akses tercatat di Log Audit.                                       |
| Program selain IM Japan?                    | Struktur program sudah disiapkan. Caregiver (Kaigo) ada sebagai draf dengan rule set sendiri.                                                          |
| Data contoh ini dari mana?                  | Dibuat otomatis untuk presentasi, bukan data siswa asli. Soal dan materi juga buatan sendiri.                                                          |

Pertanyaan lain dan istilah ada di [09-fungsi-aplikasi.md](09-fungsi-aplikasi.md).

---

## 5. Bila ada kendala saat presentasi

| Kendala                                      | Yang dilakukan                                                                                                                      |
| -------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Tiba-tiba diminta login lagi                 | Login ulang dengan akun profil itu (password `password`). Lain kali centang **Ingat saya**.                                         |
| Semua profil ter-logout                      | Kemungkinan data di-reset setelah login. Login ulang semua profil.                                                                  |
| HP tidak bisa membuka alamat                 | Pastikan satu Wi-Fi, server dijalankan dengan `--host=0.0.0.0`, dan IP benar. Bila tetap gagal, pakai profil Siswa di laptop.       |
| Di HP halaman putih atau tampilan berantakan | `composer run dev` masih jalan. Hentikan, jalankan `npm run build`, lalu `php artisan serve --host=0.0.0.0 --port=8000`.            |
| Latif sudah mengerjakan tryout saat latihan  | Masih ada sisa percobaan (maks. 3), atau pakai siswa 140-A lain: `1400017`, `1400015`, `1400019`. Paling bersih: reset data.        |
| Gamanto sudah kena SP saat latihan           | Reset data, atau tunjukkan SP Maras Hardiansyah yang sudah menunggu.                                                                |
| Adegan 3 tidak ada sesi                      | Absensi → panah **‹** (Hari sebelumnya) sampai hari yang ada sesi; tombolnya bertuliskan **Ubah** karena sudah berisi absen contoh. |
| Buat sesi Angkatan 142 menghasilkan 0 sesi   | Tanggal di luar periode angkatan. Isi mulai dari tanggal mulai angkatan (tertulis di halaman angkatan).                             |
| `Unable to locate file in Vite manifest`     | Jalankan `npm run build`, lalu muat ulang.                                                                                          |
| Server atau Wi-Fi mati dan tidak cepat pulih | Lanjutkan dengan slide langkah di deck (slide 7–8, 10–13, 15–16, 18–21): tiap adegan punya screenshot dan langkahnya.               |

---

## 6. Setelah presentasi

1. Catat masukan peserta (fitur yang diminta, istilah yang perlu diganti, alur yang membingungkan).
2. Reset data bila aplikasi akan dicoba lagi:

    ```bash
    php artisan migrate:fresh --seed
    ```

3. Langkah berikutnya: deploy demo ke cPanel ([05-deploy-cpanel.md](05-deploy-cpanel.md)), lalu pilih prioritas Fase 2 bersama LPK ([04-fase-pengembangan.md](04-fase-pengembangan.md)).
