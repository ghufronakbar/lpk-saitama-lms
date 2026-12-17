# 02 — Spesifikasi MVP

MVP ini dibuat untuk **dipresentasikan** ke LPK Saitama dengan data contoh yang realistis. Prinsipnya: setiap modul menjawab salah satu gerbang seleksi IM Japan atau salah satu janji LPK kepada siswa dan orang tua (rapor bulanan, try-out, wawancara tiruan, rekomendasi seleksi).

Rujukan: [01-keputusan.md](01-keputusan.md) untuk alasan, [03-skema-database.md](03-skema-database.md) untuk data, [04-fase-pengembangan.md](04-fase-pengembangan.md) untuk urutan pengerjaan.

## 1. Peran dan hak akses

| Peran             | Kode                | Kebutuhan utama                                                                                            | Batas akses                                           |
| ----------------- | ------------------- | ---------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- |
| Pimpinan          | `pimpinan`          | Dasbor seluruh angkatan, keputusan rekomendasi, persetujuan SP, laporan                                    | Semua data + log audit                                |
| Admin akademik    | `admin`             | Mengelola program, angkatan, kelas, jadwal, siswa, rule set, pengguna, pelacak seleksi                     | Semua data siswa; data kesehatan hanya status         |
| Guru              | `guru`              | Absensi, progres bab, ujian, nilai, tes fisik, wawancara, poin disiplin, catatan rapor, usulan rekomendasi | Kelas yang diampu (Fase 1: semua kelas aktif program) |
| Pembimbing asrama | `pembimbing_asrama` | Absensi jisshujikan, pelanggaran asrama                                                                    | Hanya penghuni asrama                                 |
| Siswa             | `siswa`             | Jadwal, materi, ujian, riwayat nilai, poin, rapor sendiri                                                  | Data dirinya sendiri                                  |
| Wali (tanpa akun) | —                   | Rapor bulanan dan pemberitahuan penting                                                                    | Tautan rapor bertanda tangan + pesan WhatsApp         |

### Matriks akses per modul

✅ = penuh, 👁 = lihat saja, ✏️ = input terbatas, — = tidak ada.

| Modul                    | Pimpinan                 | Admin                                                | Guru                | Pembimbing asrama | Siswa                                   |
| ------------------------ | ------------------------ | ---------------------------------------------------- | ------------------- | ----------------- | --------------------------------------- |
| Dasbor                   | ✅                       | ✅                                                   | ✅ (kelasnya)       | ✅ (asrama)       | ✅ (dirinya)                            |
| Program & angkatan       | ✅                       | ✅                                                   | 👁                   | —                 | —                                       |
| Kelas & jadwal           | ✅                       | ✅                                                   | 👁                   | 👁                 | 👁 (jadwalnya)                           |
| Data siswa               | ✅                       | ✅                                                   | 👁                   | 👁 (penghuni)      | —                                       |
| Dokumen & MCU            | ✅                       | ✅                                                   | —                   | —                 | —                                       |
| Kurikulum & materi       | ✅                       | ✅                                                   | ✏️ (progres bab)    | 👁                 | 👁                                       |
| Absensi                  | ✅                       | ✅                                                   | ✏️                  | ✏️ (jisshujikan)  | 👁 (dirinya)                             |
| Bank soal                | ✅                       | ✅                                                   | ✅                  | —                 | —                                       |
| Ujian & tryout           | ✅                       | ✅                                                   | ✅                  | —                 | ✏️ (mengerjakan)                        |
| Kebugaran (FMD)          | ✅                       | ✅                                                   | ✏️                  | —                 | 👁 (dirinya)                             |
| Wawancara tiruan         | ✅                       | ✅                                                   | ✏️                  | —                 | 👁 (dirinya)                             |
| Disiplin & SP            | ✅ (setujui SP)          | ✅                                                   | ✏️                  | ✏️ (penghuni)     | 👁 (dirinya)                             |
| Rapor                    | ✅ (finalkan, buka lagi) | ✏️ (catatan, kirim)                                  | ✏️ (catatan, kirim) | —                 | 👁 (dirinya, yang final)                 |
| Kesiapan seleksi         | ✅ (putuskan)            | 👁                                                    | ✏️ (usul/putuskan)  | —                 | 👁 (dirinya)                             |
| Pelacak seleksi & alumni | ✅                       | ✅                                                   | 👁                   | —                 | — (status terlihat di halaman kesiapan) |
| Pengaturan               | ✅                       | ✅ (kecuali akun pimpinan dan penanggung jawab data) | —                   | —                 | —                                       |
| Log audit                | ✅ (baca)                | 👁 (bila ditunjuk penanggung jawab data)              | —                   | —                 | —                                       |

