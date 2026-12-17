# 04 — Fase Pengembangan

Pengembangan dibagi menjadi empat fase. Setiap fase punya tujuan, daftar pekerjaan (checklist), dan kriteria selesai. Centang `[x]` diperbarui setiap kali pekerjaan selesai, dan setiap sesi kerja dicatat di [06-log-pengembangan.md](06-log-pengembangan.md).

| Fase | Nama                  | Tujuan                                                     | Status                                           |
| ---- | --------------------- | ---------------------------------------------------------- | ------------------------------------------------ |
| 0    | Fondasi               | Proyek, dokumentasi, skema, data contoh, kerangka navigasi | ✅ Selesai (8 Des 2026)                          |
| 1    | MVP Presentasi        | Semua modul inti jalan dengan data contoh, siap demo       | ⏳ Berjalan (1A–1E selesai, tinggal deploy demo) |
| 2    | Operasional Nyata     | Data asli LPK, deploy produksi, fitur bahasa lanjutan      | Belum mulai                                      |
| 3    | Integrasi & Pengayaan | CRM, alumni, AI, program lain                              | Belum mulai                                      |

---

## Fase 0 — Fondasi

**Tujuan:** pondasi teknis dan dokumentasi, sehingga Fase 1 tinggal mengisi modul.

- [x] Riset awal dan laporan gambaran (`docs/riset/`)
- [x] Catatan keputusan dari jawaban LPK ([01-keputusan.md](01-keputusan.md))
- [x] Spesifikasi MVP ([02-spesifikasi-mvp.md](02-spesifikasi-mvp.md))
- [x] Skema database ([03-skema-database.md](03-skema-database.md))
- [x] Proyek Laravel 13 + Inertia 3 + React 19 + TypeScript (starter kit resmi), fitur auth: 2FA + konfirmasi password, tanpa registrasi publik
- [x] Login memakai username (NIS untuk siswa), akun nonaktif ditolak, email opsional (K-057)
- [x] Hapus akun sendiri dinonaktifkan (K-058)
- [x] Peran pengguna, middleware `role`, dan menu per peran dari `config/lms.php`
- [x] Semua migrasi tabel (37 tabel domain) + enum + model dengan relasi
- [x] Seeder data demo: 3 program, angkatan 137–142 (142 masih direncanakan) + angkatan lama 124, 118, 96; 123 siswa dengan status aktif sampai alumni; kurikulum contoh; soal contoh; absensi, kebugaran, ujian, wawancara, disiplin + SP, seleksi, perjalanan ke Jepang
- [x] Kerangka navigasi berbahasa Indonesia + halaman error 403/404 berbahasa Indonesia
- [x] Halaman siap dicoba (tampilan baca): dasbor per peran (pimpinan/admin, guru, pembimbing asrama, siswa), data siswa + filter, profil siswa lengkap, program & angkatan + rule set, kurikulum
- [x] Halaman rencana untuk modul Fase 1 dan halaman Segera Hadir untuk Fase 2–3
- [x] Log audit saat profil siswa dibuka
- [x] Tes otomatis: 41 tes (auth, profil, akses per peran, dasbor, placeholder modul)
- [x] Panduan deploy cPanel ([05-deploy-cpanel.md](05-deploy-cpanel.md))

**Kriteria selesai:** `php artisan migrate:fresh --seed` berhasil, `php artisan test` hijau, setiap akun demo bisa login dan melihat menu sesuai perannya. ✅ Diverifikasi 8 Des 2026 di browser (pimpinan, guru1, siswa `1410001`) dan lewat tes otomatis untuk semua peran.

---

## Fase 1 — MVP Presentasi

