# Gerbang Seleksi IM Japan Menentukan Bentuk LMS Saitama

_Laporan riset awal per 8 Desember 2026, disusun sambil menunggu konsep final dan kurikulum resmi dari LPK Saitama. Pembaca utama: pengembang LMS. Laporan ini juga bisa dibagikan ke manajemen LPK._

LMS LPK Saitama sebaiknya dibangun sebagai **sistem kesiapan seleksi**, bukan sekadar tempat menaruh materi. Setiap modul intinya meniru gerbang gugur resmi program magang IM Japan: matematika dasar 50 soal dalam 30 menit dengan minimal 35 benar; lari 2,4 km dalam 12 menit atau kurang, 35 push-up, dan 25 sit-up; wawancara; MCU; serta tes bahasa Jepang berisi kana dan bab 1–12 buku IM Japan. LMS juga harus mengikuti ritme mingguan yang dipublikasikan LPK sendiri, yaitu empat hari kelas bahasa, hari Jumat untuk FMD (fisik, mental, disiplin), dan laporan bulanan ke orang tua. Dari sisi teknis, pilihan paling masuk akal adalah modul Laravel yang berjalan di samping CRM Laravel 12 yang sudah ada, dan mulai bekerja tepat ketika siswa dimasukkan ke sebuah angkatan. Produk SaaS untuk LPK yang ada di pasar menggandakan pipeline yang sudah dimiliki CRM, sementara Moodle unggul di kuis tetapi tidak mengenal angkatan, poin disiplin, atau catatan kebugaran. Taruhannya naik pada **1 April 2027**, saat 育成就労 (_Ikusei Shūrō_) menggantikan magang teknis. Sejak tanggal itu, lulus tes A1 (JFT-Basic A1 atau JLPT N5) atau kursus setara minimal 100 jam menjadi syarat sebelum mulai bekerja. Karena itu LMS harus menyimpan jam belajar, skor tryout, dan sertifikat sebagai bukti, tidak hanya nilai kelas. MVP cukup mendigitalkan apa yang sudah terjadi setiap minggu: absensi, kuis bab, simulasi hari Jumat, poin disiplin, rapor PDF, dan pelacak seleksi. Simulator JFT/JLPT dengan audio, SRS, latihan pengucapan, dan modul alumni masuk fase berikutnya. Tiga risiko perlu dikunci sejak desain. Pertama, hasil MCU dan data kebugaran tergolong data pribadi spesifik menurut UU PDP dan PP 33/2026, yang mulai berlaku 16 Januari 2027. Kedua, buku Minna no Nihongo tidak boleh didigitalkan tanpa lisensi. Ketiga, angka ambang seleksi berbeda-beda antarsumber, sehingga harus disimpan sebagai data yang bisa diubah admin. Semua fakta tentang LPK Saitama di laporan ini berasal dari kanal milik LPK sendiri dan belum diverifikasi pihak ketiga.

## IM Japan menyaring kandidat lewat delapan gerbang gugur