## 2. Modul MVP

Setiap modul ditulis dengan fitur dan **kriteria selesai** (acceptance criteria) yang bisa dicek saat demo.

### 2.1 Fondasi (Fase 0)

- Login dengan **username** (NIS untuk siswa) + password, 2FA opsional untuk staf.
- Navigasi samping dikelompokkan per area dan disaring sesuai peran.
- Halaman modul yang belum dibangun menampilkan rencana fiturnya; modul fase lanjut berlabel **Segera Hadir**.
- **Selesai bila:** setiap akun demo bisa login dan hanya melihat menu sesuai perannya.

### 2.2 Program, angkatan, kelas, jadwal (Fase 1A)

- Program (IM Japan aktif; Caregiver dan Tokutei Ginou draf).
- Angkatan bernomor (mis. 140) dengan tanggal buka pendaftaran, mulai, dan rencana selesai.
- Kelas per angkatan dengan `shift` (pagi/siang/penuh) dan guru wali.
- Template jadwal berisi slot per hari; slot bisa ditandai "belum fix".
- Generate sesi kelas dari template untuk rentang tanggal.
- **Selesai bila:** admin bisa membuat angkatan baru, menambah kelas, memilih template jadwal, lalu sesi dua minggu ke depan muncul.

### 2.3 Data siswa (Fase 1A)

- Profil siswa, wali, persetujuan (berversi), status perjalanan (lifecycle) dengan riwayat.
- Enrollment ke angkatan; siswa yang mengulang punya beberapa enrollment dengan riwayat utuh.
- Impor siswa dari Excel/CSV (karena CRM belum terhubung).
- Checklist dokumen dan status pra-MCU/MCU.
- Deteksi otomatis siswa di bawah 18 tahun → wajib persetujuan wali.
- **Selesai bila:** admin bisa mengimpor 20 siswa ke angkatan baru dan melihat profil lengkap satu siswa termasuk riwayat angkatannya.

### 2.4 Kurikulum dan absensi (Fase 1A)

- Bab 0 (kana) + bab 1–35 dengan kosakata, pola kalimat, kaiwa, target kemampuan, penanda "kritis seleksi".
- Progres bab per kelas.
- Absensi per sesi oleh guru (hadir, terlambat, izin, sakit, alpa), cepat di HP.
- Jam belajar per siswa dihitung otomatis dari absensi.
- **Selesai bila:** guru membuka sesi hari ini, mengabsen 20 siswa dalam < 1 menit, dan menandai bab yang diajarkan.

### 2.5 Mesin ujian (Fase 1B)

- Bank soal dengan kategori (kana, kosakata, tata bahasa, membaca, menyimak, matematika, pengetahuan program), teks furigana (`{漢字|かんじ}`), gambar, dan audio.
- Format tes (blueprint): bagian, jumlah soal, durasi total/per bagian, navigasi (bebas/terkunci per bagian), batas putar audio, acak soal/opsi, cara skor (persentase, skala JFT-Basic, skala JLPT).
- Mode **CBT**: timer dari server, satu soal per halaman, jawaban tersimpan otomatis, perpindahan tab dicatat. Audio menyimak sementara dibacakan TTS (dicek sebelum mulai); untuk berkas audio, diunduh penuh sebelum diputar.
- Mode **kertas**: cetak soal + lembar jawaban (halaman cetak browser, simpan sebagai PDF), lalu guru menginput jumlah benar per bagian (K-077).
- Riwayat percobaan per siswa (tryout bahasa IM Japan dicatat sampai batas percobaan rule set).
- **Selesai bila:** satu kelas mengerjakan tryout IM Japan bab 1–12 di HP/PC, nilai keluar otomatis, dan guru bisa menginput nilai siswa yang mengerjakan di kertas.

### 2.6 FMD: kebugaran dan wawancara (Fase 1C)

- Input tes fisik massal per kelas (lari 2,4 km dalam menit:detik, push-up, sit-up, tinggi, berat). Sel kosong menghapus nilai tanggal itu (K-080).
- Grafik tren per siswa dengan garis target dari rule set.
- Simulasi matematika memakai mesin ujian (50 soal / 30 menit / ambang 35).
- Wawancara tiruan: rubrik (penampilan, sikap, komunikasi, motivasi, rencana wirausaha, pengetahuan program), nilai 1–5, umpan balik. Siap bila rata-rata ≥ 3,5 dan tidak ada nilai di bawah 2 (rule set, K-081).
- **Selesai bila:** guru menginput hasil lari 20 siswa sekaligus, dan grafik siswa menunjukkan apakah ia sudah di bawah 12 menit.

### 2.7 Disiplin (Fase 1C)

