# 03 — Skema Database

Skema ini menjadi kontrak data LMS. Migrasinya ada di `database/migrations/`, modelnya di `app/Models/`, dan nilai-nilai pilihan (enum) di `app/Enums/`.

Konvensi:

- Nama tabel dan kolom memakai **bahasa Inggris** (konvensi Laravel). **Nilai** enum memakai **bahasa Indonesia** (mis. `aktif`, `hadir`), dengan label tampilan di kelas enum.
- Semua migrasi harus berjalan di **SQLite** (lokal) dan **MySQL/MariaDB** (cPanel).
- Kolom `is_sample = true` menandai **konten contoh/mock**. Konten ini dihapus atau diganti saat data asli LPK masuk (K-010).
- Ambang, jadwal, dan kurikulum disimpan sebagai **data**, bukan kode (K-023, K-030, K-011).

## Diagram relasi inti

```mermaid
erDiagram
    programs ||--o{ batches : punya
    programs ||--o{ rule_sets : punya
    programs ||--o{ curriculum_units : punya
    batches ||--o{ classrooms : punya
    schedule_templates ||--o{ schedule_slots : berisi
    classrooms }o--|| schedule_templates : memakai
    students ||--o{ enrollments : ikut
    batches ||--o{ enrollments : menampung
    classrooms ||--o{ enrollments : menampung
    students ||--o{ guardians : punya
    students ||--o{ consents : memberi
    classrooms ||--o{ class_sessions : punya
    class_sessions ||--o{ attendances : mencatat
    students ||--o{ attendances : hadir
    curriculum_units ||--o{ unit_items : berisi
    exam_blueprints ||--o{ exams : dipakai
    exams ||--o{ exam_questions : berisi
    questions ||--o{ exam_questions : dipilih
    exams ||--o{ exam_attempts : dikerjakan
    exam_attempts ||--o{ exam_answers : berisi
    students ||--o{ exam_attempts : mengerjakan
    students ||--o{ fitness_tests : diukur
    students ||--o{ interview_sessions : diwawancara
    discipline_rules ||--o{ discipline_records : dipakai
    students ||--o{ discipline_records : mendapat
    students ||--o{ warning_letters : menerima
    students ||--o{ readiness_reviews : dinilai
    recruitment_rounds ||--o{ selection_participations : diikuti
    students ||--o{ selection_participations : ikut
    selection_participations ||--o{ selection_stage_results : punya
    students ||--o{ journey_milestones : melewati
    students ||--o{ language_certificates : memiliki
    students ||--o{ report_cards : menerima
    users ||--o| students : login_sebagai
```

## Daftar tabel

Kolom `id`, `created_at`, `updated_at` ada di semua tabel kecuali disebut lain. `fk` = foreign key.

### Pengguna dan pengaturan

**users** — akun login (staf dan siswa)

| Kolom                                  | Tipe               | Catatan                                                                                            |
| -------------------------------------- | ------------------ | -------------------------------------------------------------------------------------------------- |
| name                                   | string             |                                                                                                    |
| username                               | string, unik       | dipakai login; NIS untuk siswa                                                                     |
| email                                  | string, null, unik | opsional (siswa sering tidak punya)                                                                |
| phone                                  | string, null       |                                                                                                    |
| role                                   | string             | `pimpinan`, `admin`, `guru`, `pembimbing_asrama`, `siswa`                                          |
| is_active                              | bool               | akun nonaktif tidak bisa login                                                                     |
| deactivated_at                         | datetime, null     | diisi saat dinonaktifkan manual dari halaman Pengguna; mengalahkan aturan persetujuan wali (K-099) |
| deactivated_reason                     | string, null       | alasan nonaktif manual                                                                             |
| email_verified_at                      | datetime, null     | bawaan Laravel, belum dipakai                                                                      |
| last_login_at                          | datetime, null     |                                                                                                    |
| password, remember_token, two_factor_* |                    | bawaan Fortify                                                                                     |

**settings** — pengaturan lembaga (key-value)

| Kolom | Tipe         | Catatan                                                           |
| ----- | ------------ | ----------------------------------------------------------------- |
| key   | string, unik | mis. `institution.name`, `institution.nib`, `privacy.pic_user_id` |
| value | json, null   |                                                                   |

