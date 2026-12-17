# 12 — Batasan MVP

Catatan tentang apa yang **belum** bisa atau **belum** pasti di MVP ini, supaya tidak ada salah paham saat presentasi, uji coba, atau sebelum dipakai untuk data asli. Isi dicek terhadap kode pada 14 Desember 2026. Bila salah satu batasan dihapus, perbarui dokumen ini bersamaan dengan log di [06-log-pengembangan.md](06-log-pengembangan.md).

---

## Ringkasan

| Untuk                                                               | Status                                                  |
| ------------------------------------------------------------------- | ------------------------------------------------------- |
| Presentasi dan demo ke LPK                                          | **Siap**                                                |
| Mencoba alur dengan data contoh (guru dan staf LPK mencoba sendiri) | **Siap**, setelah deploy ke subdomain demo              |
| Uji coba terbatas dengan data asli (1 kelas, 2–4 minggu)            | **Bisa**, setelah syarat di §6 dipenuhi                 |
| Operasional penuh semua angkatan                                    | **Belum**: butuh konten asli, keputusan LPK, dan Fase 2 |

MVP dibuat untuk menguji **alur kerja**, bukan untuk melengkapi semua fitur. Fitur di luar MVP sengaja ditunda sampai ada masukan LPK.

---

## 1. Konten dan data masih contoh

| Batasan                                                                                                                              | Rujukan             |
| ------------------------------------------------------------------------------------------------------------------------------------ | ------------------- |
| Semua siswa, nilai, dan riwayat adalah data contoh buatan (bertanda "Data di halaman ini adalah contoh").                            | K-001               |
| Soal, materi, dan daftar bab adalah contoh orisinal, bukan isi Tekisuto. Daftar isi asli 35 bab belum diterima.                      | K-011, K-013        |
| Format tryout bahasa IM Japan adalah asumsi tim (3 bagian, ±45 soal, 50 menit, lulus 70%), karena format resmi tidak dipublikasikan. | K-022               |
| Rencana 4 bulan dan template jadwal (slot jam, hari FMD, jam jisshujikan) masih asumsi.                                              | K-012, K-030, K-031 |
| Data legal lembaga (NIB, izin, akreditasi) belum diisi, jadi kop rapor dan SP belum lengkap.                                         | K-007               |
| Sistem dirancang untuk skala ±100 siswa aktif (±4 angkatan berjalan).                                                                | K-032               |

---

## 2. Aturan yang perlu dikonfirmasi LPK

- **Target fisik sama untuk putra dan putri.** Jenis kelamin siswa tersimpan, tetapi rule set baru punya satu set target (lari, push-up, sit-up, tinggi, berat).
- **Ambang SP hanya SP1 (poin 20) dan SP2 (poin 10).** SP3 belum diatur di rule set, jadi tidak pernah diusulkan otomatis.
- **Format surat SP dan format rapor** masih rancangan tim dan belum diperiksa LPK.
- **Daftar dokumen wajib** untuk butir "Dokumen" di kesiapan seleksi masih asumsi.
- **Jumlah guru dan kelas yang berjalan bersamaan** belum pasti. Sistem belum mendeteksi guru yang dijadwalkan di dua kelas pada jam yang sama.

Semua ambang ada di **Pengaturan → Lembaga & Rule Set**, jadi bisa disesuaikan tanpa mengubah program begitu LPK memberi angka resmi.

---

## 3. Fitur yang belum ada

| Fitur                                       | Kondisi di MVP                                                                                                     | Rencana |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ | ------- |
| Notifikasi otomatis (WhatsApp, email, push) | Tidak ada. Rapor dikirim dengan tombol **Kirim via WhatsApp** yang membuka WhatsApp; pengirim tetap menekan kirim. | Fase 2  |
| Aplikasi offline (PWA)                      | Harus online. Saat ujian, jawaban yang gagal terkirim dicoba lagi saat sinyal kembali.                             | Fase 2  |
| Simulator JFT-Basic dan JLPT lengkap        | Ada contoh JFT-Basic dengan bagian terkunci dan batas putar audio, tetapi belum ada skor skala resmi.              | Fase 2  |
| Latihan kosakata berulang (SRS)             | Belum ada.                                                                                                         | Fase 2  |
| Sertifikat jam pelatihan                    | Jam belajar sudah dihitung dari absensi, sertifikatnya belum.                                                      | Fase 2  |
| Integrasi CRM dan status pembayaran         | Belum ada; siswa dimasukkan lewat Data Siswa atau impor Excel.                                                     | Fase 3  |
| Portal alumni                               | Perjalanan alumni dicatat oleh staf; alumni belum punya halaman sendiri.                                           | Fase 3  |
| Latihan pengucapan dan umpan balik AI       | Belum ada.                                                                                                         | Fase 3  |
| Program Caregiver dan Tokutei Ginou         | Struktur program siap; Caregiver masih draf, yang aktif hanya IM Japan.                                            | Fase 3  |
| Laporan dan ekspor                          | Ekspor CSV baru untuk rekap kehadiran. Laporan realisasi pelatihan belum ada.                                      | Fase 3  |

