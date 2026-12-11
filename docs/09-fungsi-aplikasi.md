# 09 — Fungsi Aplikasi dan Contoh Pemakaian (untuk Non-Teknis)

Dokumen ini menjelaskan **apa yang bisa dilakukan LMS LPK Saitama** dengan bahasa sehari-hari, tanpa istilah pemrograman. Cocok untuk pimpinan, staf, guru, dan siapa pun yang ingin memahami aplikasinya sebelum presentasi atau pelatihan.

---

## 1. Apa itu LMS LPK Saitama?

LMS (_Learning Management System_) ini adalah **satu tempat untuk mengelola seluruh perjalanan siswa**, mulai dari masuk angkatan, belajar bahasa Jepang, latihan FMD (fisik, matematika, wawancara), pembinaan disiplin, rapor bulanan, kesiapan seleksi IM Japan, sampai berangkat ke Jepang dan menjadi alumni.

Sebelumnya data ini tersebar di buku absen, kertas nilai, grup WhatsApp, dan berkas Excel. Dengan LMS:

- **Guru** mengabsen dan menilai langsung dari HP, tanpa rekap manual.
- **Pimpinan** melihat kondisi semua angkatan di satu layar dan tahu apa yang perlu ditindaklanjuti hari ini.
- **Siswa** tahu posisinya: nilai, poin disiplin, dan seberapa siap untuk seleksi.
- **Wali** menerima rapor bulanan lewat tautan WhatsApp, tanpa perlu akun.
- **Aturan seleksi** (batas lari, nilai matematika, usia, dan lain-lain) disimpan sebagai pengaturan, jadi bila syarat IM Japan berubah cukup diubah di satu tempat.

Aplikasi dibuka lewat browser (Chrome, Safari, dan lain-lain), di laptop maupun HP. Tidak perlu memasang aplikasi.

---

## 2. Siapa saja penggunanya?

| Pengguna              | Login dengan   | Pekerjaan utama di LMS                                                                                                                     |
| --------------------- | -------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| **Pimpinan**          | username       | Memantau semua angkatan, menyetujui SP, memfinalkan rapor, memutuskan rekomendasi seleksi, mengatur pengguna dan aturan, membaca log audit |
| **Admin akademik**    | username       | Mengatur program, angkatan, kelas, jadwal; mengelola data siswa, dokumen, akun pengguna, dan aturan seleksi                                |
| **Guru**              | username       | Mengabsen, menandai bab yang diajarkan, membuat dan menilai ujian, input tes fisik dan wawancara, catatan rapor kelas wali                 |
| **Pembimbing asrama** | username       | Mencatat pelanggaran dan prestasi penghuni asrama, mengabsen jam belajar mandiri (jisshujikan)                                             |
| **Siswa**             | NIS            | Melihat jadwal, mengerjakan ujian, melihat nilai, poin, kesiapan, dan rapor sendiri                                                        |
| **Wali siswa**        | — (tanpa akun) | Membuka rapor bulanan dari tautan yang dikirim lewat WhatsApp                                                                              |

Setiap orang **hanya melihat menu dan data yang menjadi haknya**. Misalnya, guru tidak bisa membuka dokumen pribadi siswa, dan siswa hanya melihat datanya sendiri.

---

## 3. Perjalanan seorang siswa di LMS

Diagram use case per peran dan alur tiap proses (absensi, ujian, SP, rapor, kesiapan, seleksi) ada di [11-diagram-alur.md](11-diagram-alur.md).

```mermaid
flowchart LR
    A[Masuk angkatan] --> B[Aktif belajar]
    B --> C[Direkomendasikan]
    C --> D[Mengikuti seleksi<br/>8 tahap]
    D --> E[Lolos seleksi]
    E --> F[Pelatihan pemerintah]
    F --> G[Berangkat]
    G --> H[Di Jepang]
    H --> I[Alumni]
    D -. gugur .-> B
```

1. **Masuk angkatan.** Admin memasukkan siswa (satu per satu atau impor dari Excel) ke angkatan dan kelas. Akun login dibuat otomatis dengan NIS sebagai username. Siswa di bawah 18 tahun baru bisa login setelah persetujuan wali dicatat.
2. **Aktif belajar.** Siswa mengikuti kelas sesuai jadwal. Setiap sesi diabsen guru, setiap bab yang diajarkan ditandai, dan ujian dikerjakan di HP atau di kertas.
3. **Dibina dan dinilai.** Tes fisik, simulasi matematika, wawancara tiruan, dan poin disiplin tercatat sepanjang waktu. Setiap bulan wali menerima rapor.
4. **Dinilai kesiapannya.** LMS menghitung 8 butir kesiapan (lihat §4.6). Siswa yang semua butirnya hijau bisa **direkomendasikan** oleh guru atau pimpinan.
5. **Mengikuti seleksi IM Japan.** Hasil tiap tahap resmi dicatat. Bila gugur, siswa kembali belajar dan bisa mengulang di angkatan berikutnya, dengan riwayat yang tetap utuh.
6. **Lolos sampai alumni.** Setelah lolos, tonggak perjalanan dicatat: pendalaman materi, pelatihan pemerintah Tahap I dan II, CoE, berangkat, di Jepang, pulang, dan alumni.