Kunci yang dipakai: `institution.name`, `institution.legal_name`, `institution.address`, `institution.license`, `institution.nib`, `institution.accreditation`, `institution.vin` (kop rapor dan SP, K-100); `privacy.pic_user_id` (id akun penanggung jawab data, kosong = pimpinan; menggantikan `privacy.pic_role`); `privacy.consent_version`; `notifications.whatsapp_mode`.

### Program dan akademik

**programs** — program pelatihan

| Kolom          | Tipe           | Catatan                                  |
| -------------- | -------------- | ---------------------------------------- |
| code           | string, unik   | `IM_JAPAN`, `CAREGIVER`, `TOKUTEI_GINOU` |
| name           | string         |                                          |
| description    | text, null     |                                          |
| status         | string         | `aktif`, `draf`, `nonaktif`              |
| target_levels  | json, null     | mis. `["JFT_A1","JLPT_N5"]`              |
| duration_weeks | smallint, null | IM Japan: 17                             |
| sort_order     | smallint       |                                          |

**rule_sets** — ambang seleksi bertanggal (K-023)

| Kolom                            | Tipe             | Catatan                             |
| -------------------------------- | ---------------- | ----------------------------------- |
| program_id                       | fk programs      |                                     |
| name                             | string           | mis. "Standar IM Japan 2026"        |
| source                           | string, null     | mis. "imjapan.id; BPVP Padang 2026" |
| effective_from / effective_until | date / date null |                                     |
| is_active                        | bool             | satu aktif per program              |
| rules                            | json             | kunci di bawah                      |
| notes                            | text, null       |                                     |

Kunci `rules` (semua bisa diubah admin):

| Kunci                                                                 | Bawaan IM Japan 2026 | Arti                                                             |
| --------------------------------------------------------------------- | -------------------- | ---------------------------------------------------------------- |
| `math.questions` / `math.minutes` / `math.min_correct`                | 50 / 30 / 35         | tes matematika                                                   |
| `math.internal_target`                                                | 38                   | target internal LPK (margin)                                     |
| `fitness.run_distance_m` / `fitness.run_max_seconds`                  | 2400 / 720           | lari pria                                                        |
| `fitness.push_up_min` / `fitness.sit_up_min`                          | 35 / 25              |                                                                  |
| `body.height_min_cm` / `body.weight_min_kg`                           | 158 / 50             |                                                                  |
| `age.min_sma_months` / `age.min_smk_months` / `age.max_years`         | 222 / 216 / 26       | 18 th 6 bln, 18 th, 26 th                                        |
| `language_test.max_attempts` / `language_test.pass_percent`           | 3 / 70               | 1 tes + 2 ulang; ambang internal                                 |
| `discipline.start_points` / `discipline.sp1_at` / `discipline.sp2_at` | 30 / 20 / 10         | `sp3_at` opsional (K-084)                                        |
| `interview.ready_average` / `interview.min_score`                     | 3,5 / 2              | wawancara "Siap" (Fase 1C, K-081)                                |
| `attendance.min_percent`                                              | 85                   | syarat kesiapan                                                  |
| `readiness.recent_simulations`                                        | 3                    | jumlah simulasi terakhir yang dinilai                            |
| `readiness.required_documents`                                        | 9 jenis dokumen      | daftar nilai `DocumentType` wajib terverifikasi (Fase 1D, K-090) |

**batches** — angkatan

| Kolom                      | Tipe             | Catatan                               |
| -------------------------- | ---------------- | ------------------------------------- |
| program_id                 | fk programs      |                                       |
| number                     | int              | unik per program, mis. 140            |
| name                       | string, null     | mis. "Angkatan 140"                   |
| registration_opens_on      | date, null       |                                       |
| starts_on / planned_end_on | date / date null |                                       |
| status                     | string           | `direncanakan`, `berjalan`, `selesai` |
| crm_batch_ref              | string, null     | integrasi CRM (Segera Hadir)          |
| notes                      | text, null       |                                       |

**schedule_templates** — template jadwal (K-030)