IM Japan adalah **公益財団法人 国際人材育成機構** (_Kōeki Zaidan Hōjin Kokusai Jinzai Ikusei Kikō_, International Manpower Development Organization, Japan), yayasan kepentingan umum di Tokyo yang berdiri pada **1991**. IM Japan menyebut dirinya 監理団体 (_kanri dantai_, organisasi pengawas pemagangan) terbesar di Jepang ([IM Japan](https://www.imm.or.jp/)). Namanya mirip dengan JITCO (公益財団法人 国際人材協力機構), tetapi keduanya lembaga yang berbeda dan sertifikatnya pun terpisah, jadi LMS dan materi jangan mencampurkan keduanya. Kerja sama G-to-G dengan Kemnaker berawal dari perjanjian Desember 1992 dan pemberangkatan pertama pada Mei 1993. Kerja sama ini diperbarui lewat MoU 3 Mei 2023, yang menurut IM Japan membuat biaya MCU, paspor, dan visa praktis gratis bagi peserta ([IM Japan, Mei 2023](https://imm.or.jp/cms/jp_news/20230509topic2/)).

Di Indonesia, program dijalankan oleh Ditjen Binalavotas Kemnaker. Calon peserta mendaftar di portal resmi **imjapan.id** memakai e-KTP, dan NIK-nya divalidasi ke DUKCAPIL. Panitia Daerah (Disnaker) dan Tim Pusat lalu memverifikasi berkas. Pelatihan berlangsung di BLK daerah untuk Tahap I dan di BBPVP/CEVEST Bekasi untuk Tahap II ([imjapan.id, alur](https://www.imjapan.id/index.php/home/alur_pemagangan)). Di Jepang, IM Japan mengoperasikan 15 kantor cabang dengan sekitar 250 staf pendamping dan sekitar 70 penerjemah bahasa ibu peserta ([IM Japan, 入国後の支援](https://www.imm.or.jp/program/after.html)).

Corong seleksinya sangat sempit. Penghitung di imjapan.id pada Desember 2026 menunjukkan **38.862 kandidat terdaftar dan 1.446 lulus seleksi**. Artinya sekitar 3,7% lolos, dengan catatan bahwa portal tidak menjelaskan apakah kedua angka itu mencakup periode yang sama ([imjapan.id](https://www.imjapan.id/index.php/home)). Kemnaker mencatat kebutuhan tahun 2025 sebanyak 2.500 orang, dengan realisasi 1.156 orang hingga Juni 2025. Perusahaan penerimanya sekitar 1.500, separuhnya di sektor produksi dan 45% di konstruksi ([Kemnaker, sosialisasi Juli 2025](https://dpmptsptk.tobakab.go.id/wp-content/uploads/sites/95/2025/07/Pemagangan_IM-Japan_sosialisasi-Toba.pdf)).

Syarat dasarnya ketat, dan sebagian besar bisa dicek sebelum siswa mengeluarkan biaya besar:

- **Pria.**
- Usia saat tes: 18–26 tahun untuk lulusan SMK Teknis, atau 18 tahun 6 bulan–26 tahun untuk lulusan SMA.
- Tinggi minimal **158 cm** dan berat minimal **50 kg**.
- Tidak buta warna dan tidak memakai kacamata atau lensa kontak.
- Tidak bertato atau bertindik, termasuk bekasnya.
- Belum pernah ikut magang ke Jepang.
- Lulusan non-teknis wajib punya sertifikat pelatihan minimal **160 JP** (jam pelajaran) atau pengalaman kerja teknis enam bulan.

Sumber: ([imjapan.id, syarat khusus](https://www.imjapan.id/index.php/home/syarat_khusus); [BPVP Padang 2026](https://bpvppadang.kemnaker.go.id/pengumuman/pendaftaran-pemagangan-im-japan-2026/)). BPVP Padang juga meminta pendaftar tidak memakai perantara. Karena itu posisi LPK yang sehat adalah lembaga pelatihan dan pendampingan, bukan jalur penempatan.

Seleksi memakai **sistem gugur** dengan urutan di tabel berikut. Kolom terakhir menunjukkan apa yang bisa dilatih dan dilacak LMS pada setiap tahap.

| No. | Tahap                           | Isi dan ambang yang dipublikasikan                                                                                                                                                              | Peran LMS                                       |
| --- | ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| 1   | Administrasi                    | KTP, KK, akta lahir, ijazah, Kartu Kuning (AK1), akun SIAPkerja, izin orang tua/wali/istri, surat pernyataan bermeterai, foto; NIK divalidasi ke DUKCAPIL                                       | Checklist dokumen dan status verifikasi         |
| 2   | Matematika dasar                | **50 soal, 30 menit, lulus minimal 35 benar** (70%). Slide Kemnaker 2025 menamai tahap ini "Tes Matematika Dasar dan Kosa Kata", dengan kisi-kisi kosakata dibagikan saat pendaftaran           | Simulasi berwaktu setiap minggu                 |
| 3   | Pemeriksaan fisik (kesamaptaan) | Proporsi tubuh, mata, gigi, "estetika tubuh"; tidak ada tato, tindik, atau bekasnya, patah tulang lama, buta warna, maupun kaki berbentuk O/X                                                   | Status pra-MCU saja, bukan rekam medis          |
| 4   | Ketahanan fisik                 | Pria: **lari 2,4 km dalam ≤12 menit, 35 push-up, 25 sit-up**. Wanita: 1,5 km dalam ≤11 menit, 20 push-up, 15 sit-up                                                                             | Catatan kebugaran dan grafik tren               |
| 5   | Wawancara oleh IM Japan         | Penampilan, sikap, komunikasi, motivasi kerja, **rencana wirausaha** setelah magang, pengetahuan umum, dan pemahaman program                                                                    | Rubrik wawancara tiruan dan bank materi program |
| 6   | MCU lengkap                     | Darah, urine, rontgen dada, narkoba, fungsi ginjal dan hati, hepatitis, HIV, EKG; hanya yang dinyatakan "Fit to Work" yang lolos                                                                | Status dan jadwal saja                          |
| 7   | Tes bahasa Jepang               | Dilakukan setelah sekitar 2 bulan belajar mandiri; materinya hiragana, katakana, kosakata, dan tata bahasa **bab 1–12 buku IM Japan**; boleh mengulang 2 kali; nilai lulus tidak dipublikasikan | Tryout bab 1–12 dan pencatatan setiap percobaan |
| 8   | Paspor                          | Paspor 48 halaman dengan surat rekomendasi Kemnaker                                                                                                                                             | Checklist                                       |

Sumber tabel: ([imjapan.id, program](https://www.imjapan.id/index.php/home/program_magang); [imjapan.id, alur](https://www.imjapan.id/index.php/home/alur_pemagangan); [BPVP Padang 2026](https://bpvppadang.kemnaker.go.id/pengumuman/pendaftaran-pemagangan-im-japan-2026/); [Kemnaker 2025](https://dpmptsptk.tobakab.go.id/wp-content/uploads/sites/95/2025/07/Pemagangan_IM-Japan_sosialisasi-Toba.pdf)).

Setelah kandidat lulus seleksi, pelatihan diambil alih pemerintah dalam tiga tahap:

- **Pendalaman Materi** selama 9 hari di daerah.
- **Tahap I** selama 2 bulan 10 hari di BLK daerah. Akomodasi dan konsumsi ditanggung peserta, dan evaluasi mingguannya bersifat gugur.
- **Tahap II** berasrama di Bekasi dan didanai pusat. Tahap ini menentukan terbitnya CoE (_Certificate of Eligibility_, dokumen dasar visa).

Total pelatihan sekitar 5 bulan 20 hari ([BPVP Padang 2026](https://bpvppadang.kemnaker.go.id/pengumuman/pendaftaran-pemagangan-im-japan-2026/); [imjapan.id, alur](https://www.imjapan.id/index.php/home/alur_pemagangan)). Target bahasanya setara **JLPT N5**. Kemnaker menyebut pelatihan bahasa Jepang mengikuti standar N5 ([Kemnaker, Nov 2024](https://kemnaker.go.id/news/detail/menaker-lepas-750-peserta-pemagangan-ke-jepang)). Lowongan guru IM Japan menggambarkan level kandidat reguler sebagai 初級前半 (_shokyū zenhan_, paruh awal tingkat dasar), setara N5. Lowongan yang sama menyebut sekitar **800 kandidat** belajar di sekolah IM Japan di Indonesia pada satu waktu, diajar sekitar 40 guru Indonesia dan 7 guru Jepang ([JICA PARTNER](https://partner.jica.go.jp/Recruit/Detail/48882)).

Fakta program di Jepang juga perlu masuk LMS, karena wawancara menguji pemahaman program dan rencana wirausaha peserta. Fakta itu antara lain:

- Masa magang 3 tahun, bisa diperpanjang menjadi 5 tahun.
- Bulan pertama di Training Center IM Japan dengan uang saku ¥80.000.
- Uang saku bulanan minimum ¥100.000–120.000.
- Subsidi sebelum berangkat ¥100.000.
- Dana Usaha Mandiri ¥500.000–900.000 saat program selesai.

Sumber: ([imjapan.id, tunjangan](https://www.imjapan.id/index.php/home/tunjangan)). Satu bank materi "pengetahuan program" yang diperbarui admin lebih aman daripada jawaban hafalan yang bisa usang.

Implikasi terpentingnya: tugas LPK selesai di tahap seleksi atau sesaat sesudahnya, dan nilai jualnya diukur dari berapa banyak siswa yang lolos gerbang 2, 4, 5, dan 7. LPK Saitama menyebut bahwa tes bahasa seleksi mencakup bab 1–12 dan diadakan sehari setelah MCU ([LPK Saitama, profil](https://www.lpksaitama.com/p/profile-lpk.html)). Ini berbeda dari jadwal resmi yang memberi jeda belajar mandiri sekitar dua bulan, tetapi sejalan dengan aturan resmi yang membolehkan kandidat yang sudah siap mengikuti tes lebih awal, sebelum atau sesudah wawancara ([imjapan.id, program](https://www.imjapan.id/index.php/home/program_magang)). Di sinilah LPK menambah nilai: siswa sudah menuntaskan bab 1–12 sebelum seleksi, sehingga tidak perlu menunggu lagi.

## Mulai 1 April 2027, lulus A1 menjadi syarat hukum

Pemerintah Jepang menetapkan bahwa 育成就労 (_Ikusei Shūrō_, "kerja untuk pengembangan keterampilan") **mulai berlaku 1 April 2027**, menggantikan 技能実習 (_Ginō Jisshū_, magang teknis atau TITP). Tujuannya membentuk pekerja setara 特定技能1号 (_Tokutei Ginō 1-gō_, pekerja berketerampilan spesifik tingkat 1) dalam tiga tahun. Setiap pekerja punya 育成就労計画 (rencana pengembangan) yang memuat target keterampilan dan **kemampuan bahasa Jepang**. Rencana ini disertifikasi oleh 外国人育成就労機構, lembaga penerus OTIT. Pekerja juga boleh melakukan 転籍 (_tenseki_, pindah perusahaan atas kemauan sendiri) dengan syarat tertentu ([育成就労制度の概要, MEXT](https://www.mext.go.jp/content/20260819-mxt_nihongo01_000051624_2.pdf)). Bagi LMS, perubahan terbesar ada di tangga bahasa: yang dulu sekadar target kelas kini menjadi syarat yang harus dibuktikan.

| Titik waktu                                   | Level umum (日本語教育の参照枠 / CEFR)                                                                 | Bukti yang disebut dokumen resmi                                                                               |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------- |
| Sebelum mulai bekerja                         | **A1**                                                                                                 | Lulus tes A1 (**JFT-Basic, JLPT N5**, dan sejenisnya) _atau_ mengikuti kursus "A1相当講習" minimal **100 jam** |
| Tes akhir tahun pertama                       | A1                                                                                                     | Tes A1; gagal tidak menghentikan 育成就労                                                                      |
| Pindah perusahaan (転籍)                      | **A2.1** (ditetapkan per sektor, di rentang A1–A2.2), ditambah 技能検定基礎級 (tes keterampilan dasar) | JFT-Basic A2.1                                                                                                 |
| Akhir 育成就労 / masuk 特定技能1号            | **A2.2**, ditambah 技能検定3級 atau tes 特定技能1号                                                    | JFT-Basic A2.2 atau JLPT N4                                                                                    |
| 特定技能2号                                   | B1                                                                                                     | JLPT N3 dan sejenisnya                                                                                         |
| Pengecualian 介護 (_kaigo_, perawatan lansia) | **A2.2 sebelum mulai bekerja**                                                                         | Ditambah tes evaluasi khusus kaigo                                                                             |

Sumber: ([MHLW, ringkasan bahasa Jepang 育成就労](https://www.mhlw.go.jp/content/11800000/001758853.pdf); [MHLW, kebijakan per sektor](https://www.mhlw.go.jp/content/11800000/001759542.pdf); [MHLW, sektor kaigo](https://www.mhlw.go.jp/content/001691384.pdf)).

Ada satu detail di dokumen yang sama yang dampak komersialnya besar. Pelatihan setelah tiba di Jepang (入国後講習, _nyūkokugo kōshū_) wajib minimal **320 jam bagi yang belum lulus tes A1**, tetapi cukup **220 jam bagi yang sudah lulus** ([MHLW 001758853](https://www.mhlw.go.jp/content/11800000/001758853.pdf)). Syarat kursus A1 yang bisa menggantikan tes juga ketat:

- Durasi minimal 100 jam di jalur "kerja" sebuah 認定日本語教育機関 (_nintei nihongo kyōiku kikan_, lembaga pendidikan bahasa Jepang tersertifikasi).
- Selama masa transisi sekitar lima tahun, kursus juga sah bila diajar 登録日本語教員 (_tōroku nihongo kyōin_, guru bahasa Jepang terdaftar) dengan maksimal 20 peserta per kelas.
- Kelas daring hanya sah bila berlangsung sinkron dan dua arah.

Sumber: ([MHLW 001758853](https://www.mhlw.go.jp/content/11800000/001758853.pdf)). Kesimpulan saya: kelas LPK Saitama hampir pasti tidak dihitung sebagai kursus A1, kecuali LPK bermitra dengan guru atau lembaga seperti itu. Jalan paling kokoh adalah membawa siswa ke **sertifikat JFT-Basic A1 atau JLPT N5 sebelum berangkat**. Kandidat yang sudah bersertifikat menghemat 100 jam pelatihan bagi perusahaan Jepang, sehingga IM Japan maupun LPK punya alasan kuat untuk mendorongnya.

Status Indonesia sendiri belum jelas. IM Japan dan Kemnaker menandatangani perjanjian dasar pada **22 Oktober 2026** dan perjanjian pelaksanaan pada **25 November 2026**. Keduanya sepakat membangun sistem pengiriman kandidat unggul dan memperkuat pendidikan bahasa Jepang, tetapi tidak menyebut angka, level, maupun sektor ([IM Japan, 1 Des 2026](https://www.imm.or.jp/cms/jp_news/20261201intl01/)). Di tingkat antarpemerintah, per 9 November 2026 Indonesia **belum menandatangani MOC 育成就労** dan baru masuk daftar sementara lembaga pengirim ([外国人雇用新聞](https://www.gaikokujin-press.com/archives/3529)).

Aturan transisinya memberi beberapa celah ([MEXT](https://www.mext.go.jp/content/20260819-mxt_nihongo01_000051624_2.pdf)):

- Peserta 1号 yang masih dalam masa pelatihan per 1 April 2027 tetap boleh naik ke 2号.
- Rencana magang yang diajukan sebelum 1 April 2027, dengan jadwal mulai dalam 3 bulan setelahnya, masih boleh masuk sesudah tanggal itu.
- Tidak ada perpindahan langsung dari TITP ke 育成就労.

Artinya, angkatan yang dilatih antara akhir 2026 dan 2027 bisa berangkat di bawah salah satu dari dua sistem. Selama masa transisi, LMS perlu menyimpan istilah dari keduanya: _kenshūsei_/_ginō jisshūsei_ dan _ikusei shūrō_.

Dua hal lain masih belum pasti. Pertama, sistem baru membatasi biaya lembaga pengirim sebesar dua bulan upah ([Prefektur Fukuoka](https://www.pref.fukuoka.lg.jp/uploaded/life/833056_62996830_misc.pdf)), tetapi belum jelas apakah batas ini juga berlaku untuk biaya LPK mitra. Kedua, ada wacana memindahkan urusan pemagangan luar negeri dari Kemnaker ke KP2MI, yang belum diputuskan ([Antara, Okt 2026](https://www.antaranews.com/berita/5767193/ap2ln-dorong-kualitas-pemagangan-jelang-perubahan-sistem-di-jepang)).

Dua tes yang diakui untuk A1 punya mekanik yang sangat berbeda. Simulator di LMS harus meniru masing-masing secara terpisah.

| Aspek                 | JFT-Basic                                                                                                                                                                             | JLPT N5                                                                                                      | JLPT N4                                              |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------- |
| Format                | CBT di pusat tes Prometric, sekitar 60 menit, 4 bagian masing-masing sekitar 12 soal (文字と語彙 huruf dan kosakata, 会話と表現 percakapan dan ungkapan, 聴解 menyimak, 読解 membaca) | Kertas dengan lembar jawaban, 3 blok: kosakata 20 menit, tata bahasa dan membaca 40 menit, menyimak 30 menit | Kertas, 3 blok: 25, 55, dan 35 menit                 |
| Skor dan ambang       | Skala 10–250. Sejak Agustus 2026: **A1 = 145–174, A2.1 = 175–199, A2.2 = 200–250**                                                                                                    | Lulus **80 dari 180**, dengan nilai minimum per bagian 38 dari 120 dan 19 dari 60                            | Lulus **90 dari 180**, nilai minimum per bagian sama |
| Jadwal di Indonesia   | Kira-kira sebulan sekali; jeda minimal 45 hari antar-percobaan; tidak boleh ikut lagi setelah skor ≥200                                                                               | Juli dan Desember (tahun 2026: 5 Juli dan 6 Desember)                                                        | Sama dengan N5                                       |
| Yang perlu ditiru LMS | Satu timer untuk seluruh tes, tidak bisa kembali ke bagian sebelumnya, soal menyimak terkunci setelah lewat, instruksi tersedia dalam bahasa Indonesia, hasil langsung keluar         | Audio diputar sekali, skor total dan skor per bagian                                                         | Sama dengan N5                                       |

Sumber: ([JF, struktur JFT-Basic](https://www.jpf.go.jp/jft-basic/about/index.html); [JF, brosur Agustus 2026](https://www.jpf.go.jp/jft-basic/report/pdf/JFT-Basic_Brochure202608.pdf); [JLPT, bagian tes](https://www.jlpt.jp/e/guideline/testsections.html); [JLPT, skor](https://www.jlpt.jp/e/guideline/results.html); [Kedubes Jepang di Inggris, JLPT Desember 2026](https://www.uk.emb-japan.go.jp/JAPANUKEvent/event/2026/202612/06-JF-JLPT-December2026.html)).

Situs jlpt.jp sedang dalam pemeliharaan pada tanggal riset, sehingga angka JLPT di atas perlu dicek ulang. Kedua tes memakai skor terskala hasil _equating_, jadi LMS hanya bisa memberi skor perkiraan. JFT-Basic yang diadakan bulanan lebih praktis untuk mengejar jadwal keberangkatan dibanding JLPT yang hanya dua kali setahun. Kementerian Luar Negeri Jepang juga sedang mempertimbangkan JLPT berbasis komputer dan level B1 untuk JFT-Basic ([Jiji Press, 25 Nov 2026](https://www.jiji.com/jc/article?k=2026112500715&g=soc)). Tes lain seperti NAT-TEST atau J.TEST diterima JASSO sebagai bukti A1 untuk pendaftaran sekolah bahasa ([JASSO](https://www.jasso.go.jp/ryugaku/jlec/tjlec/enrollment/__icsFiles/afieldfile/2026/08/20/japaneselanguageproficiency.pdf)), tetapi belum terkonfirmasi diterima untuk 育成就労. LMS sebaiknya tidak menampilkan tes-tes itu sebagai syarat visa.

## LPK Saitama menjual empat bulan persiapan seleksi, menurut kanalnya sendiri

Hanya satu "LPK Saitama" yang relevan: **LPK Saitama Magelang, "Spesialis IM Japan"**, di Mertoyudan, Kabupaten Magelang. Lembaga ini mendeskripsikan usahanya sebagai persiapan magang ke Jepang lewat jalur resmi IM Japan–Kemnaker ([lpksaitama.com](https://www.lpksaitama.com/); [profil](https://www.lpksaitama.com/p/profile-lpk.html)). Badan usahanya tercatat sebagai **PT Saitama Juara Mendunia** dengan 1–50 karyawan ([Dealls](https://dealls.com/karir/pt-saitama-juara-mendunia)). Pendirinya, **Alfadlol M.NLP ("Pak Alfa")**, adalah alumni magang IM Japan tahun 2007–2010.

Menurut lini masa yang dipublikasikan LPK ([profil pendiri, Jul 2025](https://www.lpksaitama.com/2025/07/mengenal-founder-lpk-saitama-alfadlol.html)):

- 4 Juli 2013: akta pendirian.
- 2013: izin operasional dari kabupaten, diperbarui pada 2016.
- 30 Desember 2023: menjadi PT.
- 25 Juli 2024: terdaftar di OSS.

Nomor izin dan NIB tersebut belum saya cek ke OSS atau Kemnaker. Halaman publik LPK juga tidak mencantumkan nomor VIN, status akreditasi, atau izin penyelenggara pemagangan luar negeri. Ini sesuai dengan peran "LPK mitra" pelatihan dalam skema G-to-G, bukan sebagai lembaga pengirim (_sending organization_).

Beberapa klaim pemasaran perlu diperlakukan sebagai klaim:

- Pada **25 November 2026**, di acara penandatanganan perjanjian Kemnaker–IM Japan, LPK Saitama melaporkan menerima penghargaan **"LPK Mitra Terbaik 1 Program Magang IM Japan"** dari CEO IM Japan. Kriteria penilaian dan jumlah LPK mitra tidak disebutkan ([LPK Saitama, Nov 2026](https://www.lpksaitama.com/2026/11/acara-penghargaan-lpk-mitra-im-japan.html)).
- Situsnya menyebut tingkat kelolosan "hingga 90%" tanpa data pendukung ([profil](https://www.lpksaitama.com/p/profile-lpk.html)).
- Jumlah alumni disebut "lebih dari 1.800" pada Juli 2025 dan "lebih dari 2.100" pada November 2026 ([LPK Saitama, Nov 2026](https://www.lpksaitama.com/2026/11/lpk-jepang-magelang-terbaik-buat.html)).
- Lama pengalaman disebut 10, 13, atau 14 tahun di halaman yang berbeda.
- Kabar "16 siswa lolos seleksi IM Japan Karanganyar" tidak menyebut berapa siswa yang ikut seleksi ([LPK Saitama](https://www.lpksaitama.com/2026/11/16-siswa-lolos-seleksi-im-japan.html)).

Ini bukan tuduhan. Justru inilah alasan bisnis paling kuat untuk membangun LMS: data per gerbang seleksi akan mengubah klaim menjadi angka yang bisa dibuktikan.

Programnya bernama "Pendidikan Fokus IM Japan" dan berlangsung sekitar **4 bulan** ([halaman program](https://www.lpksaitama.com/p/program.html)). Isinya:

- Bahasa Jepang dari nol hingga **bab 35** buku yang disebut LPK "Nihongo no Tekisuto". Buku ini dibagi menjadi bab 1–13 (pemula), 14–25 (menengah), dan 26–35 (lanjut), dan diklaim setara N4.
- Matematika sesuai standar IM Japan.
- Latihan fisik, mental, dan disiplin.
- Simulasi wawancara: pengetahuan program, logika verbal, dan motivasi.

LPK menyatakan mengikuti "kurikulum standar IM Japan Ikusei Shuro" dan membagikan 5 modul berstandar IM Japan, kamus Goro Taniguchi, serta perlengkapan belajar. Judul resmi buku tersebut dan dasar klaim kurikulumnya belum bisa dipastikan. Ritme mingguan yang dipublikasikan pada Februari 2026 adalah sebagai berikut ([Proses Pembelajaran, Feb 2026](https://www.lpksaitama.com/2026/02/proses-pembelajaran-lpk-saitama.html)).

| Hari                       | Kegiatan                                                                                                                                                                                                                                                    |
| -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Selasa, Rabu, Kamis, Sabtu | Kelas bahasa Jepang, **1 bab per hari**, ditambah kelas _kaiwa_ (percakapan)                                                                                                                                                                                |
| Jumat                      | **Hari FMD**: simulasi matematika di pagi hari, latihan fisik (lari, sit-up, push-up), dan wawancara tiruan IM Japan setelah salat Jumat                                                                                                                    |
| Minggu, Senin              | Libur                                                                                                                                                                                                                                                       |
| Setiap hari belajar        | Sekitar 3 jam belajar. Kelas pagi atau siang ditetapkan setiap awal bulan. Ada _jisshujikan_ malam (kemungkinan dari 自習時間 _jishū jikan_, jam belajar mandiri) yang diawasi sensei. Ditambah PR, review, latihan menulis laporan, etika kelas, dan salam |

Dari ritme itu, saya memperkirakan total jam kelas bahasa sekitar **17 minggu × 4 sesi × ±3 jam ≈ 200 jam**, di luar jisshujikan. Angka ini cukup untuk A1. Sebagai pembanding, Irodori tingkat Starter (A1) dirancang untuk 80–100 jam ([Irodori FAQ](https://www.irodori.jpf.go.jp/en/faq.html)), dan Minna no Nihongo Shokyū I (25 bab) butuh sekitar 150 jam ([3A Network](https://plus.3anet.co.jp/mnc/touser_en/)). Klaim "setara N4" lebih ambisius. Irodori menyamakan level N4 dengan tamat Starter sampai Elementary 2, yaitu tiga buku yang masing-masing butuh 80–100 jam. Karena itu LMS sebaiknya mengukur level siswa dengan tryout standar, bukan dari nomor bab yang sudah dilewati.

Biaya yang dipublikasikan adalah **pendaftaran Rp250.000 dan biaya pelatihan Rp9.000.000**, dengan DP 50% (Rp4.500.000). Menurut situs, sisanya dibayar "pada bulan berikutnya". Menurut Lemon8, sisanya dicicil selama 4 bulan. Asrama bersifat opsional, khusus pria, dengan biaya **Rp400.000** (periode tagihannya tidak disebut). Semua pembayaran tidak dapat dikembalikan, dan cicilan tetap jatuh tempo meskipun siswa berhenti. Siswa yang belum lolos boleh **mengulang gratis sampai lolos** ([LPK Saitama, Jul 2025](https://www.lpksaitama.com/2025/07/mau-kerja-ke-jepang-daftar-lpk-saitama.html); [Lemon8](https://www.lemon8-app.com/@lpksaitamaofficial/7529948771304653313?region=id)).

Pendaftaran **angkatan baru dibuka setiap awal bulan**. Angkatan 140 dibuka pada 3 November 2026, disertai catatan bahwa pelatihan tidak menjamin kelulusan seleksi ([Angkatan 140](https://www.lpksaitama.com/2026/11/pembukaan-angkatan-baru-lpk-saitama.html)). Pendaftaran kelas Januari 2027 dibuka pada Desember 2026 ([Kelas Januari 2027](https://www.lpksaitama.com/2026/12/pendaftaran-lpk-saitama-kelas-januari.html)).

LPK juga mengumumkan beberapa janji dan aturan lain:

- Laporan perkembangan bulanan ke orang tua, try-out untuk seluruh materi, pendampingan ke lokasi seleksi, dan pelatihan kewirausahaan untuk alumni yang sudah pulang ([profil](https://www.lpksaitama.com/p/profile-lpk.html)).
- Pra-MCU wajib, dengan peringatan bahwa pengumuman seleksi bisa datang sekitar 5 hari sebelum tes ([LPK Saitama, Jul 2025](https://www.lpksaitama.com/2025/07/mau-kerja-ke-jepang-daftar-lpk-saitama.html)).
- Per Juli 2025, pendaftaran untuk perempuan "belum dibuka".

Dari fakta-fakta ini, ada enam implikasi langsung untuk model data:

1. **Angkatan** adalah entitas bernomor urut dengan jendela pendaftaran sendiri.
2. Dengan pendaftaran bulanan dan program 4 bulan, ada sekitar **empat angkatan yang berjalan bersamaan**.
3. Karena siswa boleh mengulang gratis, **data enrollment harus terpisah dari data siswa**. Satu siswa bisa tercatat di beberapa angkatan dengan riwayat yang utuh.
4. Kelas pagi/siang yang ditetapkan setiap bulan berarti perlu entitas **kelas per bulan** di bawah angkatan.
5. Jumlah alumni naik dari sekitar 1.800 menjadi sekitar 2.100 dalam kira-kira 16 bulan. Ini mengisyaratkan **sekitar 20–25 siswa baru per angkatan**, atau kurang dari sekitar 100 siswa aktif ditambah pengulang. Skalanya kecil dan tidak membutuhkan infrastruktur berat. (Ini taksiran kasar dari angka yang dilaporkan LPK sendiri.)
6. Ada landing page terpisah per kanal di ptsaitama.com, misalnya `lp/web-saitama` dan `lp/ig-saitama-01` ([halaman program](https://www.lpksaitama.com/p/program.html); [Instagram](https://www.instagram.com/lpksaitamaofficial/)). Artinya atribusi sumber lead sudah ada di sisi CRM, sehingga LMS cukup menerimanya tanpa membangun ulang.

## Sepuluh peran berbagi satu perjalanan siswa

LMS ini melayani tidak banyak orang, tetapi kebutuhan mereka sangat berbeda. Struktur staf LPK Saitama tidak dipublikasikan, jadi daftar peran di bawah adalah usulan. Daftar ini disusun dari program yang diiklankan LPK dan dari pembanding Honbu OS, aplikasi manajemen LPK/SO Jepang yang memisahkan peran Super Admin, LPK, Pengajar, SO, Finance, Siswa, dan Pendaftar, serta membatasi pengajar hanya pada angkatannya sendiri ([Honbu OS](https://konsinus.com/produk/honbu-os), klaim vendor). Permenaker 6/2024 memakai istilah "Instruktur" dan "Tenaga Pelatihan", dan mewajibkan profil LPK memuat daftar instruktur lengkap dengan CV dan sertifikat kompetensinya ([Permenaker 6/2024](https://peraturan.go.id/files/permenaker-no-6-tahun-2024.pdf)). Karena itu data pengajar layak disimpan sejak awal.

| Peran                        | Kebutuhan utama di LMS                                                                                      | Batas akses                                          |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------- | ---------------------------------------------------- |
| Pimpinan/direktur            | Dasbor per angkatan: tingkat lolos per gerbang, kehadiran, tren disiplin; menyetujui SP berat               | Semua data, plus log audit                           |
| Admin akademik               | Mengelola angkatan, kelas, jadwal, penugasan sensei, aturan ambang (_rule set_), rapor, dan pelacak seleksi | Semua siswa; data kesehatan hanya berupa status      |
| Sensei bahasa                | Absensi sesi, progres bab, kuis dan tryout, nilai _kaiwa_, catatan rapor                                    | Hanya kelas yang diampu                              |
| Pelatih FMD                  | Input tes fisik, simulasi matematika, rubrik wawancara                                                      | Kelas yang dilatih                                   |
| Pembimbing asrama            | Absensi jisshujikan dan asrama, pelanggaran, izin                                                           | Hanya penghuni asrama                                |
| Finance                      | Membaca status pembayaran dari CRM dan daftar "berhenti tetapi masih berutang"                              | Tidak bisa mengubah data akademik                    |
| Marketing/CS                 | Tetap bekerja di CRM; hanya menerima status capaian (lolos seleksi, berangkat) bila siswa mengizinkan       | Tidak punya akses ke LMS                             |
| Siswa                        | Jadwal, materi, kuis, SRS, riwayat skor dan target, poin disiplin, pengajuan izin                           | Data dirinya sendiri                                 |
| Wali/orang tua               | Rapor bulanan, pemberitahuan SP dan ketidakhadiran                                                          | Hanya data anaknya; cukup lewat tautan aman atau PDF |
| Alumni penguji (fase lanjut) | Ikut wawancara tiruan dan mengisi rubrik                                                                    | Hanya sesi yang diundang                             |

Perjalanan siswa dimulai di CRM dan berpindah ke LMS pada satu peristiwa: siswa dimasukkan ke angkatan setelah membayar biaya awal. Sejak itu LMS memegang semua urusan akademik, sedangkan CRM tetap menjadi sumber kebenaran untuk identitas dan pembayaran.

| Tahap                                                | Sistem             | Peristiwa kunci                                                                         | Data yang dicatat                                                                                                            |
| ---------------------------------------------------- | ------------------ | --------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| 0. Lead → konsultasi → closing/pembayaran → angkatan | CRM                | Bayar pendaftaran dan DP; nomor angkatan ditetapkan                                     | Identitas, sumber lead, rencana cicilan                                                                                      |
| 1. Orientasi (minggu pertama)                        | LMS                | Akun diaktifkan; persetujuan siswa dan wali; penempatan kelas pagi/siang                | Persetujuan bertanggal, kontak wali, tinggi dan berat awal, tes awal matematika dan kebugaran, checklist dokumen dan pra-MCU |
| 2. Pelatihan (±4 bulan)                              | LMS                | Siklus mingguan: 4 hari bab, Jumat FMD, jisshujikan                                     | Kehadiran, progres bab, kuis, simulasi matematika, catatan fisik, skor wawancara, poin disiplin, rapor bulanan               |
| 3. Kesiapan                                          | LMS                | Siswa memenuhi gerbang "rekomendasi seleksi"; LPK mendampingi pendaftaran di imjapan.id | Snapshot kesiapan; status AK1, SIAPkerja, dan surat rekomendasi Disnaker                                                     |
| 4. Seleksi resmi                                     | LMS (diinput staf) | Hasil tahap 1–8; tes bahasa sampai 3 percobaan                                          | Jadwal rekrutmen, lokasi, hasil per tahap, alasan gugur                                                                      |
| 5a. Gugur                                            | LMS → CRM          | Mengulang gratis di angkatan berikutnya, atau berhenti                                  | Enrollment baru dengan riwayat lama terbawa; status "berhenti" dikirim ke CRM                                                |
| 5b. Lolos                                            | LMS → CRM          | Pendalaman 9 hari, Tahap I, Tahap II, CoE, berangkat                                    | Status setelah seleksi (opsional); latihan penguatan untuk JFT-Basic A1                                                      |
| 6. Alumni (fase lanjut)                              | LMS                | Selama di Jepang dan setelah pulang                                                     | Tonggak bahasa A1/A2.1/A2.2; program kewirausahaan                                                                           |

Ada dua konsekuensi desain dari perjalanan ini. Pertama, siswa yang mengulang harus melihat tren lintas angkatan. Grafik skor matematika atau waktu lari yang terus membaik adalah alasan paling meyakinkan untuk merekomendasikan siswa ke seleksi. Kedua, orang tua cukup dilayani lewat tautan rapor yang aman atau PDF yang dikirim melalui WhatsApp. Membangun portal wali penuh di fase awal tidak sebanding dengan manfaatnya, karena semua janji LPK kepada orang tua berupa laporan bulanan.

## MVP cukup mendigitalkan minggu yang sudah berjalan

Prinsip memilih fitur MVP sederhana: setiap modul harus menjawab salah satu gerbang resmi atau salah satu janji publik LPK, yaitu rapor bulanan, try-out, wawancara tiruan, atau rekomendasi seleksi. Fitur lain bisa menunggu. Tabel berikut memetakan modul ke kebutuhan yang dijawabnya.

| Modul                                                                                                                                                                       | Kebutuhan yang dijawab                                         | Fase   |
| --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------- | ------ |
| Serah-terima dari CRM, profil siswa, kontak wali, persetujuan                                                                                                               | LMS mulai bekerja tepat saat siswa masuk angkatan              | MVP    |
| Angkatan, kelas pagi/siang, jadwal sesi                                                                                                                                     | Pendaftaran bulanan; kelas ditetapkan setiap awal bulan        | MVP    |
| Absensi lewat HP untuk sesi kelas, _kaiwa_, FMD, dan jisshujikan                                                                                                            | Disiplin, evaluasi mingguan, dan isi rapor                     | MVP    |
| Kurikulum 35 bab plus kana, progres bab, kuis per bab, tes level di bab 13/25/35                                                                                            | Pola 1 bab per hari dan tiga tingkat buku                      | MVP    |
| Tryout tes bahasa IM Japan (kana + bab 1–12), riwayat setiap percobaan                                                                                                      | Gerbang 7                                                      | MVP    |
| Simulasi matematika 50 soal / 30 menit, ambang 35                                                                                                                           | Gerbang 2                                                      | MVP    |
| Catatan kebugaran (lari 2,4 km, push-up, sit-up, tinggi, berat) dibandingkan target                                                                                         | Gerbang 3–4                                                    | MVP    |
| Rubrik wawancara tiruan dan bank materi pengetahuan program                                                                                                                 | Gerbang 5                                                      | MVP    |
| Poin disiplin, pelanggaran dan prestasi, SP dengan persetujuan                                                                                                              | FMD dan tata tertib                                            | MVP    |
| Rapor bulanan dalam PDF plus tautan untuk wali                                                                                                                              | Janji "laporan perkembangan bulanan"                           | MVP    |
| Gerbang kesiapan dan _rule set_ ambang yang bisa diatur                                                                                                                     | Rekomendasi seleksi                                            | MVP    |
| Pelacak seleksi resmi per tahap dan per jadwal rekrutmen; checklist dokumen dan pra-MCU                                                                                     | Corong resmi; pengumuman seleksi yang hanya ~5 hari sebelumnya | MVP    |
| Notifikasi di dalam aplikasi plus tombol "bagikan ke WhatsApp" yang dikirim manual                                                                                          | Komunikasi tanpa bergantung pada kanal tidak resmi             | MVP    |
| Mesin CBT beraudio, bank soal, analisis butir soal; simulator JFT-Basic (A1/A2.1/A2.2) dan JLPT N5/N4                                                                       | Syarat A1 di 育成就労                                          | Fase 2 |
| SRS kosakata dan kana (algoritma FSRS) dengan audio dan furigana yang dikurangi bertahap                                                                                    | Daya ingat jangka panjang                                      | Fase 2 |
| PWA yang bisa dipasang, paket audio offline, Web Push                                                                                                                       | Siswa pengguna Android dengan kuota terbatas                   | Fase 2 |
| WhatsApp Business Platform resmi untuk rapor, SP, dan hasil tes                                                                                                             | Pesan penting yang harus sampai                                | Fase 2 |
| Catatan jam belajar dan sertifikat jam                                                                                                                                      | Bukti kursus; kemungkinan syarat 160 JP                        | Fase 2 |
| Pelacakan setelah seleksi (Pendalaman, Tahap I, Tahap II, CoE, berangkat)                                                                                                   | Klaim alumni yang bisa dibuktikan                              | Fase 2 |
| Latihan bicara/_shadowing_ dengan skor pengucapan; rekaman video wawancara dengan umpan balik AI yang ditinjau guru                                                         | Kemampuan lisan dan wawancara                                  | Fase 3 |
| Menulis kana dengan urutan goresan (data KanjiVG)                                                                                                                           | Kemampuan menulis                                              | Fase 3 |
| Paket bahasa Jepang kerja: 挨拶 (_aisatsu_, salam), 報連相 (_hōrensō_, lapor–kabari–konsultasi), K3 seperti 指差呼称 (_yubisashi koshō_, tunjuk-sebut), kosakata per sektor | Kesiapan bekerja di lapangan                                   | Fase 3 |
| Gamifikasi: streak, papan peringkat per angkatan berdasarkan menit belajar                                                                                                  | Keterlibatan siswa                                             | Fase 3 |
| Modul alumni: tonggak bahasa di Jepang, program kewirausahaan setelah pulang                                                                                                | Program kewirausahaan LPK                                      | Fase 3 |
| Ekspor laporan kepatuhan (format laporan realisasi Permenaker 6/2024)                                                                                                       | Kewajiban administrasi                                         | Fase 3 |

Beberapa keputusan desain di dalam MVP perlu dijelaskan lebih rinci.

**Ambang disimpan sebagai data, bukan kode.** Setiap jadwal rekrutmen mendapat satu _rule set_ yang berisi:

- Matematika: jumlah soal, durasi, dan minimal jawaban benar.
- Lari: jarak dan batas waktu.
- Minimal push-up dan sit-up.
- Tinggi dan berat minimal.
- Batas usia per jenis pendidikan.
- Jumlah maksimal percobaan tes bahasa.
- Sumber aturan dan tanggal mulai berlaku.

Nilai bawaannya memakai angka resmi 2026. LPK lalu bisa menambah margin internal sendiri, misalnya menargetkan 38 benar agar siswa punya cadangan saat tes.

**Gerbang kesiapan dibuat eksplisit.** Usulan saya, siswa berstatus "siap direkomendasikan" bila memenuhi semua syarat berikut:

- N simulasi terakhir memenuhi _rule set_.
- Dokumen lengkap.
- Pra-MCU tidak menunjukkan masalah.
- Poin disiplin di atas batas.
- Kehadiran di atas persentase tertentu.

Keputusan akhirnya tetap di tangan staf, dan setiap penyimpangan dari hasil sistem harus disertai alasan. Ini juga sejalan dengan hak siswa untuk meminta tinjauan manusia atas keputusan otomatis menurut PP 33/2026 ([Verihubs, ringkasan PP 33/2026](https://verihubs.com/blog/pp-33-tahun-2026)).

**Mesin tryout dirancang untuk HP Android tanpa _lockdown browser_.** Safe Exam Browser di kuis Moodle hanya tersedia untuk Windows, macOS, dan iOS ([Moodle, Safe Exam Browser](https://docs.moodle.org/en/Safe_Exam_Browser)), jadi pengamanan harus mengandalkan cara lain:

- Ujian di ruang yang diawasi, memakai Wi-Fi LPK.
- Timer dikendalikan server.
- Soal dan pilihan jawaban diacak dari bank soal.
- Satu soal per halaman.
- Audio diunduh penuh sebelum timer mulai dan hanya bisa diputar sekali.
- Setiap kali siswa berpindah tab atau aplikasi dicatat lewat Page Visibility API.

Karena format dan nilai lulus tes bahasa IM Japan tidak dipublikasikan, format tryout gerbang 7 harus mengikuti kisi-kisi yang dipegang LPK.

**Disiplin dan kebugaran memakai pola yang sudah teruji.** Untuk disiplin, Honbu OS memberi titik awal yang wajar:

- Setiap siswa mulai dengan 30 poin.
- SP1 keluar saat poin tersisa 20, dan SP2 saat tersisa 10.
- Surat peringatan disetujui staf dan bisa dicetak.
- Orang tua diberi tahu lewat WhatsApp.

Sumber: ([Honbu OS](https://konsinus.com/produk/honbu-os), klaim vendor). Contoh tata tertib LPK lain bisa menjadi katalog pelanggaran awal, misalnya maksimal tiga kali izin tanpa keterangan per bulan, larangan HP di kelas, dan jam malam pukul 22.00 di asrama ([LPK Mulia Utama](https://www.lpkmul.net/tata-tertib.html)). Tambahkan juga poin prestasi, dan jangan pernah membuat papan peringkat poin disiplin. Untuk kebugaran, cukup satu tabel sederhana berisi siswa, tanggal, jenis tes, nilai, dan satuan, ditambah grafik per siswa yang dibandingkan dengan garis target.

**Rapor bulanan dibekukan setelah dikirim.** Rapor diambil sebagai snapshot di akhir bulan dan berisi:

- Kehadiran.
- Progres bab.
- Rata-rata kuis dan tryout.
- Tren matematika.
- Kebugaran dibandingkan target.
- Skor wawancara.
- Poin disiplin.
- Catatan sensei dan target bulan berikutnya.

Komponen ini serupa dengan rapor di Honbu OS. Rapor dikirim sebagai PDF dan tautan aman, dan isinya tidak berubah lagi setelah terkirim.

**Jam belajar dicatat sejak hari pertama.** Catatan jam belajar memakai kolom yang dipakai JASSO untuk sertifikat studi: total jam, jam yang dihadiri, tingkat kehadiran, target level, dan buku yang dipakai ([JASSO](https://www.jasso.go.jp/ryugaku/jlec/tjlec/enrollment/__icsFiles/afieldfile/2026/08/20/japaneselanguageproficiency.pdf)). Data ini akan dibutuhkan bila jalur kursus atau syarat jam pelatihan menjadi relevan di era 育成就労.

## Modul Laravel di samping CRM lebih tepat daripada membeli

Pasar menawarkan dua jenis produk, dan tidak satu pun pas. Produk SaaS untuk LPK berfokus pada administrasi. Platform LMS umum tidak mengenal domain IM Japan.

| Opsi                                                    | Kekuatan                                                                                                                                                                                      | Kelemahan untuk LPK Saitama                                                                                                                                                                                         | Putusan                                       |
| ------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------- |
| SaaS LPK/SO: Honbu OS, LPKKU, Saikone, Gakkou Hub       | Honbu OS sudah punya absensi lewat HP, rapor bulanan, poin disiplin, dan catatan fisik. Saikone punya modul bahasa dengan biaya Rp2,5 juta di tahun pertama dan Rp5 juta per tahun berikutnya | Berfokus pada administrasi; menggandakan pipeline yang sudah ada di CRM; tidak ada API atau SSO yang terdokumentasi; tidak punya mesin CBT bahasa Jepang beraudio; harga Honbu OS tidak dipublikasikan              | Pakai sebagai acuan fitur, bukan fondasi      |
| Moodle (self-host atau MoodleCloud)                     | Mesin kuis matang, filter furigana `filter_ruby`, aplikasi yang bisa offline, LTI 1.3; berbasis PHP/MySQL                                                                                     | Akun dan antarmuka terpisah dari CRM; angkatan, disiplin, dan kebugaran harus dibuat sebagai plugin; kuis offline tidak boleh berwaktu; SEB tidak tersedia untuk Android; furigana tidak mengenali bentuk konjugasi | Opsi hibrida untuk tryout bila waktu mendesak |
| Google Classroom                                        | Gratis dan sudah dikenal                                                                                                                                                                      | Gratis hanya untuk institusi yang terakreditasi resmi; tidak ada fitur domain; data berada di luar CRM                                                                                                              | Tidak disarankan                              |
| LMS Laravel open-source (Academia, Aptree, laerx, dll.) | Stack sama; Aptree memakai TALL stack                                                                                                                                                         | Sebagian besar belum matang atau tidak lagi dirawat                                                                                                                                                                 | Hanya sebagai referensi kode                  |
| **Modul Laravel kustom di samping CRM**                 | Satu identitas, satu basis data, fitur domain native, stack dan tim yang sama                                                                                                                 | Mesin CBT dan alat pembuatan soal harus dibangun sendiri                                                                                                                                                            | **Rekomendasi**                               |

Sumber: ([Honbu OS](https://konsinus.com/produk/honbu-os); [LPKKU](https://www.lpkku.com/); [Saikone](https://saikone.com/); [Moodle, filter Ruby](https://docs.moodle.org/en/Ruby_filter); [Moodle, fitur offline](https://docs.moodle.org/en/Moodle_app_offline_features); [Google Workspace for Education](https://knowledge.workspace.google.com/admin/getting-started/editions/qualifications-for-google-workspace-for-education); [Aptree](https://github.com/Aptree-Learning/Community_Edition)).

Sebagai patokan biaya, MoodleCloud mematok USD 170 per tahun untuk 50 pengguna, USD 270 untuk 100 pengguna, dan USD 1.180 untuk 500 pengguna ([MoodleCloud](https://www.moodlecloud.com/pricing/)). Contoh keterbatasan furigana di Moodle: filternya mencocokkan kata secara persis, sehingga 忘れる tidak cocok dengan 忘れました ([Moodle, filter Ruby](https://docs.moodle.org/en/Ruby_filter)).

Alasan memilih modul kustom cukup sederhana. Sebagian besar fitur domain, seperti absensi, poin disiplin, kebugaran, rapor, dan pelacak seleksi, hanyalah CRUD ditambah aturan dan grafik. Bagian itu murah dibangun di Laravel oleh tim yang sudah menguasai CRM. Bagian yang mahal adalah mesin CBT beraudio dan alat pembuatan soal. Ini bisa disiasati dengan dua langkah: pada MVP, bangun dulu kuis pilihan ganda sederhana dengan timer server; pada fase 2, bangun CBT beraudio.

Bila tryout harus tersedia lebih cepat, Moodle bisa dipasang sebagai pelengkap. Cara paling sederhana adalah mendaftarkan siswa ke Moodle lewat REST API (`core_user_create_users`, `enrol_manual_enrol_users`) saat siswa masuk angkatan. Opsi lainnya adalah menjadikan Laravel sebagai platform LTI 1.3, tetapi paket `lti1p3` untuk Laravel hanya mencakup sisi _tool_ (launch dan deep linking), bukan sisi platform ([lti1p3](https://github.com/xcesaralejandro/lti1p3); [Moodle, publish as LTI tool](https://docs.moodle.org/en/Publish_as_LTI_tool)). Jangan berbagi skema MySQL mentah antara Moodle dan CRM.

Arsitektur yang saya sarankan adalah **monolit modular**. LMS menjadi modul di codebase Laravel 12 yang sama, dengan:

- Namespace dan grup route sendiri.
- Prefiks tabel `lms_`.
- Guard atau peran khusus untuk siswa.
- Tabel pengguna dan angkatan yang dipakai bersama dengan CRM.

Aplikasi terpisah hanya layak bila codebase atau proses deploy CRM sebaiknya tidak disentuh. Dalam kasus itu, sinkronisasi dilakukan lewat webhook bertanda tangan atau antrean, dan login memakai SSO.

Serah-terima dari CRM ke LMS memakai satu _domain event_, misalnya `StudentAssignedToBatch`, yang dipicu saat CRM menetapkan siswa ke sebuah angkatan. Listener di LMS lalu:

- Membuat akun dan enrollment secara _idempoten_, dengan kunci ID siswa CRM ditambah ID angkatan.
- Mengirim tautan aktivasi ke siswa.

Kontrak data minimal dari CRM ke LMS adalah ID siswa, nama, tanggal lahir, jenis kelamin, nomor HP, kontak wali, pendidikan (SMK teknis atau SMA), nomor angkatan, preferensi kelas, sumber lead, dan status rencana pembayaran.

Sebaliknya, LMS mengirim status kembali ke CRM: aktif, berhenti, direkomendasikan, lolos tahap X, dan berangkat. Data ini membantu finance (untuk kasus "berhenti tetapi masih berutang") dan pemasaran. Untuk pemasaran, hasil siswa hanya boleh dipakai bila siswa sudah memberi izin. Apakah akses belajar dibatasi saat cicilan menunggak adalah keputusan kebijakan LPK, bukan keputusan teknis.

| Entitas                                              | Pemilik                                   | Catatan                                                        |
| ---------------------------------------------------- | ----------------------------------------- | -------------------------------------------------------------- |
| Siswa (identitas, kontak, wali)                      | CRM sebagai sumber kebenaran; LMS membaca | Tanggal lahir dipakai untuk mendeteksi siswa di bawah 18 tahun |
| Pembayaran dan rencana cicilan                       | CRM                                       | LMS hanya membaca status                                       |
| Angkatan (nomor, periode pendaftaran, tanggal mulai) | Dibuat CRM, dilengkapi LMS                | Angkatan 140, 141, dan seterusnya                              |
| Enrollment (siswa × angkatan × kelas)                | LMS                                       | Status: aktif, mengulang, berhenti, direkomendasikan, lolos    |
| Kelas per bulan (shift, sensei)                      | LMS                                       | Pagi atau siang                                                |
| Sesi dan kehadiran                                   | LMS                                       | Jenis sesi: bahasa, _kaiwa_, FMD, jisshujikan                  |
| Unit kurikulum (bab 1–35, kana)                      | LMS                                       | Penanda "kritis seleksi"; dipetakan ke _can-do_ JFT/JLPT       |
| Bank soal, tryout, percobaan                         | LMS                                       | Jenis: kuis bab, IM Japan, matematika, JFT, JLPT               |
| Tes kebugaran                                        | LMS                                       | Diperlakukan sebagai data kesehatan                            |
| Pelanggaran, prestasi, SP                            | LMS                                       | Dengan alur persetujuan                                        |
| Sesi wawancara dan skor rubrik                       | LMS                                       | Bisa dinilai alumni penguji                                    |
| _Rule set_ ambang                                    | LMS                                       | Per jadwal rekrutmen, dengan tanggal mulai berlaku             |
| Jadwal rekrutmen dan hasil per tahap                 | LMS                                       | Diinput staf                                                   |
| Rapor bulanan                                        | LMS                                       | Snapshot yang tidak bisa diubah, dalam bentuk PDF              |
| Persetujuan dan log audit                            | LMS                                       | Teks persetujuan diberi versi                                  |

## PWA Android, audio pra-unduh, dan WhatsApp resmi untuk pesan penting

**Mobile.** Android menguasai **77% lalu lintas web seluler Indonesia** pada Agustus 2026, dengan Android 13 dan 15 sebagai versi teratas ([StatCounter](https://gs.statcounter.com/os-market-share/mobile/indonesia)). Itu alasan kuat untuk memulai dengan **PWA yang mengutamakan Android**, dibangun dengan Blade, Alpine.js, dan Tailwind yang sama dengan CRM. PWA bisa dipasang dari Chrome dan mendukung Web Push tanpa harus lewat Play Store. Paket audio offline bisa dibuat dengan Workbox, dengan beberapa catatan teknis ([Chrome Developers](https://developer.chrome.com/docs/workbox/serving-cached-audio-and-video)):

- Audio harus di-_precache_ secara eksplisit. _Runtime caching_ gagal untuk media yang di-_stream_, karena browser hanya mengambil sebagian konten (respons 206).
- Route-nya perlu `RangeRequestsPlugin`.
- Elemen media perlu atribut `crossorigin`.
- Kuota penyimpanan browser bisa habis bila media terlalu besar.

Tombol "unduh paket bab" sebaiknya menampilkan ukuran file dan secara bawaan hanya mengunduh lewat Wi-Fi asrama. Membungkus PWA dengan TWA atau Capacitor bisa dilakukan belakangan bila kehadiran di Play Store dibutuhkan. Flutter atau React Native baru masuk akal bila video offline atau pengenalan suara di perangkat menjadi fitur inti.

**Media.** Yang paling penting di LMS ini adalah audio, bukan video. Audio untuk kosakata dan latihan menyimak berukuran kecil, cukup disimpan di object storage dengan CDN dan URL bertanda tangan. Video bersifat pelengkap. Pilihannya:

- **Bunny Stream**: encoding gratis, penyimpanan mulai USD 0,01 per GB, biaya minimum USD 1 per bulan ([Bunny](https://bunny.net/pricing/stream/)).
- **Cloudflare Stream**: USD 5 per 1.000 menit video yang disimpan dan USD 1 per 1.000 menit yang ditonton ([Cloudflare](https://developers.cloudflare.com/stream/pricing)).
- **Vimeo**: struktur harganya sedang berubah setelah paket barunya diumumkan Oktober 2026 ([Vimeo](https://vimeo.com/blog/post/update-on-vimeo-plans)).

Sebagai gambaran kasar: 300 siswa per tahun yang masing-masing menonton 10 jam video menghasilkan sekitar 180.000 menit tontonan. Di Cloudflare Stream biayanya sekitar USD 180 per tahun, dan di Bunny lebih rendah lagi. Ini perkiraan dengan asumsi saya sendiri, tetapi intinya biaya video bukan penghalang. YouTube _unlisted_ hanya cocok untuk materi promosi, karena tautannya bisa dibagikan bebas dan tidak bisa diunduh untuk offline.

**Notifikasi.** Pisahkan notifikasi ke tiga kanal:

- **Kotak masuk di aplikasi dan Web Push (gratis)** untuk dorongan rutin, misalnya kartu SRS yang jatuh tempo atau pengingat jadwal.
- **WhatsApp Business Platform resmi** untuk pesan yang wajib sampai: rapor, SP, hasil tryout, perubahan jadwal seleksi, dan pemberitahuan ke wali.
- **WAHA** tetap dipakai untuk percakapan penjualan di CRM, dengan nomor terpisah. Bila nomor itu diblokir, notifikasi akademik tidak ikut mati.

Meta menagih per pesan terkirim. Sejak 1 Oktober 2026, pesan _service_ di atas 1.000 per nomor per bulan dan pesan _utility_ di dalam jendela layanan sudah tidak gratis lagi ([Meta](https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing)). Menurut agregator, tarif Indonesia sekitar **Rp586 per pesan marketing** dan **Rp357 per pesan utility**, ditambah PPN 11% ([useinvent](https://www.useinvent.com/whatsapp-pricing/indonesia); [ChatMaxima](https://chatmaxima.com/whatsapp-api-pricing/indonesia/)). Untuk sekitar 100 siswa aktif yang masing-masing menerima 5 pesan, ditambah 2 pesan per wali setiap bulan, biayanya kira-kira Rp250 ribu ditambah PPN per bulan (taksiran saya).

WAHA adalah proyek open source yang tidak berafiliasi dengan Meta. Otomatisasi WhatsApp Web tidak resmi bisa melanggar ketentuan WhatsApp dan berisiko membuat nomor diblokir, terutama untuk pengiriman massal ([panduan WAHA](https://whatsapp.checkleaked.cc/blog/waha-whatsapp-http-api); [Green API](https://green-api.com/articles/en/unofficial-whatsapp-api-what-is-it-and-how-to-use-it/)). Karena itu notifikasi LMS tidak boleh bergantung pada WAHA.

**Alat bahasa Jepang dan AI.**

- **Furigana**: simpan secara eksplisit di konten, misalnya `{漢字|かんじ}` atau tag HTML `<ruby>`. Furigana otomatis butuh layanan analisis morfologi terpisah di luar PHP, seperti MeCab, Sudachi, atau kuromoji.
- **Urutan goresan**: data KanjiVG berlisensi CC BY-SA 3.0, dan pengelolanya menyatakan aplikasi komersial diperbolehkan ([KanjiVG](https://kanjivg.tagaini.net/)).
- **SRS**: pakai FSRS, algoritma open source yang sudah menjadi bawaan Anki sejak versi 23.10 ([FSRS](https://github.com/open-spaced-repetition/fsrs4anki)). Meta-analisis atas 48 eksperimen menemukan bahwa latihan berjarak (_spaced_) memberi efek sedang hingga besar dibanding latihan menumpuk dalam pembelajaran bahasa kedua ([Kim & Webb 2022, ringkasan](https://scite.ai/authors/su-kyung-kim-XgJWLy)).
- **Skor pengucapan**: Azure Speech mendukung penilaian pengucapan untuk ja-JP ([Microsoft Learn](https://learn.microsoft.com/azure/ai-services/speech-service/language-support)). Namun ada laporan pengembang tentang data fonem yang kosong dan skor yang rendah secara tidak wajar untuk bahasa Jepang ([Microsoft Q&A](https://learn.microsoft.com/en-us/answers/questions/1659203/pronunciation-assessment-results-in-japanese-have)). Karena itu fitur ini masuk fase 3.
- **Umpan balik AI**: penelitian pendidikan bahasa Jepang mencatat bahwa sebagian koreksi ChatGPT tidak tepat dan membuat pelajar salah memakai ungkapan ([J-STAGE](https://www.jstage.jst.go.jp/article/jlem/30/2/30_138/_article/-char/en)). Umpan balik AI selalu harus ditinjau guru.
- **Gamifikasi**: meta-analisis menemukan efek positif sedang, g = 0,49 untuk hasil kognitif dan g = 0,36 untuk motivasi ([Sailer & Homner 2020](https://link.springer.com/article/10.1007/s10648-019-09498-w)). Efeknya lebih lemah untuk motivasi intrinsik, g ≈ 0,26 ([ETR&D 2023](https://link.springer.com/article/10.1007/s11423-023-10337-7)). Artinya gamifikasi layak dipakai, tetapi bukan prioritas.

**Materi gratis resmi.** Banyak materi gratis yang sebaiknya ditautkan saja, tidak dibangun ulang:

- Irodori dari Japan Foundation, termasuk aplikasi IRODORI Practice.
- JF Minato, yang punya kursus A1/A2 berpengantar bahasa Indonesia ([Minato](https://minato-jf.jp/)).
- Aplikasi "Bahasa Jepang di Lapangan" dari Konsulat Jenderal Jepang di Surabaya ([Kedubes Jepang](https://www.surabaya.id.emb-japan.go.jp/files/100836666.pdf)).
- Materi keselamatan kerja MHLW untuk pekerja asing, tersedia dalam beberapa bahasa; ketersediaan versi bahasa Indonesia belum dikonfirmasi ([MHLW](https://www.mhlw.go.jp/stf/seisakunitsuite/bunya/0000186714.html)).

## Data kesehatan, hak cipta buku, dan angka yang bertentangan menjadi risiko utama

**Perlindungan data.** UU 27/2022 menggolongkan beberapa jenis data sebagai **data pribadi spesifik**: data kesehatan, biometrik, catatan kejahatan, data anak, dan data keuangan pribadi ([UU PDP Pasal 4](https://pasal.id/peraturan/uu/uu-no-27-tahun-2022/pasal-4)). Di LPK ini, kategori tersebut mencakup:

- Hasil pra-MCU, termasuk data rabun, buta warna, dan penyakit dalam.
- Pemeriksaan fisik.
- Data kebugaran, yang secara hati-hati sebaiknya diperlakukan sebagai data kesehatan.
- SKCK.
- Data siswa yang berusia di bawah 18 tahun.

PP 33/2026 diundangkan 16 Juli 2026 dan **berlaku 16 Januari 2027** ([Kres](https://www.kres.id/pp-33-2026-aturan-pelaksana-uu-pdp)). Menurut ringkasan sekunder yang masih perlu dicocokkan dengan teks resmi ([Verihubs](https://verihubs.com/blog/pp-33-tahun-2026)), PP ini mengatur:

- Persetujuan yang spesifik dan bisa dibuktikan.
- Persetujuan terverifikasi dari orang tua bagi anak di bawah 18 tahun yang belum menikah.
- DPIA (penilaian dampak perlindungan data) untuk pemrosesan data spesifik.
- Notifikasi kebocoran data dalam 3×24 jam.
- Kebijakan retensi tertulis.
- Kontrak tertulis dengan pihak pemroses data.
- Hak meminta tinjauan manusia atas keputusan otomatis.
- Denda hingga 2% dari pendapatan tahunan.

Lembaga PDP sendiri belum terbentuk per September 2026 ([Bisnis.com](https://teknologi.bisnis.com/read/20260913/84/2003698/pembentukan-badan-pdp-dipercepat-implementasi-uu-pdp-dinilai-belum-efektif)), tetapi kewajiban-kewajiban di atas tetap berlaku.

Langkah praktis untuk LMS:

- Simpan **status** pra-MCU (misalnya "lolos" atau "perlu tindak lanjut"), bukan hasil laboratorium lengkap. Hal yang sama berlaku untuk dokumen seperti KTP dan SKCK: cukup checklist, kecuali LPK benar-benar butuh scan-nya.
- Ambil persetujuan terpisah untuk kontak wali, penggunaan hasil siswa untuk pemasaran, dan WhatsApp. Setiap teks persetujuan diberi versi dan cap waktu.
- Batasi akses berdasarkan peran, enkripsi kolom yang sensitif, dan catat setiap akses ke data spesifik di log audit.
- Buat kontrak pemrosesan data dengan penyedia hosting, video, BSP WhatsApp, dan AI.
- Hindari absensi berbasis wajah, karena data biometrik memicu kewajiban DPIA tanpa manfaat berarti dibanding absensi oleh guru.

Hosting di wilayah Jakarta menyederhanakan urusan transfer data lintas negara, meskipun ringkasan PP 33/2026 tidak menyebut kewajiban lokalisasi umum.

**Hak cipta materi.**

- **Minna no Nihongo**: penerbitnya, 3A Network, secara eksplisit melarang memindai buku ke PDF, mengetik ulang isinya ke dalam sistem, merekam dan membagikan bacaannya, mengunggahnya, atau memasukkan isinya ke AI generatif untuk membuat soal, kecuali dengan izin ([3A Network](https://www.3anet.co.jp/copyright.html)).
- **Irodori**: boleh dipakai oleh lembaga pendidikan, termasuk di kelas daring dan kelas berbayar, dan boleh diformat ulang. Namun Irodori tidak boleh dijual untuk mencari untung, dan materi turunan yang dipublikasikan harus gratis ([syarat Irodori](https://www.irodori.jpf.go.jp/en/privacy.html); [Irodori FAQ](https://www.irodori.jpf.go.jp/en/faq.html)). Istilah "tujuan komersial" tidak didefinisikan, sementara LPK memungut biaya pelatihan. Karena itu sebaiknya minta konfirmasi tertulis dari JF.
- **Marugoto**: audionya hanya boleh diputar apa adanya di kelas, tidak boleh dibagikan ke siswa, dan tidak boleh diunggah ([Marugoto](https://marugoto.jpf.go.jp/en/sitepolicy/)).
- **"Nihongo no Tekisuto" / buku IM Japan**: status hak ciptanya tidak diketahui.

Desain yang aman adalah: konten orisinal milik LPK (daftar kosakata, soal, audio yang direkam sendiri) dipetakan ke nomor bab, ditambah tautan ke sumber resmi.

**Angka yang saling bertentangan.** Berbagai sumber mencantumkan angka berbeda untuk parameter yang sama. Semua parameter ini harus bisa diatur admin.

| Parameter                          | Versi resmi atau terbaru                                        | Versi lain                                                               | Sikap LMS                             |
| ---------------------------------- | --------------------------------------------------------------- | ------------------------------------------------------------------------ | ------------------------------------- |
| Tes matematika                     | 50 soal, 30 menit, minimal 35 benar (imjapan.id; Kemnaker 2025) | 20 soal, 15 menit, minimal 14 benar (LPK Yagai, versi lama)              | _Rule set_, bawaan versi resmi        |
| Lari                               | 2,4 km dalam ≤12 menit                                          | 3 km dalam 15 menit (LPK BNS, LPK Yagai)                                 | _Rule set_                            |
| Tinggi badan pria                  | Minimal 158 cm                                                  | Minimal 160 cm (Kazoku Indonesia, LPK Yagai, Nusantara Gakkou)           | _Rule set_                            |
| Usia minimal lulusan SMA           | 18 tahun 6 bulan (imjapan.id; BPVP Padang)                      | 19 tahun 6 bulan (Fin.co.id, Japanka)                                    | _Rule set_, dihitung per tanggal tes  |
| Kesempatan mengulang tes bahasa    | 2 kali (imjapan.id)                                             | 3 kali (Disnaker Sumut dan Buleleng, LPK Yagai)                          | Jumlah maksimal percobaan bisa diatur |
| Lama Tahap II                      | 2 bulan (imjapan.id)                                            | 2 bulan 10 hari (BPVP Padang; Kemnaker 2025)                             | Hanya status dan tanggal              |
| Peserta perempuan                  | Syarat khusus: pria                                             | Standar wanita 150 cm / 40 kg (halaman alur imjapan.id; jalur caregiver) | Jalur program bisa diatur             |
| Biaya MCU, paspor, visa            | Ditanggung peserta (BPVP Padang 2026)                           | Praktis gratis sejak MoU 2023 (IM Japan)                                 | Bank materi program diberi tanggal    |
| Cicilan LPK Saitama                | DP 50%, sisanya bulan berikutnya (situs)                        | DP 50%, cicilan 4 bulan (Lemon8)                                         | Mengikuti data CRM                    |
| Jumlah peserta Indonesia kumulatif | 53.520 hingga Oktober 2024                                      | Lebih dari 126.000 (Kemnaker, kemungkinan mencakup semua skema)          | Jangan dipakai sebagai satu angka     |

Sumber: ([imjapan.id](https://www.imjapan.id/index.php/home/alur_pemagangan); [BPVP Padang](https://bpvppadang.kemnaker.go.id/pengumuman/pendaftaran-pemagangan-im-japan-2026/); [Kemnaker 2025](https://dpmptsptk.tobakab.go.id/wp-content/uploads/sites/95/2025/07/Pemagangan_IM-Japan_sosialisasi-Toba.pdf); [LPK Yagai](https://lpkyagai.com/im-japan/); [LPK BNS](https://lpkbnspo.com/program-im-japan-bns/); [Kazoku Indonesia](https://kazokuindonesia.co.id/im-japan.php); [Fin.co.id](https://news.fin.co.id/2026/03/30/gaji-belasan-juta-magang-jepang-2026-dibuka-cek-syarat-cara-daftar-keuntungannya-lulusan-smasmk-bisa-daftar); [Disnaker Sumut](https://disnaker.sumutprov.go.id/artikel/pelaksanaan-rekrutmen-pemagangan-ke-jepang-di-dinas-tenaga-kerja-sumatera-utara); [IM Japan, Mei 2023](https://imm.or.jp/cms/jp_news/20230509topic2/); [Kemnaker, Nov 2024](https://kemnaker.go.id/news/detail/menaker-lepas-750-peserta-pemagangan-ke-jepang); [Societas Lab](https://www.societas-lab.com/wp-content/uploads/2025/08/afa19f99838adfa530a618ee919b8ad3.pdf)).

**Kepatuhan administratif.** Permenaker 6/2024 mewajibkan laporan realisasi pelatihan setiap enam bulan. Kolom laporannya: nama peserta, nomor peserta, tempat dan tanggal lahir, kejuruan, status lulus atau tidak lulus, dan alamat ([Permenaker 6/2024](https://peraturan.go.id/files/permenaker-no-6-tahun-2024.pdf)). Ada dua catatan. Pertama, kewajiban ini secara formal ditujukan untuk LPK pemerintah dan LPK perusahaan, sedangkan LPK swasta tunduk pada perizinan berusaha. Kedua, berkas PDF yang berhasil diambil masih berjudul "RANCANGAN". Meski begitu, menyimpan kolom-kolom tersebut sejak awal hampir tidak menambah biaya.

Konten di dalam LMS juga sebaiknya tidak menjanjikan "jaminan lolos". LPK sendiri sudah menulis bahwa pelatihan tidak menjamin kelulusan, dan jalur resmi memperingatkan pendaftar agar tidak memakai perantara.

## Dua puluh enam pertanyaan untuk LPK sebelum konsep dikunci

Pertanyaan-pertanyaan ini sebaiknya dibawa ke pertemuan pertama dengan manajemen LPK Saitama. Kolom terakhir menjelaskan mengapa pertanyaan itu penting dan asumsi apa yang dipakai sampai ada jawaban.

| No. | Topik         | Pertanyaan                                                                                                                                                                  | Mengapa penting / asumsi sementara                                                     |
| --- | ------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| 1   | Materi        | Apa judul resmi, edisi, dan siapa pemegang hak cipta "Nihongo no Tekisuto" dan "5 modul IM Japan"? Apakah sama dengan "Buku Pelajaran IM Japan" yang diujikan saat seleksi? | Menentukan apakah isinya boleh didigitalkan. Sementara ini LMS hanya merujuk nomor bab |
| 2   | Materi        | Apakah ada izin tertulis untuk memuat scan, audio, atau ketikan ulang isi buku di LMS?                                                                                      | Tanpa izin, LMS hanya memuat konten orisinal dan tautan                                |
| 3   | Materi        | Seperti apa daftar isi 35 bab (kosakata, pola kalimat, kanji, target per bab)? Bab mana yang dianggap kritis untuk seleksi?                                                 | Dasar unit kurikulum dan bank soal. Asumsi: kana ditambah bab 1–12                     |
| 4   | Materi        | Buku lain apa saja yang dipakai (Minna no Nihongo, Irodori, materi buatan sendiri)? Apakah LPK punya rekaman audio sendiri?                                                 | Menentukan strategi konten dan lisensi                                                 |
| 5   | Materi        | Apa dasar klaim "setara N4" dan "kurikulum standar IM Japan Ikusei Shuro"? Ada dokumen dari IM Japan?                                                                       | Mempengaruhi pemetaan level dan materi promosi                                         |
| 6   | Penilaian     | Kisi-kisi tes bahasa IM Japan apa yang LPK pegang: tertulis atau lisan, jumlah soal, durasi, dan perkiraan nilai lulus?                                                     | Format tryout gerbang 7 tidak dipublikasikan                                           |
| 7   | Penilaian     | Seperti apa format dan bank soal simulasi matematika yang sudah ada? Apakah ada komponen kosakata?                                                                          | Kemnaker 2025 menyebut tahap ini "Matematika Dasar dan Kosa Kata"                      |
| 8   | Penilaian     | Apa kriteria saat ini untuk merekomendasikan siswa ke seleksi atau ke tes bahasa? Siapa yang memutuskan?                                                                    | Dasar gerbang kesiapan. Asumsi: ambang resmi ditambah margin                           |
| 9   | Penilaian     | Apa komponen, bobot, dan format rapor bulanan yang sekarang dikirim ke orang tua? Dikirim lewat apa?                                                                        | Templat rapor di MVP                                                                   |
| 10  | Disiplin      | Seperti apa tata tertib kelas dan asrama, daftar pelanggaran, sanksi, aturan HP, dan mekanisme SP?                                                                          | Katalog poin. Asumsi: pola 30/20/10 seperti Honbu OS                                   |
| 11  | Wawancara     | Seperti apa rubrik wawancara tiruan? Apakah alumni penguji perlu punya akun?                                                                                                | Desain modul wawancara                                                                 |
| 12  | Operasional   | Jam berapa kelas pagi, kelas siang, jisshujikan, dan kegiatan Jumat? Siapa yang mengabsen?                                                                                  | Jadwal sesi dan absensi                                                                |
| 13  | Operasional   | Berapa jumlah siswa aktif, ukuran angkatan, jumlah pengulang, serta jumlah sensei, pelatih, dan pembimbing asrama?                                                          | Perkiraan skala. Asumsi: 20–25 siswa per angkatan                                      |
| 14  | Perangkat     | Apakah semua siswa punya HP Android? Seperti apa kualitas Wi-Fi di kelas dan asrama? Ada ruang komputer? Bolehkah HP dipakai di kelas?                                      | Desain PWA, mode offline, ujian yang diawasi                                           |
| 15  | CRM           | Status CRM mana yang memicu serah-terima ke LMS: DP, lunas, atau penetapan angkatan? Bagaimana pengulang dan perpindahan kelas dicatat?                                     | Kontrak integrasi                                                                      |
| 16  | Keuangan      | Apakah akses belajar dibatasi bila cicilan menunggak? Skema cicilan mana yang berlaku: dua kali atau empat bulan?                                                           | Keputusan kebijakan. Asumsi: akses tidak dibatasi, status hanya terlihat oleh finance  |
| 17  | CRM           | Data apa yang boleh dikirim kembali ke CRM (lolos seleksi, berangkat) dan dipakai untuk testimoni?                                                                          | Persetujuan siswa dan atribusi pemasaran                                               |
| 18  | Komunikasi    | Bersediakah LPK memakai WhatsApp Business Platform resmi (berbayar per pesan) dengan nomor yang terpisah dari nomor penjualan?                                              | Risiko blokir pada WAHA                                                                |
| 19  | Pasca-seleksi | Apakah LPK ingin melacak siswa setelah lolos (Tahap I, Tahap II, keberangkatan) dan setelah menjadi alumni (program kewirausahaan)?                                         | Modul fase 2–3; bukti untuk klaim alumni                                               |
| 20  | 育成就労      | Apakah LPK akan menargetkan sertifikat JFT-Basic A1 atau JLPT N5 sebelum siswa berangkat? Siapa yang menanggung biaya ujian?                                                | Menentukan prioritas simulator di fase 2                                               |
| 21  | Sertifikat    | Apakah LPK menerbitkan sertifikat jam pelatihan, misalnya untuk syarat 160 JP bagi lulusan non-teknis? Lembaga mana yang mengakuinya?                                       | Desain catatan jam belajar                                                             |
| 22  | Program       | Apakah ada rencana menerima peserta perempuan atau jalur caregiver (target N4), atau membuka program lain seperti Tokutei Ginō atau kuliah ke Jepang?                       | Menentukan apakah LMS perlu mendukung banyak program sejak awal                        |
| 23  | Data          | Data kesehatan dan dokumen apa yang benar-benar perlu disimpan? Siapa yang boleh melihatnya, dan berapa lama disimpan?                                                      | Minimisasi data sesuai UU PDP                                                          |
| 24  | Data          | Adakah pendaftar yang berusia di bawah 18 tahun? Siapa penanggung jawab perlindungan data di LPK?                                                                           | Persetujuan wali dan peran DPO                                                         |
| 25  | Legal         | Apa status NIB, izin, akreditasi, dan VIN LPK saat ini?                                                                                                                     | Isi laporan kepatuhan dan kop sertifikat                                               |
| 26  | Proyek        | Apa target go-live (mulai angkatan ke berapa), berapa anggaran infrastruktur bulanan, di mana lokasi hosting, dan apa urutan prioritas fiturnya?                            | Menentukan ruang lingkup MVP                                                           |

## Kesimpulan

Nilai strategis LMS ini bukan memindahkan buku ke layar. Nilainya ada pada mengubah klaim pemasaran LPK menjadi bukti yang bisa diaudit. "Hingga 90% lolos", "lebih dari 2.100 alumni", dan "mitra terbaik No. 1" saat ini hanya bersumber dari kanal LPK sendiri. Data per gerbang dan per angkatan, seperti berapa siswa yang direkomendasikan, berapa yang lolos matematika, dan berapa yang lolos tes bahasa pada percobaan pertama, akan menjadi aset yang semakin penting. AP2LN sudah mendorong peningkatan mutu kandidat, dan perjanjian baru IM Japan–Kemnaker menekankan pengiriman "kandidat unggul". Dalam situasi seperti itu, LPK yang bisa menunjukkan angka akan punya posisi tawar yang lebih kuat. Karena itu, keputusan arsitektur yang paling menentukan justru yang paling sederhana. Pertama, pisahkan enrollment dari data siswa, supaya siswa yang mengulang tetap terlacak. Kedua, simpan setiap ambang sebagai data bertanggal, supaya pergantian aturan dari pemerintah, IM Japan, atau LPK tidak memerlukan rilis kode baru.

育成就労 juga menggeser ukuran keberhasilan, dari "lolos seleksi" ke "lulus tes A1 bersertifikat". Kandidat yang tiba dengan JFT-Basic A1 menghemat 100 jam pelatihan bagi perusahaan Jepang. Hanya JFT-Basic yang bisa memberikan sertifikat itu setiap bulan di Indonesia, dan sejak Agustus 2026 tes ini sudah menilai level A1. Artinya simulator JFT-Basic bukan fitur tambahan. Simulator ini sebaiknya menjadi fitur pertama setelah MVP, dengan target siap sekitar April 2027. Sementara itu, pertanyaan yang paling mendesak untuk LPK bukan soal teknologi, melainkan dua hal: kisi-kisi tes bahasa IM Japan yang tidak pernah dipublikasikan, dan status hak cipta buku yang mereka pakai. Jawaban atas dua hal itu menentukan apakah inti pembelajaran di LMS bisa dibangun dari materi yang sudah ada, atau harus ditulis ulang dari nol.