---

## 4. Fungsi per menu

Menu di sisi kiri dikelompokkan seperti di bawah. Menu yang tidak menjadi hak seseorang tidak akan tampil.

### 4.1 Dasbor

Halaman pertama setelah login, berbeda untuk tiap peran.

- Dimulai dengan daftar **"Perlu tindakan"**, misalnya SP menunggu persetujuan, rapor yang belum dibuat, sesi yang belum diabsen, atau dokumen yang belum dicek. Setiap butir bisa diklik dan langsung membuka halaman kerjanya.
- **Pimpinan/admin** juga melihat jumlah siswa, angkatan berjalan, kehadiran 7 hari, siswa siap seleksi, corong seleksi, dan siswa yang perlu perhatian.
- **Guru** melihat jadwal hari ini dengan tombol Absen, serta kelas yang diampu.
- **Pembimbing asrama** melihat penghuni, kegiatan asrama hari ini, dan catatan disiplin terbaru.
- **Siswa** melihat ujian yang bisa dikerjakan, jadwal hari ini, kehadiran, poin disiplin, progres kesiapan, dan rapor terakhir.

### 4.2 Akademik

| Menu                   | Fungsi                                                                                                                                     |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| **Program & Angkatan** | Program pelatihan (IM Japan aktif; Caregiver dan Tokutei Ginou masih draf) dan angkatan bernomor dengan tanggal mulai dan rencana selesai. |
| **Kelas & Jadwal**     | Kelas per angkatan (pagi/siang/penuh) dengan guru wali. Jadwal dibuat dari template mingguan, jadi sesi beberapa minggu muncul sekaligus.  |
| **Kurikulum & Materi** | Bab 0 (huruf kana) dan bab 1–35: kosakata, pola kalimat, percakapan, target kemampuan, dan tanda bab yang penting untuk seleksi.           |
| **Absensi**            | Guru mengabsen satu kelas dari HP dalam kurang dari satu menit (hadir, terlambat, izin, sakit, alpa). Jam belajar siswa dihitung otomatis. |

### 4.3 Siswa

| Menu              | Fungsi                                                                                                                                                          |
| ----------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Data Siswa**    | Profil lengkap: angkatan (termasuk riwayat mengulang), wali, persetujuan, status perjalanan, kebugaran, disiplin, kesiapan, dan seleksi. Bisa impor dari Excel. |
| **Dokumen & MCU** | Daftar periksa dokumen seleksi (KTP, KK, akta, ijazah, AK1, akun SIAPkerja, izin orang tua, dan lain-lain) serta status pra-MCU/MCU. Hasil lab tidak disimpan.  |

### 4.4 Penilaian

| Menu                 | Fungsi                                                                                                                                                                                                                                          |
| -------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Bank Soal**        | Kumpulan soal kana, kosakata, tata bahasa, membaca, menyimak, matematika, dan pengetahuan program, lengkap dengan furigana, gambar, dan audio.                                                                                                  |
| **Ujian & Tryout**   | Satu tempat untuk kuis bab, tryout IM Japan, simulasi matematika, dan contoh JFT-Basic/JLPT. Bisa dikerjakan di HP/PC (waktu berjalan, jawaban tersimpan otomatis, nilai langsung keluar) atau dicetak di kertas lalu guru memasukkan nilainya. |
| **Kebugaran (FMD)**  | Input hasil lari 2,4 km, push-up, sit-up, tinggi, dan berat untuk satu kelas sekaligus. Setiap siswa punya grafik tren dengan garis target.                                                                                                     |
| **Wawancara Tiruan** | Guru menilai wawancara dengan rubrik (penampilan, sikap, komunikasi, motivasi, rencana wirausaha, pengetahuan program), nilai 1–5, dan umpan balik tertulis.                                                                                    |

### 4.5 Pembinaan

| Menu                   | Fungsi                                                                                                                                                                                                                               |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Poin Disiplin & SP** | Setiap siswa mulai dengan 30 poin. Pelanggaran mengurangi, prestasi menambah. Saat poin turun ke 20 (SP1) atau 10 (SP2), LMS mengusulkan surat peringatan; pimpinan menyetujui atau menolak, lalu surat bisa dicetak.                |
| **Rapor Bulanan**      | Rapor dibuat otomatis dari absensi, nilai, kebugaran, dan disiplin bulan itu. Guru menambah catatan, pimpinan memfinalkan, lalu rapor dikirim ke wali lewat tombol "Kirim via WhatsApp". Wali membuka rapor dari tautan tanpa login. |