| Kolom       | Tipe       | Catatan |
| ----------- | ---------- | ------- |
| program_id  | fk, null   |         |
| name        | string     |         |
| description | text, null |         |
| is_default  | bool       |         |

**schedule_slots** — slot dalam template

| Kolom                | Tipe         | Catatan                     |
| -------------------- | ------------ | --------------------------- |
| schedule_template_id | fk           |                             |
| day_of_week          | tinyint      | ISO: 1 = Senin … 7 = Minggu |
| starts_at / ends_at  | time         |                             |
| session_type         | string       | lihat enum `SessionType`    |
| label                | string, null | mis. "Sesi 1"               |
| audience             | string       | `kelas` atau `asrama`       |
| is_tentative         | bool         | slot "belum fix"            |
| notes                | string, null |                             |
| sort_order           | smallint     |                             |

**classrooms** — kelas dalam angkatan

| Kolom                | Tipe           | Catatan                                                                |
| -------------------- | -------------- | ---------------------------------------------------------------------- |
| batch_id             | fk batches     |                                                                        |
| name                 | string         | mis. "140-A"                                                           |
| shift                | string         | `pagi`, `siang`, `penuh`; hanya label, slot mengikuti template (K-035) |
| homeroom_teacher_id  | fk users, null | guru wali                                                              |
| schedule_template_id | fk, null       |                                                                        |
| capacity             | smallint, null |                                                                        |
| is_active            | bool           |                                                                        |

### Siswa

**students**

| Kolom                                    | Tipe                 | Catatan                                                     |
| ---------------------------------------- | -------------------- | ----------------------------------------------------------- |
| user_id                                  | fk users, null, unik | akun login siswa                                            |
| nis                                      | string, unik         | nomor induk siswa, mis. `1410001`                           |
| full_name, nickname                      | string               |                                                             |
| gender                                   | string               | `L`, `P`                                                    |
| birth_place, birth_date                  | string/date, null    | usia < 18 → wajib persetujuan wali (K-042)                  |
| phone, email, address, province, regency | null                 |                                                             |
| education_level                          | string               | `SMA`, `SMK_TEKNIS`, `SMK_NONTEKNIS`, `D3`, `S1`, `LAINNYA` |
| education_major, graduation_year         | null                 |                                                             |
| initial_height_cm, initial_weight_kg     | decimal, null        | saat masuk                                                  |
| lives_in_dorm                            | bool                 |                                                             |
| lifecycle_status                         | string               | enum `LifecycleStatus` (K-004)                              |
| target_level                             | string, null         | mis. `JFT_A1` (K-005)                                       |
| photo_path                               | string, null         | penyimpanan privat                                          |
| crm_lead_id, lead_source                 | string, null         | integrasi CRM (Segera Hadir)                                |
| joined_on                                | date, null           |                                                             |
| notes                                    | text, null           |                                                             |
| deleted_at                               | datetime, null       | soft delete                                                 |

**guardians** — wali: `student_id`, `name`, `relationship` (`ayah`, `ibu`, `istri`, `suami`, `saudara`, `wali`), `phone`, `address`, `is_primary`.

**consents** — persetujuan (UU PDP): `student_id`, `type` (`data_pribadi`, `kontak_wali`, `notifikasi_whatsapp`, `publikasi_hasil`, `persetujuan_wali_minor`), `version`, `granted`, `granted_by_name`, `granted_by_relationship`, `granted_at`, `revoked_at`, `recorded_by`, `notes`.

**enrollments** — siswa × angkatan: `student_id`, `batch_id`, `classroom_id` (null), `enrolled_on`, `status` (`aktif`, `selesai`, `berhenti`, `pindah`), `is_repeat`, `ended_on`, `end_reason`. Unik per (`student_id`, `batch_id`).

**student_status_logs** — riwayat status: `student_id`, `from_status`, `to_status`, `reason`, `changed_by`, `changed_at`.

**student_documents** — checklist dokumen (K-041): `student_id`, `document_type` (enum `DocumentType`), `status` (`belum`, `ada`, `terverifikasi`, `ditolak`), `file_path`, `verified_by`, `verified_at`, `notes`. Unik per (`student_id`, `document_type`).

