# 11 — Diagram Use Case dan Alur

Gambar ringkas cara kerja LMS: **siapa melakukan apa** (use case) dan **langkah demi langkah** tiap proses utama (flowchart). Cocok dibaca sebelum presentasi atau ditunjukkan ke staf LPK. Penjelasan dalam kalimat ada di [09-fungsi-aplikasi.md](09-fungsi-aplikasi.md); urutan demo ada di [10-naskah-presentasi.md](10-naskah-presentasi.md).

Diagram ditulis dengan Mermaid. GitHub dan banyak editor Markdown menampilkannya sebagai gambar; versi gambar siap pakai ada di [diagram/diagram-alur.html](diagram/diagram-alur.html) (buka di browser).

---

## Cara membaca

**Warna = siapa yang mengerjakan.** Sama dengan warna profil browser di naskah presentasi.

| Warna                         | Pelaku                       |
| ----------------------------- | ---------------------------- |
| Merah muda                    | Pimpinan                     |
| Biru                          | Admin akademik               |
| Hijau                         | Guru                         |
| Oranye                        | Guru FMD                     |
| Ungu                          | Pembimbing asrama            |
| Kuning                        | Siswa                        |
| Abu-abu                       | Wali siswa (tanpa akun)      |
| Putih, garis tepi putus-putus | Dikerjakan otomatis oleh LMS |

**Bentuk:**

- Kotak = langkah yang dikerjakan.
- Belah ketupat = pertanyaan atau keputusan (jawabannya tertulis di panah).
- Kapsul (kotak bulat panjang) di diagram use case = satu pekerjaan yang bisa dilakukan di LMS. Garis menghubungkan pelaku dengan pekerjaannya.
- Panah putus-putus = jalur yang tidak selalu terjadi (misalnya gugur, atau tonggak pilihan).

---

## 1. Use case: siapa melakukan apa

### 1.1 Pimpinan dan admin

```mermaid
%%{init: {"flowchart": {"nodeSpacing": 14, "rankSpacing": 90}}}%%
flowchart LR
    P["Pimpinan"]:::pimpinan
    A["Admin akademik"]:::admin

    subgraph K1["Hanya pimpinan"]
        p1(["Menyetujui atau menolak SP"])
        p2(["Memfinalkan rapor, membuka lagi untuk revisi"])
        p3(["Memutuskan rekomendasi seleksi<br/>(juga guru)"])
        p4(["Membaca log audit<br/>(juga penanggung jawab data)"])
        p5(["Menunjuk penanggung jawab data"])
    end

    subgraph K2["Pimpinan dan admin"]
        m1(["Memantau dasbor 'Perlu tindakan'"])
        m2(["Mengatur program, angkatan, kelas, jadwal"])
        m3(["Mendaftarkan dan mengimpor siswa,<br/>mencatat persetujuan wali"])
        m4(["Memeriksa dokumen dan MCU"])
        m5(["Mencatat jadwal dan hasil seleksi"])
        m6(["Mencatat perjalanan sampai alumni"])
        m7(["Mengelola akun pengguna"])
        m8(["Mengubah rule set dan katalog poin"])
    end

    P --- p1 & p2 & p3 & p4 & p5
    A --- m1 & m2 & m3 & m4 & m5 & m6 & m7 & m8
    P -. "juga bisa semua<br/>pekerjaan admin" .-> A

    classDef pimpinan fill:#fee2e2,stroke:#b91c1c,color:#111827
    classDef admin fill:#dbeafe,stroke:#1d4ed8,color:#111827
```

### 1.2 Guru dan pembimbing asrama