### 4.6 Seleksi & Alumni

| Menu                    | Fungsi                                                                                                                                                                                                                             |
| ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Kesiapan Seleksi**    | Lampu hijau/kuning/merah untuk 8 butir: simulasi matematika, tes fisik, tryout bahasa, wawancara tiruan, kehadiran, poin disiplin, dokumen, dan pra-MCU. Guru atau pimpinan memutuskan rekomendasi dengan alasan.                  |
| **Pelacak Seleksi**     | Jadwal rekrutmen resmi dan hasil per siswa untuk 8 tahap seleksi (administrasi, matematika, pemeriksaan fisik, ketahanan fisik, wawancara, MCU, tes bahasa, paspor). Corong per angkatan menunjukkan berapa yang lolos tiap tahap. |
| **Perjalanan & Alumni** | Tonggak setelah lolos seleksi sampai alumni, termasuk sertifikat bahasa (JFT-Basic, JLPT).                                                                                                                                         |

### 4.7 Pengaturan (pimpinan dan admin)

| Menu                   | Fungsi                                                                                                                                                                                                                                                                              |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Lembaga & Rule Set** | Profil lembaga untuk kop rapor dan surat SP. **Rule set** = kumpulan aturan seleksi (batas waktu lari, jumlah benar matematika, usia, ambang SP, kehadiran minimal, dokumen wajib). Bila aturan IM Japan berubah, buat versi baru lalu aktifkan; semua indikator ikut menyesuaikan. |
| **Pengguna**           | Membuat akun staf dengan password sementara, mengubah peran, me-reset password, dan menonaktifkan akun (misalnya guru yang keluar). Akun tidak pernah dihapus agar riwayat tetap utuh.                                                                                              |
| **Log Audit**          | Catatan siapa membuka data sensitif siswa, siapa memutuskan apa (misalnya menyetujui SP atau rekomendasi), dan siapa mengubah data. Hanya untuk pimpinan dan penanggung jawab data yang ditunjuk.                                                                                   |

### 4.8 Segera Hadir

Menu ini adalah peta jalan. Fiturnya belum aktif dan akan dibangun bertahap:

- **Integrasi CRM**: siswa otomatis masuk LMS dari CRM pendaftaran.
- **Status pembayaran** dari CRM.
- **Notifikasi WhatsApp otomatis** untuk rapor, SP, dan hasil tryout.
- **Simulator JFT-Basic & JLPT** lengkap.
- **Aplikasi offline (PWA)** yang bisa dipasang di HP.
- **Portal alumni**.
- **Latihan pengucapan dengan AI** yang selalu ditinjau guru.

---

## 5. Contoh pemakaian sehari-hari

**Pagi di kelas (guru).** Guru membuka LMS di HP. Dasbor menampilkan jadwal hari ini; ia menekan **Absen**, menandai siswa yang tidak hadir, lalu menandai bab yang diajarkan. Rekap kehadiran dan jam belajar langsung terbarui; tidak ada lagi rekap di akhir bulan.

**Tryout bab 1–12 (guru dan siswa).** Guru membuka tryout untuk satu kelas. Siswa login dengan NIS di HP masing-masing dan mengerjakan. Waktu dihitung server, jawaban tersimpan otomatis setiap kali dipilih, dan nilai keluar begitu selesai. Siswa yang tidak membawa HP mengerjakan versi cetak; guru memasukkan jumlah benarnya.

**Tes lari mingguan (guru FMD).** Guru memasukkan waktu lari 20 siswa di satu tabel. Grafik tiap siswa langsung menunjukkan apakah ia sudah di bawah target 12 menit.

**Pelanggaran di asrama (pembimbing asrama dan pimpinan).** Pembimbing mencatat pelanggaran. Poin siswa turun ke 20, LMS otomatis mengusulkan SP1. Usulan muncul di dasbor pimpinan; pimpinan menyetujui, lalu surat dicetak dengan kop lembaga.

**Akhir bulan (guru wali dan pimpinan).** Draf rapor kelas dibuat dari data yang sudah ada. Guru wali menambah catatan, pimpinan memfinalkan, lalu menekan **Kirim via WhatsApp**. Wali membuka rapor dari tautan tanpa login, dan LMS mencatat kapan rapor dibuka.

**Musim rekrutmen (pimpinan).** Halaman Kesiapan menunjukkan siswa yang semua butirnya hijau. Pimpinan merekomendasikan mereka, mendaftarkan ke jadwal rekrutmen, lalu mencatat hasil tiap tahap. Corong menunjukkan berapa yang tersisa di setiap tahap.