**Tujuan:** skenario demo di [02-spesifikasi-mvp.md §3](02-spesifikasi-mvp.md#3-skenario-demo-presentasi) bisa dijalankan dari awal sampai akhir.

### 1A — Akademik inti ✅ (8 Des 2026)

- [x] CRUD program, angkatan, kelas (halaman detail angkatan; hapus hanya bila belum ada siswa/absensi)
- [x] Editor template jadwal + slot (termasuk tanda "belum fix"), salin template, cegah slot bertabrakan
- [x] Generate sesi kelas dari template untuk rentang tanggal (maks. 120 hari; aman diulang; libur per tanggal, K-036)
- [x] Profil siswa lengkap: form tambah/ubah, wali, persetujuan, dokumen + unggah berkas privat, status MCU, ubah status (log), reset password
- [x] Impor siswa dari Excel/CSV: pratinjau per baris, templat CSV, lembar akun untuk dicetak (K-038, K-059)
- [x] Deteksi siswa < 18 tahun → akun nonaktif sampai persetujuan wali dicatat (K-042)
- [x] Kurikulum: daftar bab, isi bab (kosakata, pola kalimat) bisa diubah admin, progres bab per kelas
- [x] Absensi per sesi (tampilan cepat di HP) + rekap kehadiran (unduh CSV) + jam belajar (K-037)

**Kriteria selesai 1A:** admin membuat angkatan → menambah kelas + template → sesi dua minggu muncul; admin mengimpor 20 siswa lengkap ke angkatan baru; guru mengabsen 20 siswa dalam < 1 menit dan menandai bab. ✅ Diverifikasi 8 Des 2026 di browser (admin, guru1, asrama, siswa `1410001`) dan lewat `tests/Feature/AcademicCoreTest.php`.

### 1B — Mesin ujian ✅ (9 Des 2026)

- [x] Bank soal: CRUD, kategori, furigana, gambar, unggah audio atau naskah TTS; soal yang sudah dipakai ujian tidak bisa dihapus
- [x] Editor format tes (blueprint): bagian dinamis, kategori/topik, menit per bagian, navigasi, batas putar audio, acak soal/opsi, cara skor; diubah pimpinan/admin, guru melihat (K-079)
- [x] Membuat ujian dari blueprint: soal dipilih otomatis per bagian + rentang bab, paket matematika bergiliran, buka/tutup/susun ulang (K-070)
- [x] Mode CBT: timer server + jeda 20 detik, satu soal per halaman, simpan otomatis + kirim ulang saat sinyal putus, navigasi terkunci per bagian, audio dibatasi di server, catat pindah tab, skor otomatis, pembahasan setelah ujian ditutup (K-071–K-076, K-078)
- [x] Mode kertas: halaman cetak A4 (naskah, lembar jawaban kosong/bernama, kunci + naskah menyimak), input jumlah benar per bagian oleh guru (K-077)
- [x] Riwayat percobaan + batas percobaan dari rule set (`exams.max_attempts`, K-075)
- [x] Soal contoh simulasi matematika: 3 paket × 50 soal isian mengikuti lembar contoh LPK, kunci dihitung otomatis (`MathSheetGenerator`), pemeriksa jawaban format angka Indonesia (`AnswerChecker`)
- [x] Soal contoh: 279 soal orisinal (kana 26, kosakata 35, tata bahasa 32, ungkapan 12, menyimak 12 dengan naskah TTS, membaca 8, pengetahuan program 4, matematika 150) untuk tryout IM Japan bab 1–12, contoh JFT-Basic, dan kuis kana (K-013, K-014)
- [x] Pemutar audio TTS (Web Speech API, suara ja-JP) untuk soal menyimak + batas putar + cek suara sebelum mulai

**Kriteria selesai 1B:** satu kelas mengerjakan tryout IM Japan bab 1–12 di HP/PC, nilai keluar otomatis, dan guru menginput nilai siswa yang mengerjakan di kertas. ✅ Diverifikasi 9 Des 2026 di browser (guru2; siswa `1400001` di tampilan HP; siswa `1390021` di JFT dengan bagian terkunci dan batas putar audio; nilai kertas; halaman cetak) dan lewat `tests/Feature/ExamEngineTest.php`.

### 1C — FMD dan disiplin ✅ (10 Des 2026)

- [x] Input tes fisik massal per kelas dan tanggal (lari `12:30`/`1230`, push-up, sit-up, tinggi/berat opsional), Enter pindah ke bawah, cek target langsung per sel (K-080)
- [x] Ringkasan kebugaran per kelas (memenuhi target, perubahan dari tes sebelumnya, simulasi matematika terakhir) + grafik tren per siswa dengan garis target rule set; sumbu lari dibalik
- [x] Simulasi matematika dibaca dari mesin ujian (Fase 1B) dan tampil di halaman kebugaran
- [x] Wawancara tiruan: rubrik 6 kriteria × 1–5 dengan deskripsi level, hasil Siap/Perlu latihan dari rule set, umpan balik, sesi sebelumnya, pertanyaan latihan; halaman siswa (K-081)
- [x] Katalog pelanggaran/prestasi dikelola pimpinan/admin; entri terpakai dinonaktifkan (K-082)
- [x] Catat poin untuk satu atau banyak siswa sekaligus, saldo poin per siswa, grafik saldo dengan garis ambang SP, riwayat catatan; cakupan guru vs pembimbing asrama (K-083)
- [x] Usulan SP otomatis saat saldo mencapai ambang, antrean persetujuan pimpinan (setujui/tolak + alasan), cetak SP A4 dengan nomor surat (K-084, K-085)
- [x] Tautan dari dasbor (SP menunggu) dan profil siswa (grafik kebugaran, riwayat poin)

**Kriteria selesai 1C:** guru menginput hasil lari 20 siswa sekaligus dan grafik siswa menunjukkan apakah di bawah 12 menit; pelanggaran yang membuat poin siswa turun ke 20 memunculkan usulan SP1 di antrean persetujuan pimpinan. ✅ Diverifikasi 10 Des 2026 di browser (guru3 input lari 20 siswa kelas 141-A; grafik siswa `1410010` 11:42 di atas garis 12:00; guru1 mencatat "Terlambat" untuk `1400003` dari 22 ke 20 poin → usulan SP1; pimpinan menyetujui dan mencetak; formulir wawancara; tampilan siswa `1400007` di HP) dan lewat `tests/Feature/FmdDisciplineTest.php` + `tests/Unit/FitnessStandardTest.php`.

### 1D — Rapor, kesiapan, seleksi ✅ (10 Des 2026)

- [x] Generate draf rapor bulanan per kelas dan bulan, isi dihitung langsung dari data LMS (K-086)
- [x] Catatan guru dan target ("Simpan & berikutnya"), finalisasi per rapor atau per kelas oleh pimpinan dengan isi dibekukan, buka kembali untuk revisi; cetak A4 / simpan PDF dari browser, bukan dompdf (K-087)
- [x] Tautan rapor bertanda tangan untuk wali (90 hari, tanpa login, tercatat saat dibuka) + tombol "Kirim via WhatsApp" dan salin tautan (K-088, K-089)
- [x] Indikator kesiapan 8 butir dari rule set + keputusan rekomendasi dengan alasan dan salinan indikator; status siswa ikut berubah (K-090)
- [x] Jadwal rekrutmen + pendaftaran peserta + input hasil 8 tahap per tahap untuk semua peserta; gugur menghentikan tahap berikutnya (K-091)
- [x] Corong seleksi per angkatan di halaman seleksi; dasbor memakai hitungan yang sama (K-092)
- [x] Perjalanan pasca-seleksi sampai alumni (tonggak, penempatan) + sertifikat bahasa (K-093)

**Kriteria selesai 1D:** rapor satu kelas bisa difinalkan dan dibuka wali dari tautan tanpa login; dari satu halaman, pimpinan bisa melihat corong angkatan 137: berapa direkomendasikan, lolos per tahap, dan berangkat. ✅ Diverifikasi 10 Des 2026 di browser:

- **Rapor:** daftar rapor 139-A (21 final, 17 terkirim, 6 dibuka wali); pesan WhatsApp ke nomor `62…`; tautan wali dibuka tanpa cookie (200, `auth.user` kosong), tautan yang diubah ditolak (403); guru mengisi catatan 138-A, pimpinan memfinalkan, "Simpan & berikutnya" pindah ke siswa berikutnya.
- **Kesiapan:** keputusan "Belum siap" dengan alasan tersimpan bersama salinan indikator.
- **Seleksi:** corong 137 (22 siswa → 18 direkomendasikan → 16 ikut → 10 lolos 8 tahap → 0 berangkat, 10 dalam persiapan); input hasil pemeriksaan fisik 5 lolos / 1 gugur.
- **Perjalanan:** halaman perjalanan dan alumni tampil.

Tes otomatis: `tests/Feature/ReportSelectionTest.php`.

### 1E — Dasbor dan persiapan demo

- [x] Dasbor per peran (pimpinan/admin, guru, pembimbing asrama, siswa) dengan daftar **"Perlu tindakan"** yang langsung membuka halaman kerjanya: SP menunggu, rapor bulan lalu per kelas, siswa hijau belum diputuskan, direkomendasikan belum terdaftar seleksi, dokumen belum dicek; untuk guru: sesi tanpa absensi, nilai kertas belum lengkap, catatan rapor, kelas yang diampu dengan tautan rekap/kebugaran/kesiapan, tombol Input tes pada sesi tes fisik (K-094)
- [x] Halaman siswa: dasbor dengan ujian terbuka (tombol Mulai/Lanjutkan), jadwal hari ini, progres 8 butir kesiapan, poin dengan ambang dari rule set, nilai ujian terakhir, rapor final terakhir; jadwal, ujian, nilai, poin, dan rapor diperiksa di lebar HP
- [x] Log audit (pimpinan, hanya baca): akses data, keputusan, perubahan data; saringan jenis/pengguna/siswa/tanggal; tautan "Log akses" di profil siswa (K-095). Pencatatan keputusan ditambah: poin disiplin, katalog poin, wawancara, nilai ujian kertas, jadwal rekrutmen, pendaftaran dan hasil seleksi per siswa, pembatalan peserta, sertifikat bahasa (K-096). Data demo punya log contoh 60 hari (K-097)
- [x] Uji skenario demo end-to-end + perbaikan tampilan HP: semua halaman yang bisa dibuka tiap peran ditelusuri otomatis di lebar 375 px (tanpa overflow, tanpa 403/500); 81 grid di 40 halaman diberi `grid-cols-1` supaya kolom tidak melebar di HP
- [x] Halaman **Pengguna**: akun staf dibuat dengan password sementara sekali tampil, ubah peran, reset password, nonaktifkan dengan alasan (keluar dari semua perangkat), aktifkan kembali; akun siswa dicari, di-reset, dinonaktifkan. Admin tidak bisa menyentuh akun pimpinan; nonaktif manual mengalahkan aturan persetujuan wali (K-099)
- [x] Halaman **Lembaga & Rule Set**: profil lembaga untuk kop rapor/SP, penanggung jawab data yang ikut bisa membaca log audit, versi teks persetujuan (K-100); rule set diubah lewat formulir berlabel dengan pengecekan urutan, salin jadi versi baru, aktifkan, hapus versi yang tak terpakai; perubahan tercatat nilai lama → baru (K-101). Perbaikan: relasi rule set aktif kini tetap benar walau ada versi baru yang belum aktif
- [x] Naskah presentasi ([10-naskah-presentasi.md](10-naskah-presentasi.md)): 6 profil browser + incognito, akun per adegan, 9 adegan dengan tombol dan poin bicara, rencana cadangan per hari dan per kendala; alurnya ditelusuri di browser 11 Des 2026
- [x] Diagram use case dan alur ([11-diagram-alur.md](11-diagram-alur.md)): use case per peran + tabel akses, gambaran besar, perjalanan status siswa, flowchart absensi, ujian, tes fisik, SP, rapor, kesiapan, seleksi, alumni, akun; peta alur presentasi di naskah; halaman HTML siap buka di browser dibuat dengan `python3 docs/diagram/build.py`
- [x] Catatan batasan MVP ([12-batasan-mvp.md](12-batasan-mvp.md)): konten contoh, aturan yang perlu dikonfirmasi LPK, fitur yang belum ada, batasan teknis dan keamanan, data demo, daftar syarat sebelum uji coba dengan data asli
- [x] Slide langkah di deck Canva: 12 slide berisi screenshot LMS mode terang (desktop dan HP) dengan langkah bernomor, satu atau lebih per adegan, disisipkan setelah slide babaknya; gambar asli di `docs/presentasi/screenshot/`, urutan pemakaian di doc 10 "Slide pendamping"
- [ ] Deploy demo ke cPanel (subdomain): **disiapkan**, dijalankan oleh tim LPK/pengembang yang punya akses cPanel. Panduan di [05-deploy-cpanel.md](05-deploy-cpanel.md); isi ulang data sebelum presentasi dengan `php artisan lms:demo-reset --force` (K-098)

**Kriteria selesai:** skenario demo berjalan tanpa error di HP dan laptop, data contoh realistis. ✅ Diverifikasi 11 Des 2026 (kecuali deploy). Tiap langkah skenario demo (docs/02 §3) punya tes otomatis:

| Langkah skenario                           | Tes                                                                                              |
| ------------------------------------------ | ------------------------------------------------------------------------------------------------ |
| 1. Dasbor pimpinan + corong 137            | `DashboardAuditTest`, `ReportSelectionTest::test_head_sees_the_funnel_of_batch_137_on_one_page`  |
| 2. Angkatan → kelas → jadwal dari template | `AcademicCoreTest::test_admin_creates_batch_and_class_and_two_weeks_of_sessions_appear`          |
| 3. Guru: absensi + tandai bab              | `AcademicCoreTest::test_teacher_marks_a_class_and_the_chapter_taught`                            |
| 4. Tryout bab 1–12, siswa mengerjakan      | `ExamEngineTest::test_student_takes_a_cbt_exam_and_gets_an_automatic_score`                      |
| 5. Input lari kelas + grafik vs target     | `FmdDisciplineTest::test_teacher_enters_run_times_for_a_whole_class`                             |
| 6. Pelanggaran → SP1 → pimpinan menyetujui | `FmdDisciplineTest::test_violation_reaching_twenty_points_proposes_sp1_for_approval`             |
| 7. Rapor → final → tautan wali             | `ReportSelectionTest::test_a_class_report_is_finalized_and_opened_by_the_guardian_without_login` |
| 8. Kesiapan → seleksi → berangkat/alumni   | `ReportSelectionTest` (kesiapan, tahap seleksi, tonggak perjalanan)                              |
| 9. Menu Segera Hadir                       | `LmsAccessTest`                                                                                  |

Tes otomatis fase ini: `tests/Feature/DashboardAuditTest.php`, `tests/Feature/SettingsPagesTest.php`.

---

## Fase 2 — Operasional Nyata

**Prasyarat:** konsep final dan kurikulum resmi dari LPK, persetujuan hasil demo.

- [ ] Impor daftar isi dan konten Tekisuto (LPK punya izin) + audio milik LPK
- [ ] Bank soal asli: matematika, kosakata Tekisuto, tryout bahasa IM Japan
- [ ] Hapus/arsipkan konten `is_sample`
- [ ] Simulator JFT-Basic dan JLPT N5/N4 lengkap (skor skala, aturan navigasi resmi)
- [ ] Latihan kosakata dengan pengulangan berjarak (SRS, algoritma FSRS)
- [ ] Notifikasi WhatsApp otomatis lewat WAHA (sesi/nomor terpisah, antrean, batas kirim)
- [ ] Notifikasi push web + PWA yang bisa dipasang + paket audio offline
- [ ] Catatan jam belajar dan sertifikat jam pelatihan
- [ ] Kepatuhan UU PDP: DPIA sederhana, kebijakan retensi otomatis, ekspor/hapus data atas permintaan
- [ ] Deploy produksi cPanel + backup harian database dan berkas
- [ ] Pelatihan pengguna (guru, admin, pembimbing asrama)

---

## Fase 3 — Integrasi & Pengayaan

- [ ] Integrasi CRM: serah-terima siswa saat masuk angkatan, status balik ke CRM
- [ ] Status pembayaran dari CRM (hanya baca)
- [ ] Portal alumni: tonggak bahasa di Jepang, program kewirausahaan
- [ ] Penguji wawancara dari alumni
- [ ] Latihan pengucapan/shadowing dengan skor otomatis (ditinjau guru)
- [ ] Umpan balik AI untuk wawancara dan tulisan (selalu ditinjau guru)
- [ ] Latihan menulis kana dengan urutan goresan
- [ ] Paket bahasa Jepang kerja per sektor (aisatsu, hōrensō, K3)
- [ ] Gamifikasi ringan (streak belajar, papan peringkat menit belajar per angkatan)
- [ ] Laporan kepatuhan (format laporan realisasi pelatihan)
- [ ] Mengaktifkan program Caregiver dan Tokutei Ginou