```mermaid
%%{init: {"flowchart": {"nodeSpacing": 14, "rankSpacing": 90}}}%%
flowchart LR
    G["Guru<br/>(termasuk guru FMD)"]:::guru
    AS["Pembimbing asrama"]:::asrama

    subgraph K1["Guru"]
        g1(["Mengabsen sesi kelas<br/>dan menandai bab yang diajarkan"])
        g2(["Membuat ujian, mencetak versi kertas,<br/>memasukkan nilai kertas"])
        g3(["Memasukkan hasil tes fisik satu kelas"])
        g4(["Menilai wawancara tiruan"])
        g5(["Menulis catatan rapor,<br/>mengirim tautan rapor ke wali"])
        g6(["Memutuskan rekomendasi seleksi"])
    end

    subgraph K2["Guru dan pembimbing asrama"]
        b1(["Mencatat poin disiplin<br/>(asrama: hanya penghuni asrama)"])
        b2(["Melihat siswa yang perlu perhatian"])
    end

    subgraph K3["Pembimbing asrama"]
        a1(["Mengabsen jam belajar mandiri<br/>(jisshujikan)"])
    end

    G --- g1 & g2 & g3 & g4 & g5 & g6
    G --- b1 & b2
    AS --- b1 & b2
    AS --- a1

    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef asrama fill:#ede9fe,stroke:#6d28d9,color:#111827
```

Pimpinan dan admin juga bisa mengerjakan absensi, ujian, tes fisik, wawancara, dan catatan rapor bila diperlukan.

### 1.3 Siswa dan wali

```mermaid
%%{init: {"flowchart": {"nodeSpacing": 14, "rankSpacing": 90}}}%%
flowchart LR
    S["Siswa<br/>(login dengan NIS)"]:::siswa
    W["Wali siswa<br/>(tanpa akun)"]:::wali

    subgraph K1["Siswa, hanya data dirinya"]
        s1(["Melihat dasbor dan jadwal"])
        s2(["Mengerjakan ujian di HP atau PC"])
        s3(["Melihat nilai, tes fisik, wawancara,<br/>dan poin disiplin"])
        s4(["Melihat progres kesiapan seleksi"])
        s5(["Melihat rapor yang sudah final"])
    end

    subgraph K2["Wali"]
        w1(["Membuka rapor bulanan<br/>dari tautan WhatsApp"])
    end

    S --- s1 & s2 & s3 & s4 & s5
    W --- w1

    classDef siswa fill:#fef9c3,stroke:#a16207,color:#111827
    classDef wali fill:#f3f4f6,stroke:#4b5563,color:#111827
```

Siswa di bawah 18 tahun baru bisa login setelah persetujuan wali dicatat admin.

### 1.4 Ringkasan dalam tabel

✓ = bisa mengerjakan, 👁 = hanya melihat, — = tidak punya akses.

| Pekerjaan                                  | Pimpinan | Admin                 | Guru | Asrama            | Siswa     | Wali     |
| ------------------------------------------ | -------- | --------------------- | ---- | ----------------- | --------- | -------- |
| Dasbor sesuai peran                        | ✓        | ✓                     | ✓    | ✓                 | ✓         | —        |
| Program, angkatan, kelas, jadwal           | ✓        | ✓                     | 👁    | 👁 jadwal          | 👁 jadwal  | —        |
| Data siswa, persetujuan wali, status siswa | ✓        | ✓                     | 👁    | 👁                 | —         | —        |
| Dokumen dan MCU                            | ✓        | ✓                     | —    | —                 | —         | —        |
| Absensi sesi kelas + tandai bab            | ✓        | ✓                     | ✓    | —                 | 👁 sendiri | —        |
| Absensi jisshujikan (asrama)               | ✓        | ✓                     | —    | ✓                 | 👁 sendiri | —        |
| Membuat ujian, nilai kertas                | ✓        | ✓                     | ✓    | —                 | —         | —        |
| Mengerjakan ujian                          | —        | —                     | —    | —                 | ✓         | —        |
| Tes fisik dan wawancara tiruan             | ✓        | ✓                     | ✓    | —                 | 👁 sendiri | —        |
| Mencatat poin disiplin                     | ✓        | ✓                     | ✓    | ✓ penghuni asrama | 👁 sendiri | —        |
| Menyetujui SP                              | ✓        | —                     | —    | —                 | —         | —        |
| Catatan rapor dan kirim tautan ke wali     | ✓        | ✓                     | ✓    | —                 | —         | —        |
| Memfinalkan rapor                          | ✓        | —                     | —    | —                 | 👁 final   | 👁 tautan |
| Memutuskan rekomendasi seleksi             | ✓        | —                     | ✓    | —                 | 👁 progres | —        |
| Jadwal dan hasil seleksi, tonggak alumni   | ✓        | ✓                     | 👁    | —                 | —         | —        |
| Pengguna, lembaga, rule set                | ✓        | ✓                     | —    | —                 | —         | —        |
| Log audit                                  | ✓        | penanggung jawab data | —    | —                 | —         | —        |