Daftar lengkap ada di [04-fase-pengembangan.md](04-fase-pengembangan.md) bagian Fase 2 dan Fase 3, sebagian tampil di aplikasi sebagai menu **Segera Hadir**.

---

## 4. Batasan teknis dan keamanan

**Akun dan login**

- **Belum wajib ganti password saat login pertama.** Siswa dan staf bisa mengganti password di menu Pengaturan, tetapi password sementara dari lembar cetak tetap berlaku bila tidak diganti.
- **Lupa password lewat email belum berfungsi** sampai akun email pengirim diatur di server (sebelum itu email tidak benar-benar terkirim). Sementara itu password di-reset oleh admin dari halaman Pengguna atau Data Siswa.
- Verifikasi dua langkah (2FA) tersedia, tetapi tidak diwajibkan.

**Ujian**

- Audio menyimak dibacakan oleh suara Jepang bawaan perangkat (TTS). HP yang tidak punya suara Jepang tidak bisa memutarnya; guru memutar dari laptop. Naskah audio ikut terkirim ke perangkat, jadi siswa yang paham teknis bisa mengintipnya. Ini diterima untuk latihan (K-013, K-073).
- Pengawasan hanya mencatat **pindah tab atau aplikasi**. Tidak ada kunci layar, kamera, atau deteksi perangkat lain.
- Tipe soal: pilihan ganda dan isian singkat. Bagian lisan dinilai guru lewat Wawancara Tiruan.
- Ujian kertas dinilai per bagian (jumlah benar), bukan per butir soal (K-077).

**Rapor dan data**

- Tautan rapor untuk wali berlaku **90 hari** dan bisa dibuka siapa pun yang memegang tautannya, tanpa login. Tautan **tidak bisa dicabut**: bila pimpinan membuka lagi rapor (kembali ke draf), isinya tersembunyi, tetapi tautan yang sama tampil lagi setelah rapor difinalkan ulang.
- Halaman tidak diperbarui secara otomatis (hosting cPanel tidak mendukung pembaruan langsung). Untuk melihat perubahan terbaru, muat ulang halaman, misalnya saat memantau ujian.
- **Backup otomatis belum diatur di aplikasi.** Di server, backup harian database dan berkas harus diatur lewat cPanel ([05-deploy-cpanel.md](05-deploy-cpanel.md)).
- Kepatuhan UU PDP baru sebagian: akses per peran, log audit, data kesehatan hanya berupa status (K-040), dan berkas di penyimpanan privat. Yang belum: penilaian dampak perlindungan data (DPIA), penghapusan data otomatis sesuai masa simpan, dan ekspor/hapus data atas permintaan siswa (Fase 2).
- Satu lembaga per instalasi; tampilan hanya berbahasa Indonesia.

---

## 5. Data demo

- `php artisan migrate:fresh --seed` (lokal) atau `php artisan lms:demo-reset --force` (server demo) **menghapus semua data dan login**, lalu membuat ulang data contoh. Tanggal menyesuaikan hari reset.
- Semua akun demo memakai password `password`. Hanya untuk lokal dan server demo.
- Server demo bisa diatur reset otomatis tiap pukul 02.00 (`LMS_DEMO_AUTO_RESET=true`).
- **Jangan memasukkan data siswa asli ke server demo.** Data asli hanya di instalasi produksi (`APP_ENV=production`), yang menolak membuat data contoh.

---

## 6. Syarat sebelum uji coba dengan data asli

- [ ] Deploy ke subdomain dengan HTTPS dan **backup harian** database serta berkas
- [ ] **Wajib ganti password saat login pertama** (fitur kecil, belum dibuat)
- [ ] Email server diatur untuk lupa password, atau disepakati bahwa reset password lewat admin
- [ ] Data dasar dari LPK: template jadwal per kelas dan jam jisshujikan, daftar bab Tekisuto, format SP dan rapor yang disetujui, daftar dokumen wajib, target fisik putri (bila ada), data legal lembaga
- [ ] Uji di HP siswa sungguhan: suara Jepang untuk soal menyimak, layar kecil, sinyal lemah
- [ ] Rencana uji coba: 1 kelas selama 2–4 minggu, skenario per peran, kriteria berhasil, saluran masukan (Google Form atau grup WhatsApp)
- [ ] Konten contoh dihapus atau diarsipkan di instalasi produksi, diganti soal dan materi asli