- Katalog pelanggaran dan prestasi dengan poin, dikelola pimpinan/admin (K-082). Guru mencatat pelanggaran kelas/umum; pembimbing asrama mencatat pelanggaran asrama/umum untuk penghuni (K-083).
- Saldo poin per siswa (mulai 30), SP otomatis diusulkan saat mencapai ambang, disetujui atau ditolak pimpinan, lalu dicetak (K-084, K-085).
- **Selesai bila:** pelanggaran yang membuat poin turun ke 20 memunculkan usulan SP1 di antrean persetujuan pimpinan.

### 2.8 Rapor bulanan (Fase 1D)

- Generate draf rapor per kelas per bulan dari data yang ada (K-086).
- Guru mengisi catatan dan target; pimpinan memfinalkan → isi dibekukan (K-087).
- Cetak A4 / simpan PDF dari browser (K-087) dan **tautan bertanda tangan untuk wali** yang berlaku 90 hari (K-088).
- Tombol **"Kirim via WhatsApp"** membuka `wa.me` dengan pesan + tautan rapor, lalu rapor ditandai terkirim (K-089).
- **Selesai bila:** rapor satu kelas bisa difinalkan dan dibuka wali dari tautan tanpa login.

### 2.9 Kesiapan, seleksi, dan alumni (Fase 1D)

- Indikator kesiapan per siswa (hijau/kuning/merah) dari rule set: N simulasi matematika terakhir, tes fisik terakhir, tryout bahasa, wawancara tiruan, kehadiran, poin disiplin, dokumen, pra-MCU (K-090).
- Keputusan rekomendasi oleh guru/pimpinan dengan alasan; status siswa ikut berubah (K-090).
- Jadwal rekrutmen resmi + hasil per tahap (8 tahap) per siswa; gugur menghentikan tahap berikutnya (K-091).
- Corong seleksi per angkatan di halaman seleksi dan dasbor (K-092).
- Perjalanan pasca-seleksi: pendalaman materi, Tahap I, Tahap II, CoE, berangkat, di Jepang, pulang, alumni (K-093).
- Sertifikat bahasa (JFT-Basic, JLPT).
- **Selesai bila:** dari satu halaman, pimpinan bisa melihat corong angkatan 137: berapa direkomendasikan, lolos per tahap, dan berangkat.

### 2.10 Dasbor dan log audit (Fase 1E)

Setiap dasbor dimulai dari daftar **"Perlu tindakan"**. Tiap butir menunjukkan jumlah dan langsung membuka halaman tempat pekerjaan itu diselesaikan, sudah tersaring (K-094). Kartu angka juga bisa diklik.

- **Pimpinan/admin:**
    - Perlu tindakan: SP menunggu persetujuan; rapor bulan lalu per kelas (belum dibuat, masih draf, final belum dikirim); siswa hijau yang belum diputuskan; direkomendasikan tapi belum terdaftar seleksi; dokumen belum dicek.
    - Kartu: siswa dalam pelatihan, angkatan berjalan, kehadiran 7 hari, siap seleksi (hijau, direkomendasikan, sedang seleksi), di Jepang/alumni.
    - Corong seleksi angkatan terakhir, progres angkatan per minggu, sebaran status siswa, dan siswa yang perlu perhatian.
- **Guru:**
    - Jadwal hari ini dengan tombol Absen dan, untuk sesi tes fisik, Input tes.
    - Perlu tindakan: sesi 7 hari tanpa absensi, nilai ujian kertas yang belum lengkap, catatan rapor kelas wali.
    - Kelas yang diampu, masing-masing dengan tautan rekap absen, kebugaran, dan kesiapan.
    - Siswa yang perlu perhatian di kelasnya.
- **Pembimbing asrama:** penghuni, SP menunggu, kegiatan asrama hari ini, catatan disiplin terbaru, dan penghuni yang perlu perhatian.
- **Siswa:**
    - Kartu status, kehadiran 30 hari, dan poin dengan ambang dari rule set.
    - Ujian yang sedang atau akan dibuka, dengan tombol Mulai/Lanjutkan/Coba lagi.
    - Jadwal hari ini, progres 8 butir kesiapan (nilai dan target), nilai ujian terakhir, dan rapor final terakhir.

**Log audit** (`Pengaturan → Log Audit`, pimpinan dan penanggung jawab data yang ditunjuk, K-095, K-100) memuat tiga jenis catatan: akses data sensitif, keputusan tentang siswa, dan perubahan data siswa. Bisa disaring per jenis, pengguna, siswa (NIS/nama), dan tanggal. Profil siswa punya tautan "Log akses" untuk pimpinan. Keputusan dicatat per siswa. Absensi harian dan pengerjaan ujian online tidak masuk log audit (K-096).