---

## 2. Gambaran besar: dari catatan harian ke keputusan

Data dicatat sekali oleh orang yang mengerjakannya, lalu LMS menghitung rapor, kesiapan, dan usulan SP. Manusia tetap mengambil keputusan akhir.

```mermaid
flowchart LR
    subgraph IN["Dicatat sehari-hari"]
        direction TB
        i1["Absensi per sesi<br/>dan bab yang diajarkan"]:::guru
        i2["Ujian: kuis, tryout,<br/>simulasi matematika"]:::siswa
        i3["Tes fisik dan<br/>wawancara tiruan"]:::fmd
        i4["Poin disiplin"]:::asrama
        i5["Dokumen dan pra-MCU"]:::admin
    end

    subgraph AUTO["Dihitung otomatis oleh LMS"]
        direction TB
        o1["Rapor bulanan"]:::sistem
        o2["Indikator kesiapan<br/>8 butir"]:::sistem
        o3["Usulan SP"]:::sistem
    end

    subgraph DEC["Diputuskan manusia"]
        direction TB
        d1["Pimpinan memfinalkan,<br/>rapor dikirim ke wali"]:::pimpinan
        d2["Guru atau pimpinan<br/>merekomendasikan seleksi"]:::pimpinan
        d3["Pimpinan menyetujui<br/>atau menolak SP"]:::pimpinan
    end

    RS[("Rule set<br/>ambang seleksi")]:::admin

    i1 --> o1
    i2 --> o1
    i3 --> o1
    i4 --> o1
    i1 --> o2
    i2 --> o2
    i3 --> o2
    i4 --> o2
    i5 --> o2
    i4 --> o3
    RS -. dibaca oleh .-> o2
    RS -. dibaca oleh .-> o3
    o1 --> d1
    o2 --> d2
    o3 --> d3

    classDef pimpinan fill:#fee2e2,stroke:#b91c1c,color:#111827
    classDef admin fill:#dbeafe,stroke:#1d4ed8,color:#111827
    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef fmd fill:#ffedd5,stroke:#c2410c,color:#111827
    classDef asrama fill:#ede9fe,stroke:#6d28d9,color:#111827
    classDef siswa fill:#fef9c3,stroke:#a16207,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

---

## 3. Perjalanan status siswa

Setiap siswa punya satu status. Status berubah karena tindakan di LMS, dan setiap perubahan tercatat di riwayat siswa.

```mermaid
stateDiagram-v2
    state "Aktif belajar" as aktif
    state "Direkomendasikan" as rek
    state "Mengikuti seleksi" as sel
    state "Lolos seleksi" as lolos
    state "Pelatihan pemerintah" as latih
    state "Berangkat" as brkt
    state "Di Jepang" as jp
    state "Alumni" as alumni
    state "Berhenti" as stop

    [*] --> aktif: Admin mendaftarkan
    aktif --> rek: Keputusan guru atau pimpinan
    rek --> aktif: Dicabut
    rek --> sel: Didaftarkan ke jadwal seleksi
    sel --> rek: Batal ikut jadwal
    sel --> aktif: Gugur di salah satu tahap
    sel --> lolos: Lolos 8 tahap
    lolos --> latih: Pendalaman materi atau pelatihan Tahap I dan II
    latih --> brkt: Berangkat ke Jepang
    brkt --> jp: Tiba di Jepang
    jp --> alumni: Selesai kontrak atau pulang
    aktif --> stop: Mengundurkan diri
    alumni --> [*]