**medical_checks** — status kesehatan saja (K-040): `student_id`, `type` (`pra_mcu`, `pemeriksaan_fisik`, `mcu_resmi`), `checked_on`, `result` (`lolos`, `tindak_lanjut`, `tidak_lolos`), `summary` (ringkas, tanpa hasil lab), `recorded_by`.

### Kurikulum dan kehadiran

**curriculum_units** — bab: `program_id`, `code` (`KANA-H`, `KANA-K`, `BAB-01` … `BAB-35`), `sequence`, `level` (0 = kana, 1–3 = tingkat), `title`, `title_ja`, `summary`, `can_do`, `target_cefr`, `is_selection_critical`, `estimated_sessions`, `is_sample`. Unik per (`program_id`, `code`).

**unit_items** — isi bab: `curriculum_unit_id`, `type` (`kosakata`, `pola_kalimat`, `kanji`, `ungkapan`), `term_ja`, `reading`, `romaji`, `meaning_id`, `example_ja`, `example_id`, `audio_path`, `sort_order`.

**class_sessions** — sesi nyata: `classroom_id` (null untuk sesi asrama), `schedule_slot_id`, `session_date`, `starts_at`, `ends_at`, `session_type`, `audience`, `curriculum_unit_id`, `teacher_id`, `topic`, `status` (`terjadwal`, `selesai`, `batal`), `notes`. `batal` dipakai untuk libur/pembatalan per tanggal (K-036); sesi jadi `selesai` saat absensinya disimpan. Kueri rentang tanggal memakai scope `ClassSession::onDates($dari, $sampai)`, bukan `whereBetween` dengan string tanggal: SQLite menyimpan kolom `date` sebagai `Y-m-d 00:00:00` sehingga hari terakhir terlewat.

**attendances**: `class_session_id`, `student_id`, `status` (`hadir`, `terlambat`, `izin`, `sakit`, `alpa`), `note`, `recorded_by`, `recorded_at`. Unik per (`class_session_id`, `student_id`).

### Penilaian

**questions** — bank soal: `program_id`, `curriculum_unit_id`, `category` (enum `QuestionCategory`), `type` (`pilihan_ganda`, `isian`), `prompt` (mendukung furigana `{漢字|かんじ}`), `prompt_audio_path`, `audio_source` (`berkas` = rekaman LPK, `tts` = dibacakan mesin dari `audio_script`; K-013), `audio_script` (naskah Jepang untuk TTS sekaligus transkrip), `image_path`, `options` (json `[{"key":"A","text":"…"}]`), `answer_key` (jawaban seperti tertulis di kunci, mis. `6.016,2`), `accepted_answers` (json, bentuk lain yang juga benar, mis. `["21/50"]`), `numeric_tolerance` (bila diisi, jawaban isian dibandingkan sebagai angka dengan toleransi ini; format angka Indonesia `1.234,5`), `answer_unit` (satuan di samping kotak jawaban, mis. `dm`, `m²`), `explanation`, `difficulty` (1–3), `tags` (json; soal matematika: `{"paket":"A","nomor":1,"topik":"penjumlahan"}`), `is_sample`, `created_by`.

**exam_blueprints** — format tes (K-020): `program_id`, `code` (unik), `name`, `kind` (enum `ExamKind`), `description`, `duration_minutes`, `pass_percent`, `scoring_mode` (`persentase`, `skala_jft`, `skala_jlpt`), `navigation` (`bebas`, `terkunci_per_bagian`), `audio_play_limit`, `shuffle_questions`, `shuffle_options`, `sections` (json: `[{"name","categories","question_count","minutes","topics"?}]`; `topics` menyaring soal berdasarkan `tags.topik`, dipakai tes matematika agar urutan topiknya sama dengan lembar tes LPK), `is_active`.

**exams** — jadwal ujian: `exam_blueprint_id`, `classroom_id`, `batch_id`, `title`, `mode` (`cbt`, `kertas`, `campuran`), `opens_at`, `closes_at`, `status` (`draf`, `dibuka`, `ditutup`; K-070), `max_attempts` (Fase 1B; bawaan tryout dari rule set `language_test.max_attempts`, lainnya 1; K-075), `created_by`. Siswa melihat ujian lewat scope `Exam::forStudent()` (kelasnya, atau angkatannya bila `classroom_id` kosong).

