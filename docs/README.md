# Dokumentasi LMS LPK Saitama

Dokumentasi pengembangan LMS untuk LPK Saitama (persiapan magang IM Japan). Baca berurutan bila baru bergabung. Untuk pembaca non-teknis, mulai dari [09](09-fungsi-aplikasi.md); untuk mencoba aplikasi, [07](07-panduan-menjalankan.md); untuk mempresentasikannya, [10](10-naskah-presentasi.md); untuk gambaran visual, [11](11-diagram-alur.md); untuk batasan MVP, [12](12-batasan-mvp.md).

| No. | Dokumen                                          | Isi                                                                                                       |
| --- | ------------------------------------------------ | --------------------------------------------------------------------------------------------------------- |
| —   | [riset/](riset/laporan/)                         | Laporan riset awal: konteks IM Japan, kurikulum, tes seleksi, regulasi, 26 pertanyaan                     |
| 01  | [Keputusan](01-keputusan.md)                     | Semua keputusan (K-xxx) beserta status dan sumbernya, plus hal yang masih ditunggu                        |
| 02  | [Spesifikasi MVP](02-spesifikasi-mvp.md)         | Peran, matriks akses, modul dan kriteria selesai, skenario demo, akun demo                                |
| 03  | [Skema database](03-skema-database.md)           | ERD, semua tabel dan kolom, isi rule set, daftar enum                                                     |
| 04  | [Fase pengembangan](04-fase-pengembangan.md)     | Fase 0–3 dengan checklist; status terkini ada di tabel paling atas                                        |
| 05  | [Deploy cPanel](05-deploy-cpanel.md)             | Prasyarat server, instalasi, cron, pembaruan, keamanan, backup, masalah umum                              |
| 06  | [Log pengembangan](06-log-pengembangan.md)       | Catatan per sesi kerja: apa yang dikerjakan, masalah dan solusi, verifikasi                               |
| 07  | [Panduan menjalankan](07-panduan-menjalankan.md) | Instalasi lokal, menyalakan aplikasi, akun demo, alur demo, isi ulang data, masalah umum                  |
| 08  | [Teknologi](08-teknologi.md)                     | Teknologi dan alasannya, arsitektur, susunan kode, keamanan, aturan kode, tes                             |
| 09  | [Fungsi aplikasi](09-fungsi-aplikasi.md)         | Untuk non-teknis: siapa memakai apa, perjalanan siswa, fungsi tiap menu, contoh pemakaian, FAQ, istilah   |
| 10  | [Naskah presentasi](10-naskah-presentasi.md)     | Persiapan demo, profil browser dan akun, urutan adegan dengan tombol dan poin bicara, rencana cadangan    |
| 11  | [Diagram alur](11-diagram-alur.md)               | Use case per peran dan flowchart tiap proses (absensi, ujian, SP, rapor, kesiapan, seleksi, alumni, akun) |
| 12  | [Batasan MVP](12-batasan-mvp.md)                 | Apa yang belum bisa atau belum pasti, dan syarat sebelum uji coba dengan data asli                        |

## Cara memperbarui dokumentasi

- **Keputusan baru** → tambah baris K-xxx di 01 (nomor lanjut di bagian yang sesuai). Kode yang menerapkannya boleh merujuk nomornya di komentar atau teks UI.
- **Pekerjaan selesai** → centang di 04, perbarui status fase di tabel atas.
- **Setiap sesi kerja** → tambah entri di atas 06.
- **Tabel/kolom berubah** → perbarui 03 bersamaan dengan migrasinya.
- **Doc 10 atau 11 berubah** → jalankan `python3 docs/diagram/build.py` supaya halaman HTML di `docs/diagram/` (diagram siap dibuka di browser) ikut diperbarui.
- **Batasan MVP dihapus atau bertambah** → perbarui 12 bersamaan dengan kodenya.
- **Modul baru atau status modul berubah** → ubah `config/lms.php` (menu dan halaman rencana mengikuti otomatis), lalu sesuaikan 02.