```

Siswa yang gugur kembali belajar dan bisa ikut jadwal seleksi berikutnya, atau mengulang di angkatan berikutnya dengan NIS yang sama.

---

## 4. Absensi per sesi

```mermaid
flowchart TD
    A(["Guru membuka menu Absensi<br/>atau jadwal di dasbor"]):::guru --> B["Pilih tanggal dan sesi kelas"]:::guru
    B --> C["Pilih bab yang diajarkan"]:::guru
    C --> D["Tandai tiap siswa:<br/>Hadir, Terlambat, Izin, Sakit, Alpa<br/>(tombol 'Semua hadir' untuk mempercepat)"]:::guru
    D --> E["Simpan absensi"]:::guru
    E --> F["Jam belajar, progres bab,<br/>dan persentase kehadiran diperbarui"]:::sistem
    F --> G{"Kehadiran di bawah batas<br/>rule set (saat ini 85%)?"}
    G -- Ya --> H["Muncul di 'Siswa yang perlu perhatian';<br/>butir kehadiran di kesiapan belum hijau"]:::sistem
    G -- Tidak --> I["Masuk rapor bulanan"]:::sistem
    H --> I

    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Pembimbing asrama memakai alur yang sama untuk sesi jisshujikan malam hari.

---

## 5. Ujian dan tryout

```mermaid
flowchart TD
    A["Guru membuat ujian:<br/>pilih format, kelas, jadwal buka-tutup"]:::guru --> B["Soal disusun dari bank soal<br/>(status Draf)"]:::sistem
    B --> C["Guru membuka ujian"]:::guru
    C --> D{"Dikerjakan di mana?"}

    D -- "HP atau PC" --> E["Siswa: Mulai, menjawab soal;<br/>jawaban tersimpan otomatis"]:::siswa
    E --> F{"Kumpulkan,<br/>atau waktu habis"}
    F --> G["Nilai dihitung otomatis"]:::sistem

    D -- Kertas --> H["Guru mencetak soal<br/>dan lembar jawaban"]:::guru
    H --> I["Guru memasukkan jumlah benar<br/>per bagian"]:::guru
    I --> G

    G --> J{"Masih ada sisa percobaan<br/>dan ingin mengulang?"}
    J -- Ya --> E
    J -- Tidak --> K["Nilai terbaik masuk<br/>rapor dan kesiapan"]:::sistem
    K --> L["Ujian ditutup oleh guru atau saat jam tutup;<br/>pembahasan soal terbuka untuk siswa"]:::sistem

    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef siswa fill:#fef9c3,stroke:#a16207,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Selama ujian, pindah ke aplikasi atau tab lain tercatat dan terlihat oleh guru.

---

## 6. Tes fisik (FMD)

```mermaid
flowchart TD
    A["Guru FMD membuka Kebugaran,<br/>pilih kelas, Input hasil tes"]:::fmd --> B["Isi satu tabel untuk sekelas:<br/>lari 2,4 km, push-up, sit-up, tinggi, berat"]:::fmd
    B --> C["Simpan hasil"]:::fmd
    C --> D["Dibandingkan dengan target rule set<br/>(mis. lari maksimal 12:00)"]:::sistem
    D --> E["Grafik tren per siswa<br/>dan ringkasan 'memenuhi x/y' per kelas"]:::sistem
    E --> F["Masuk rapor dan butir 'Tes fisik' di kesiapan"]:::sistem

    classDef fmd fill:#ffedd5,stroke:#c2410c,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

---