**Syarat IM Japan berubah (admin).** Misalnya batas lari menjadi 11 menit 30 detik. Admin membuka **Lembaga & Rule Set**, menyalin aturan tahun ini menjadi versi baru, mengubah batasnya, lalu mengaktifkan. Grafik, indikator kesiapan, dan dasbor langsung memakai batas baru; rapor yang sudah final tidak berubah.

**Guru baru masuk atau keluar (admin).** Admin membuat akun di **Pengguna**; password sementara tampil sekali untuk diberikan ke guru tersebut. Saat guru keluar, akunnya dinonaktifkan dengan alasan, dan ia otomatis keluar dari semua perangkat.

---

## 6. Data dan privasi, dalam bahasa sederhana

- **Tidak ada pendaftaran terbuka.** Semua akun dibuat oleh admin.
- **Setiap peran hanya melihat yang perlu.** Guru tidak melihat dokumen pribadi; siswa hanya melihat datanya sendiri; wali hanya melihat rapor dari tautan khusus yang kedaluwarsa setelah 90 hari.
- **Data kesehatan** yang disimpan hanya statusnya (misalnya "pra-MCU sudah"), bukan hasil laboratorium.
- **Berkas dokumen** disimpan di tempat yang tidak bisa diakses langsung dari internet.
- **Setiap akses dan keputusan penting tercatat** di log audit.
- **Siswa di bawah 18 tahun** membutuhkan persetujuan wali sebelum akunnya aktif.
- **Data di versi demo adalah data contoh**, bukan data siswa asli, dan bisa dibuat ulang kapan saja.

---

## 7. Pertanyaan yang sering diajukan

**Apakah harus memasang aplikasi di HP?**
Tidak. Cukup buka alamat LMS di browser. Aplikasi yang bisa dipasang (PWA) ada di rencana berikutnya.

**Bagaimana kalau internet putus saat ujian?**
Jawaban yang sudah tersimpan sebelum koneksi putus tidak hilang. Setelah tersambung lagi, siswa menekan **Lanjutkan** dan meneruskan selama waktunya belum habis. Waktu tetap berjalan selama koneksi putus.

**Siapa yang menentukan siswa siap seleksi?**
LMS hanya memberi indikator. Keputusan rekomendasi tetap diambil guru atau pimpinan, dengan alasan yang tercatat.

**Bisakah aturan seleksi diubah tanpa programmer?**
Bisa. Admin atau pimpinan mengubahnya di **Lembaga & Rule Set**.

**Bagaimana jika siswa lupa password?**
Admin me-reset password di **Pengguna** atau di profil siswa; password baru tampil sekali untuk diberikan ke siswa.

**Apakah data bisa terhapus tidak sengaja?**
Akun tidak pernah dihapus, hanya dinonaktifkan. Rapor final dikunci. Panduan pemasangan server sudah mencakup backup harian database dan berkas.

**Apakah materi Minna no Nihongo ada di dalamnya?**
Tidak. Konten contoh dibuat sendiri. Materi resmi LPK (misalnya Tekisuto) baru dimasukkan di Fase 2 dengan izin.

---

## 8. Daftar istilah

| Istilah             | Arti                                                                                                   |
| ------------------- | ------------------------------------------------------------------------------------------------------ |
| **IM Japan**        | Program magang ke Jepang yang menjadi tujuan utama siswa LPK Saitama                                   |
| **Angkatan**        | Kelompok siswa yang mulai belajar bersamaan, diberi nomor (mis. 141)                                   |
| **NIS**             | Nomor induk siswa, dipakai sebagai username login siswa                                                |
| **FMD**             | Fisik-Mental-Disiplin: latihan non-bahasa untuk seleksi (fisik, simulasi matematika, wawancara tiruan) |
| **Jisshujikan**     | Jam belajar mandiri, biasanya di asrama                                                                |
| **Kaiwa**           | Latihan percakapan bahasa Jepang                                                                       |
| **Tryout**          | Ujian latihan yang meniru tes seleksi                                                                  |
| **SP**              | Surat peringatan (SP1, SP2, SP3) bila poin disiplin turun ke ambang tertentu                           |
| **Rule set**        | Kumpulan aturan dan batas seleksi yang berlaku untuk satu program pada periode tertentu                |
| **Pra-MCU / MCU**   | Pemeriksaan kesehatan awal / resmi                                                                     |
| **CoE**             | _Certificate of Eligibility_, dokumen izin tinggal dari Jepang sebelum berangkat                       |
| **JFT-Basic, JLPT** | Tes kemampuan bahasa Jepang                                                                            |
| **Log audit**       | Catatan siapa melakukan apa terhadap data siswa                                                        |

---

Untuk mencoba aplikasinya sendiri, lihat [07-panduan-menjalankan.md](07-panduan-menjalankan.md). Untuk rincian teknis, lihat [08-teknologi.md](08-teknologi.md).