**exam_questions**: `exam_id`, `question_id`, `section_index`, `sort_order`, `points`. Unik per (`exam_id`, `question_id`).

**exam_attempts**: `exam_id`, `student_id`, `attempt_no`, `mode` (`cbt`, `kertas`), `started_at`, `deadline_at` (timer server = min(mulai + durasi, `exams.closes_at`); K-071), `submitted_at`, `status` (`berlangsung`, `selesai`, `kedaluwarsa` = waktu habis sebelum dikumpulkan), `score_raw`, `score_max`, `score_percent`, `score_scaled`, `passed`, `section_scores` (json `[{"index","name","correct","total"}]`, dalam poin), `tab_switch_count`, `current_section` + `section_started_at` (Fase 1B; posisi siswa pada navigasi terkunci per bagian, K-072), `entered_by` (untuk mode kertas). Unik per (`exam_id`, `student_id`, `attempt_no`): ketukan ganda "Mulai" tidak membuat dua percobaan.

**exam_answers**: `exam_attempt_id`, `question_id`, `answer`, `is_correct` (diisi saat dinilai), `audio_plays` (dihitung server, dibatasi `exam_blueprints.audio_play_limit`; K-073), `answered_at`. Unik per (`exam_attempt_id`, `question_id`); baris bisa ada tanpa `answer` bila siswa hanya memutar audio.

**fitness_tests**: `student_id`, `tested_on`, `test_type` (enum `FitnessTestType`), `value`, `unit` (`detik`, `kali`, `cm`, `kg`), `recorded_by`, `notes`. Satu baris per (siswa, jenis tes, tanggal): input massal memperbarui baris yang ada dan sel kosong menghapusnya (K-080). Lari disimpan dalam detik.

**interview_sessions**: `student_id`, `interviewer_id`, `conducted_on`, `scores` (json `{"penampilan","sikap","komunikasi","motivasi","rencana_wirausaha","pengetahuan_program"}`, masing-masing 1–5), `total_score` (rata-rata, 2 desimal), `result` (`siap`, `perlu_latihan`; dihitung dari rule set, K-081), `feedback`.

### Disiplin

**discipline_rules** — katalog: `program_id`, `type` (`pelanggaran`, `prestasi`), `code` (unik), `name`, `points` (negatif untuk pelanggaran), `severity` (`ringan`, `sedang`, `berat`), `applies_to` (`kelas`, `asrama`, `umum`), `is_active`.

**discipline_records**: `student_id`, `discipline_rule_id`, `occurred_on`, `points` (salinan saat kejadian), `note`, `recorded_by`.

**warning_letters** — SP: `student_id`, `level` (`SP1`, `SP2`, `SP3`), `points_at_issue`, `reason`, `status` (`diajukan`, `disetujui`, `ditolak`), `proposed_by` (null = diusulkan sistem), `approved_by` (pimpinan **yang memutuskan**, juga saat menolak), `decided_at`, `issued_on` (tanggal SP terbit, diisi saat disetujui), `decision_note` (string 500, null; wajib saat menolak, Fase 1C, migrasi `2026_12_10_100001`). Usulan dibuat otomatis saat saldo mencapai ambang (K-084).

### Kesiapan, seleksi, dan alumni

**readiness_reviews** — keputusan rekomendasi (K-024, K-090): `student_id`, `enrollment_id`, `indicator` (`hijau`, `kuning`, `merah`), `indicator_snapshot` (json per butir: `{"simulasi_matematika": {"status": "good", "value": "36, 37, 38"}, …}`; `status` = `good`, `warning`, `bad`, `none`; 8 butir), `decision` (`direkomendasikan`, `belum_siap`), `reason`, `reviewed_by`, `reviewed_at`.

**recruitment_rounds** — jadwal rekrutmen resmi: `program_id`, `name`, `location`, `organizer`, `registration_deadline`, `test_starts_on`, `rule_set_id`, `status` (`dibuka`, `berjalan`, `selesai`), `notes`.

**selection_participations**: `student_id`, `recruitment_round_id`, `status` (`terdaftar`, `berjalan`, `lolos`, `gugur`, `mundur`), `failed_stage`, `registered_on`, `finished_on`, `notes`. Unik per (`student_id`, `recruitment_round_id`).