## 7. Poin disiplin dan surat peringatan (SP)

```mermaid
flowchart TD
    A["Guru atau pembimbing asrama:<br/>Catat poin"]:::guru --> B["Pilih jenis catatan dari katalog<br/>dan satu atau beberapa siswa"]:::guru
    B --> C["Saldo poin diperbarui<br/>(mulai 30; pelanggaran mengurangi,<br/>prestasi menambah)"]:::sistem
    C --> D{"Saldo mencapai ambang SP?<br/>SP1 di 20, SP2 di 10"}
    D -- Tidak --> E["Tercatat di riwayat poin siswa"]:::sistem
    D -- Ya --> F["LMS mengusulkan SP<br/>(status Diajukan)"]:::sistem
    F --> G{"Pimpinan memutuskan"}
    G -- Setujui --> H["Cetak SP dengan kop lembaga"]:::pimpinan
    G -- Tolak --> I["Usulan ditolak; diusulkan lagi<br/>hanya bila poin turun lebih jauh"]:::sistem

    classDef pimpinan fill:#fee2e2,stroke:#b91c1c,color:#111827
    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Ambang SP diambil dari rule set, jadi bisa diubah di Pengaturan tanpa mengubah program.

---

## 8. Rapor bulanan

```mermaid
flowchart TD
    A["Pilih kelas dan bulan,<br/>buat draf rapor"]:::guru --> B["Terisi otomatis: kehadiran, bahasa Jepang,<br/>matematika, kebugaran, wawancara, disiplin"]:::sistem
    B --> C["Wali kelas menulis catatan<br/>dan target bulan depan"]:::guru
    C --> D["Pimpinan memfinalkan<br/>(per siswa atau sekelas)"]:::pimpinan
    D --> E{"Perlu diperbaiki?"}
    E -- Ya --> F["Buka lagi untuk revisi"]:::pimpinan
    F --> C
    E -- Tidak --> G["Kirim via WhatsApp<br/>atau salin tautan"]:::guru
    G --> H["Wali membuka tautan di HP,<br/>tanpa login"]:::wali
    H --> I["Tercatat 'dibuka wali'<br/>dan masuk log audit"]:::sistem

    classDef pimpinan fill:#fee2e2,stroke:#b91c1c,color:#111827
    classDef guru fill:#dcfce7,stroke:#15803d,color:#111827
    classDef wali fill:#f3f4f6,stroke:#4b5563,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Siswa juga bisa melihat rapornya sendiri setelah final.

---

## 9. Kesiapan dan rekomendasi seleksi

```mermaid
flowchart TD
    A["LMS menghitung 8 butir per siswa:<br/>simulasi matematika, tes fisik, tryout bahasa,<br/>wawancara tiruan, kehadiran, poin disiplin,<br/>dokumen, pra-MCU"]:::sistem --> B{"Warna keseluruhan"}
    B -- Hijau --> C["Muncul di dasbor:<br/>'Indikator hijau, belum diputuskan'"]:::sistem
    B -- "Kuning atau merah" --> D["Siswa dan guru melihat<br/>butir yang belum memenuhi"]:::siswa
    D --> X["Latihan lagi"]:::siswa
    X --> A
    C --> E{"Guru atau pimpinan memutuskan,<br/>wajib menulis alasan"}
    D -. "tetap boleh, dengan alasan" .-> E
    E -- Direkomendasikan --> F["Status siswa: Direkomendasikan;<br/>siap didaftarkan ke jadwal seleksi"]:::pimpinan
    E -- "Belum siap" --> X

    classDef pimpinan fill:#fee2e2,stroke:#b91c1c,color:#111827
    classDef siswa fill:#fef9c3,stroke:#a16207,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Aturan warna: merah bila ada butir merah, kuning bila ada butir yang perlu perhatian, selain itu hijau. Indikator membantu, keputusan tetap di tangan guru atau pimpinan, dan salinan indikator saat itu ikut disimpan.

---

## 10. Seleksi resmi IM Japan (8 tahap)

```mermaid
flowchart TD
    R["Pimpinan atau admin:<br/>Tambah jadwal rekrutmen"]:::admin --> P["Daftarkan peserta<br/>(hanya yang direkomendasikan)"]:::admin
    P --> T["Peserta mengikuti tahap berikutnya<br/>(urutan di bawah diagram)"]
    T --> I["Admin: Input hasil tahap<br/>(lolos atau gugur per peserta)"]:::admin
    I --> D{"Hasil peserta"}
    D -- Gugur --> G["Kembali belajar;<br/>bisa ikut jadwal berikutnya"]:::sistem
    D -- Lolos --> Q{"Sudah tahap 8?"}
    Q -- Belum --> T
    Q -- Sudah --> L["Lolos seleksi"]:::sistem

    classDef admin fill:#dbeafe,stroke:#1d4ed8,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Urutan tahap: **1** Administrasi → **2** Matematika dasar → **3** Pemeriksaan fisik → **4** Ketahanan fisik → **5** Wawancara IM Japan → **6** MCU → **7** Tes bahasa Jepang → **8** Paspor.