### 2.11 Pengaturan: pengguna, lembaga, dan rule set (Fase 1E)

**Pengguna** (`Pengaturan → Pengguna`, pimpinan dan admin, K-099):

- Tab **Staf**: buat akun (nama, username, peran, email/HP opsional) dengan password sementara yang ditampilkan sekali; ubah data dan peran; reset password; nonaktifkan dengan alasan; aktifkan kembali.
- Tab **Siswa**: cari nama/NIS; reset password; nonaktifkan/aktifkan. Akun siswa tetap dibuat dari Data Siswa atau impor.
- Admin tidak bisa menyentuh akun pimpinan atau memberi peran pimpinan. Tidak ada yang bisa menonaktifkan atau mengubah peran akunnya sendiri. Akun tidak pernah dihapus.
- Menonaktifkan atau me-reset password mengeluarkan akun dari semua perangkat. Nonaktif manual tidak dibatalkan oleh pencatatan persetujuan wali.
- **Selesai bila:** admin membuat akun guru baru, guru itu bisa login dengan password sementara, lalu setelah dinonaktifkan tidak bisa login lagi.

**Lembaga & Rule Set** (`Pengaturan → Lembaga & Rule Set`, K-100, K-101):

- Profil lembaga (nama, badan hukum, alamat, izin, NIB, akreditasi, VIN) langsung dipakai di kop rapor dan surat SP.
- Penanggung jawab perlindungan data dan versi teks persetujuan hanya diubah pimpinan. Penanggung jawab yang ditunjuk ikut bisa membuka log audit.
- Rule set per program diubah lewat formulir berlabel dengan satuan (waktu lari menit:detik, dokumen wajib berupa pilihan). Urutan ambang diperiksa. Versi baru dibuat dengan **Salin**, lalu **Aktifkan**; versi lama mendapat tanggal akhir.
- Semua perubahan tercatat di log audit beserta nilai lama → baru.
- **Selesai bila:** mengubah benar minimal matematika di rule set aktif langsung mengubah indikator kesiapan, dan versi salinan baru berlaku setelah diaktifkan.

### 2.12 Segera Hadir (ditampilkan di menu)

Integrasi CRM · Pembayaran · Notifikasi WhatsApp otomatis · Aplikasi offline (PWA) · Portal alumni · Latihan pengucapan · Simulator JFT/JLPT lengkap.

## 3. Skenario demo presentasi

Urutan yang disarankan (±25 menit; versi singkat ±20 menit). Ringkasan ini mengikuti [10-naskah-presentasi.md](10-naskah-presentasi.md), yang berisi akun, tombol, dan poin bicara lengkap. Bila keduanya berbeda, naskah 10 yang dipakai.

1. **Pimpinan** → dasbor: daftar "Perlu tindakan", corong seleksi angkatan 137.
2. **Admin** → angkatan 142 (rencana) → kelas → sesi dibuat dari template → hari libur dibatalkan.
3. **Guru** → absensi sesi hari ini → tandai bab yang diajarkan.
4. **Siswa** di HP mengerjakan tryout bahasa (jawaban tersimpan setiap memilih) → **guru** memantau, nilai muncul otomatis.
5. **Guru FMD** → input hasil tes fisik satu kelas → grafik siswa terhadap target lari 12 menit.
6. **Guru** → catat pelanggaran → poin siswa menyentuh 20 → usulan SP1 → **pimpinan** menyetujui dan mencetak.
7. **Pimpinan** → rapor bulanan → finalkan → "Kirim via WhatsApp" → wali membuka tautan tanpa login.
8. **Pimpinan** → kesiapan seleksi → rekomendasikan satu siswa berindikator hijau → daftarkan ke jadwal rekrutmen → catat tonggak perjalanan.
9. **Pimpinan** → log audit (siapa membuka data apa), lalu menu **Segera Hadir** sebagai peta jalan.

## 4. Akun demo

Dibuat oleh seeder (`php artisan migrate:fresh --seed`). Password semua akun demo: **`password`** (hanya untuk lokal/demo, wajib diganti di produksi).

| Peran             | Username                                       |
| ----------------- | ---------------------------------------------- |
| Pimpinan          | `pimpinan`                                     |
| Admin             | `admin`                                        |
| Guru              | `guru1`, `guru2`, `guru3`                      |
| Pembimbing asrama | `asrama`                                       |
| Siswa             | NIS siswa, mis. `1410001` (lihat daftar siswa) |

## 5. Hal di luar MVP

Lihat [04-fase-pengembangan.md](04-fase-pengembangan.md) bagian Fase 2 dan Fase 3. Batasan yang perlu diketahui sebelum presentasi atau uji coba dirangkum di [12-batasan-mvp.md](12-batasan-mvp.md).