**selection_stage_results**: `selection_participation_id`, `stage` (enum `SelectionStage`, 8 tahap), `attempt_no`, `held_on`, `result` (`menunggu`, `lolos`, `gugur`), `score`, `notes`, `recorded_by`.

**journey_milestones** — perjalanan pasca-seleksi: `student_id`, `type` (enum `MilestoneType`), `occurred_on`, `details` (json: perusahaan, prefektur, sektor), `notes`, `recorded_by`.

**language_certificates**: `student_id`, `test` (`jft_basic`, `jlpt`, `lainnya`), `level` (`A1`, `A2.1`, `A2.2`, `N5`, `N4`, …), `score`, `test_date`, `file_path`, `verified_by`.

### Rapor dan audit

**report_cards** — rapor bulanan (K-025): `student_id`, `enrollment_id`, `classroom_id`, `period` (tanggal 1 bulan itu), `status` (`draf`, `final`, `terkirim`), `data` (json snapshot), `teacher_note`, `next_target`, `finalized_by`, `finalized_at`, `sent_at`, `viewed_at` (timestamp, null; pertama kali wali membuka tautan, Fase 1D, migrasi `2026_12_10_200001`, K-088), `pdf_path` (belum dipakai; PDF dibuat dari browser, K-087). Unik per (`student_id`, `period`). `data` kosong selama draf dan berisi salinan beku saat final (`version`, `period`, `student`, `attendance`, `language`, `math`, `fitness`, `interview`, `discipline`, `generatedAt`; dibangun oleh `App\Support\Reports\MonthlyReport`, K-087).

**audit_logs** — jejak akses data sensitif dan keputusan (K-043): `user_id`, `action`, `subject_type`, `subject_id`, `properties` (json), `ip_address`, `user_agent`, `created_at`. Nama dan jenis tiap `action` (akses / keputusan / perubahan) ada di `App\Support\Audit\AuditCatalog` (K-095). Subjek keputusan selalu siswa; subjek lain: rapor, jadwal rekrutmen, kelas, angkatan, katalog poin. `user_id` kosong untuk wali yang membuka rapor lewat tautan. Catatan demo bertanda `user_agent` "Data demo (dibuat seeder)" (K-097). Fase 1E tidak mengubah tabel.

### Tabel bawaan Laravel

`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`.

## Enum (app/Enums)

| Enum               | Nilai                                                                                                                             |
| ------------------ | --------------------------------------------------------------------------------------------------------------------------------- |
| `UserRole`         | pimpinan, admin, guru, pembimbing_asrama, siswa                                                                                   |
| `LifecycleStatus`  | aktif, direkomendasikan, seleksi, lolos_seleksi, pelatihan_pemerintah, berangkat, di_jepang, alumni, berhenti                     |
| `SessionType`      | bahasa, kaiwa, fmd_matematika, fmd_fisik, fmd_wawancara, jisshujikan, tryout, lainnya                                             |
| `AttendanceStatus` | hadir, terlambat, izin, sakit, alpa                                                                                               |
| `FitnessTestType`  | lari_2400m, lari_1500m, push_up, sit_up, tinggi_badan, berat_badan                                                                |
| `SelectionStage`   | administrasi, matematika, pemeriksaan_fisik, ketahanan_fisik, wawancara, mcu, bahasa_jepang, paspor                               |
| `MilestoneType`    | pendalaman_materi, tahap_1, tahap_2, coe_terbit, berangkat, tiba_di_jepang, pindah_perusahaan, selesai_kontrak, pulang, wirausaha |
| `ExamKind`         | kuis_bab, tryout_imjapan, simulasi_matematika, jft_basic, jlpt_n5, jlpt_n4, lainnya                                               |
| `QuestionCategory` | kana, kosakata, tata_bahasa, membaca, menyimak, ungkapan, matematika, pengetahuan_program                                         |
| `DocumentType`     | ktp, kk, akta_lahir, ijazah, ak1, akun_siapkerja, izin_orang_tua, surat_pernyataan, pas_foto, skck, paspor                        |