Peserta yang gugur tidak lagi muncul di tahap berikutnya. Corong per angkatan di menu Pelacak Seleksi dihitung dari hasil ini.

---

## 11. Setelah lolos sampai alumni

```mermaid
flowchart TD
    L["Lolos seleksi"]:::sistem --> M1

    subgraph ST1["Status: Pelatihan pemerintah"]
        M1["Pendalaman materi"] --> M2["Pelatihan Tahap I"] --> M3["Pelatihan Tahap II"] --> M4["CoE terbit"]
    end

    M4 --> M5

    subgraph ST2["Status: Berangkat"]
        M5["Berangkat ke Jepang"]
    end

    M5 --> M6

    subgraph ST3["Status: Di Jepang"]
        M6["Tiba di Jepang"] -.-> PP["Pindah perusahaan"]
    end

    M6 --> M7

    subgraph ST4["Status: Alumni"]
        M7["Selesai kontrak"] --> M8["Pulang ke Indonesia"] -.-> WU["Memulai wirausaha"]
    end

    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Tiap langkah dicatat admin atau pimpinan dengan tombol **Catat tonggak**, dan status siswa ikut berpindah sesuai kotak besarnya. Garis putus = tonggak yang tidak selalu terjadi. Sertifikat bahasa (JFT-Basic, JLPT) bisa ditambahkan kapan saja.

---

## 12. Akun dan login

```mermaid
flowchart TD
    A["Admin mendaftarkan siswa<br/>(satu per satu atau impor Excel)"]:::admin --> B["Akun dibuat otomatis:<br/>username = NIS, password sementara tampil sekali"]:::sistem
    B --> C{"Usia di bawah 18 tahun?"}
    C -- Ya --> D{"Persetujuan wali<br/>sudah dicatat?"}
    D -- Belum --> E["Akun belum bisa login"]:::sistem
    D -- Sudah --> F["Siswa bisa login"]:::siswa
    C -- Tidak --> F
    F --> G{"Dinonaktifkan manual<br/>oleh admin atau pimpinan?"}
    G -- Ya --> H["Tidak bisa login,<br/>dikeluarkan dari semua perangkat"]:::sistem
    G -- Tidak --> I["Memakai LMS sesuai perannya"]:::siswa

    classDef admin fill:#dbeafe,stroke:#1d4ed8,color:#111827
    classDef siswa fill:#fef9c3,stroke:#a16207,color:#111827
    classDef sistem fill:#f8fafc,stroke:#64748b,color:#111827,stroke-dasharray:5 4
```

Akun staf dibuat di **Pengaturan → Pengguna** dengan alur serupa (password sementara tampil sekali). Akun tidak pernah dihapus, hanya dinonaktifkan, supaya riwayat tetap utuh.
