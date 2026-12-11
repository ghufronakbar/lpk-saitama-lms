# LMS Feature Sets, Comparable Products & Technology Options for an IM Japan LPK (LPK Saitama) — as of December 2026

Scope note: research run 8 Dec 2026. Prices are quoted with currency and the date or snapshot the source gave. "Vendor claim" means the vendor's own marketing page says it. Nobody independently checked it. Several vendor sites could not be fetched (rate-limited or JS-only); this is flagged where it matters.

---

## 1. Comparable products: LPK / sending-organization systems and Japanese-learning platforms with classroom features

### Takeaway

A small Indonesian "LPK/SO management SaaS" niche exists (Honbu OS, LPKKU, Saikone, Gakkou Hub). They focus on administration: registration, batches (gelombang/angkatan), documents/visa, installments, placement. Of these, only Honbu OS publicly lists the training-domain features LPK Saitama needs: teacher attendance on phone, monthly report cards with charts, a discipline-point system, and physical test logging. None of them shows a serious Japanese-specific LMS/CBT engine (audio listening tryouts, furigana, SRS). Japanese-learning platforms (JF Minato, Bunpro, government apps) give content and self-study, with little or no institution/batch management.

### Cited Findings

**Indonesian LPK / SO management SaaS**

- **Honbu OS (KONSINUS)**, "Aplikasi Manajemen LPK dan SO Jepang". Vendor-listed features:
    - Self-registration into a "gelombang". Document verification logs who checked and when. Applicants are gated from tests until documents are verified. Blacklist name/DOB match alerts staff.
    - Teachers fill attendance from their phone. Monthly per-student report card (raport) with per-component scores, progress chart, teacher notes and next-month targets. Class reports per gelombang printable as PDF.
    - Physical test records per applicant: height, weight, push-up, 2 km run. Automatic make-up test scheduling.
    - Discipline: every student starts with 30 points. Violations deduct points, and very serious violations zero them. Warning letters trigger at 20 points (SP1) and 10 points (SP2) and need staff approval; letters are printable. Students request leave (izin) via the portal.
    - Job orders for Magang and Tokutei Ginou with quotas. Rirekisho/CV generator to PDF. COE/visa pipeline with warnings. Dana talang / installment tracking. Invoices in IDR or JPY. Post-departure status tracking.
    - Student portal changes view by phase (Pendaftar → Seleksi → Siswa didikan → Penyaluran → Di Jepang). Seven roles; teachers see only their gelombang.
    - WhatsApp is only a button that opens WA with a prefilled message; staff send it manually. No separate mobile app (mobile browser). Price "dibicarakan setelah pemetaan alur" (not published).
    - [konsinus.com/produk/honbu-os](https://konsinus.com/produk/honbu-os) (vendor claim)
- **LPKKU** calls itself "Platform Operasional LPK #1 di Indonesia", an all-in-one SaaS. A search snippet reports a student pipeline from registration to "siap magang", bulk invoices per angkatan/batch, and a free Starter plan capped at 25 students and 2 staff users. [lpkku.com](https://www.lpkku.com/) (vendor claim; the site returned HTTP 429 twice, so details could not be checked directly)
- **Saikone**: online Japanese-language modules LPKs can adapt, "6+ modules", student administration, finance, and job matching to Kumiai (partners can view candidate profiles).
    - Pricing (IDR, as on the site Dec 2026): first year Rp 2.500.000/yr (Rp 1.000.000 partnership fee + 5 students × Rp 300.000). Later years Rp 5.000.000/yr, waived if the LPK has 350 students on the system within a year.
    - The page does not mention quizzes, JLPT/JFT tryouts, attendance or a mobile app.
    - [saikone.com](https://saikone.com/) (vendor claim)
- **Gakkou Hub ("SIM-LPK", elpargakkou.com)** is titled "Enterprise Vocational Ecosystem". Search snippets claim attendance, registration and visa monitoring. The fetched page held only a title (JS-rendered), so features could not be verified. [elpargakkou.com](https://elpargakkou.com/) (unverified vendor claim)
- **SEVIMA Edlink Business** is a general Indonesian LMS, not LPK-specific. One tier lists "Presensi Biometrik Wajah berbasis AI Deeplearning" and online exam proctoring; enterprise pricing is on request. [sevima.com/edlink-business](https://sevima.com/edlink-business/) (vendor claim)
- **Open-source/student prototypes:**
    - "Yuuki Portal" (LPK Yuuki): admin/sensei/student roles, training management, document verification, evaluation progress. Plain HTML/CSS/JS. [GitHub arell74](https://github.com/arell74/Sistem-Informasi-Manajemen-LPK)
    - LPK CIJ: Japanese learning app with Zoom classes, interactive materials, practice questions, progress tracking. [GitHub kiyerivia](https://github.com/kiyerivia/lpkcitraindotechjaya)
    - A Laravel-based website for Indonesian interns in Ibaraki, built to an LPK owner's needs, is noted in Indonesian academic repositories. [search results; repository.dinamika.ac.id / unesa](https://ejournal.unesa.ac.id/index.php/jinacs/article/download/59570/46182)
- **Academic Indonesian prototypes:** a QR-code web attendance system for a course institution (LKP Al Azka Pringsewu) records presence in real time. [tapisberseri.ubl.ac.id](https://tapisberseri.ubl.ac.id/index.php/jpmtapisberseri/article/download/155/119/1028). A mobile JLPT N4 test app also exists (Universitas Dinamika, 2022). [repository.dinamika.ac.id](https://repository.dinamika.ac.id/id/eprint/6341/2/18390100037%20-%202022%20-%20UNIVERSITASDINAMIKA.pdf)
- **Observed LPK practice:** LPK INNA Padang uses a "Japanese Conversation" app for self-practice of speaking. One journal notes many LPKs do not teach to the syllabus their management wrote. [ejournal.undip.ac.id (Harmoni)](https://ejournal.undip.ac.id/index.php/harmoni/article/download/46594/21680)

**Japanese-learning platforms and government apps**

- **Embassy of Japan (Surabaya) "Bahasa Jepang di Lapangan"**: smartphone app for interns to learn workplace Japanese during courses and the internship. As of April 2025 it covers 6 job types (e.g., machinery & metal, food manufacturing, construction). [surabaya.id.emb-japan.go.jp PDF](https://www.surabaya.id.emb-japan.go.jp/files/100836666.pdf)
- **OTIT "On-site Japanese language" app**: free. Teaches words and conversations used at technical-intern work sites. It is a learning tool, not an LMS or attendance system. [mhlw.go.jp / OTIT materials](https://www.mhlw.go.jp/content/11800000/001767773.pdf)
- **JF Japanese e-Learning Minato (Japan Foundation)**: self-study and tutor-supported courses (assignments, evaluations, live lessons) plus a "Course for Teachers". Institutions submit an application form before use and a feedback sheet after. No roster, class-group or progress dashboard for institutional teachers was found in public docs. [jpf.go.jp newsletter](https://www.jpf.go.jp/e/project/japanese/teach/tsushin/news/202204.html); [JF Kansai e-learning PDF](https://www.jpf.go.jp/e/kansai/resource/pdf/e-learning.pdf); [Minato User Guide](https://minato-jf.jp/Guide)
- **Bunpro (teacher page)**: grammar/vocab platform combining guided lessons, SRS review, textbook-aligned study paths and teacher progress tracking. [bunpro.jp/teacher](https://bunpro.jp/teacher) (vendor claim)
- **Vietnam context**: Vietnam is the largest sending country, with >200,000 Vietnamese interns in Japan as of late 2024. Pre-departure Japanese courses run in satellite schools (12 schools, ~4,500 students in one JICA-linked programme). No Vietnamese or Philippine sending-organization LMS product was found in English-language searches. [dtinews.dantri.com.vn](https://dtinews.dantri.com.vn/print/20250710111709955.htm); [moj.go.jp ISA PDF](https://www.moj.go.jp/isa/content/930003310.pdf)

### Inferences

- **Feature map from comparables:** Honbu OS is the closest functional benchmark. Its discipline model (start at 30 points; SP1 at ≤20, SP2 at ≤10; staff approval) and physical log (push-up, 2 km run, height/weight) are ready templates for LPK Saitama's "poin pelanggaran" and fitness modules. Its phase-based student portal mirrors the CRM → LMS handover (lead → enrolled → batch → departure).
- **The gap in this market:** Japanese-specific learning features (audio CBT tryouts modelled on JFT-Basic/JLPT/IM Japan tests, furigana, SRS, speaking/interview practice, AI feedback). The existing LPK SaaS players are admin-first, so a custom LMS can stand out on learning features.
- **Integration fit:** LPK Saitama already owns the CRM side (leads → payment → angkatan) in Laravel. Buying an LPK SaaS like LPKKU/Honbu would duplicate that pipeline and split data. Buying one only for the LMS part is not possible, because none of them exposes a documented API or SSO.
- **Possible tie-in:** the OTIT/Embassy workplace-Japanese apps are free and could be linked as supplementary content rather than rebuilt.

### Gaps

- LPKKU and Gakkou Hub could not be fetched (HTTP 429 / JS-only); their pricing and LMS/CBT depth are unverified.
- No public Play Store install counts or reviews were checked for any LPK SaaS.
- Searches in Vietnamese or Tagalog (e.g., "phần mềm quản lý du học Nhật", "quản lý thực tập sinh") were not run. Southeast Asian sending-organization software remains unknown.
- Renshuu, Marugoto+ and other platforms' classroom features were not confirmed (the search returned nothing relevant).

---

## 2. Build vs buy: Moodle, Canvas, Open edX, Chamilo, Google Classroom, Laravel LMS packages

### Takeaway

Moodle is the only off-the-shelf option with Japanese-specific plugins (furigana), a mature quiz engine, an offline-capable mobile app and LTI/REST integration points. It is PHP/MySQL, the same stack family as the CRM, but it is a separate app with its own users, UI and data model. Canvas OSS and Open edX are too heavy to run for a single LPK. Google Classroom likely requires formal accreditation and has no domain features. Laravel LMS starters on GitHub are mostly hobby-grade.

A "custom Laravel LMS module inside or beside the CRM" gives shared auth, a shared MySQL database and native batch/discipline/fitness features. The cost is building the quiz/CBT engine and the Japanese UI yourself. A hybrid is also viable: custom Laravel for operations (attendance, discipline, fitness, journals, reports) plus Moodle via LTI/REST for content and quizzes.

### Cited Findings

**Moodle**

- **Ruby (furigana) filter `filter_ruby`** by Adam Jenkins (WiseCat), for Moodle 4.5 to 5.3.
    - Adds furigana anywhere Moodle filters text (pages, forum posts, quiz questions).
    - Display modes: every occurrence, first occurrence, hover, or a reader-controlled "Furigana" toggle button that remembers each user's choice.
    - Reading sources, in priority order: inline markup → word lists (activity → course → category → site) → four optional school-level dictionaries.
    - Matching is exact: 忘れる does not match 忘れました, because no morphological analyser is available to the plugin.
    - Filtered output is not cached; the filter runs on every render.
    - Companion TinyMCE plugin `tiny_ruby` turns 漢字 into `{漢字|かんじ}`. The older `atto_ruby` (2015, Moodle 2.8/2.9) is obsolete.
    - [docs.moodle.org/en/Ruby_filter](https://docs.moodle.org/en/Ruby_filter); [moodle.org atto_ruby](https://moodle.org/plugins/atto_ruby/v1.0/9129); [packagist tiny_ruby](https://packagist.org/packages/adamjenkins/moodle-tiny_ruby)
- **Safe Exam Browser (SEB) in the Moodle quiz.** Moodle sends a Config Key header (SHA256 of the config + URL). Minimum SEB versions for Config Key: macOS 2.1.5pre2, Windows 2.4, iOS 2.1.16. Android is not listed. An SEB config file can also be handed to students by other means. [docs.moodle.org Safe_Exam_Browser](https://docs.moodle.org/en/Safe_Exam_Browser)
- **Moodle app offline**
    - Most resources and activities can be downloaded (except URL, Chat, External tool). Large-file warnings trigger at ≥20 MB on Wi-Fi and ≥2 MB on mobile data. External content such as YouTube is not downloaded. SCORM/H5P packages download by default in newer versions.
    - A quiz can be attempted offline only if it has no time limit and uses deferred-feedback behaviour (newer versions also require sequential navigation). Quiz/Lesson offline mode has been disabled by default since 4.0.
    - Sync: Android can sync in the background; iOS must be in the foreground. Users can restrict sync to Wi-Fi.
    - [docs.moodle.org Moodle_app_offline_features](https://docs.moodle.org/en/Moodle_app_offline_features)
- **Integration: "Publish as LTI tool"** (LTI 1.3 / LTI Advantage). Moodle exposes selected courses to an external platform. Security is OAuth 2.0 + OpenID Connect; grade and user sync run as scheduled tasks, every 30 min by default. [docs.moodle.org Publish_as_LTI_tool](https://docs.moodle.org/en/Publish_as_LTI_tool); [Moodle dev LTI 1.3](https://docs.moodle.org/dev/LTI_1.3_support)
- **Integration: Laravel ↔ Moodle REST.** Community `laravel-moodle` clients call web-service functions by name (e.g., `core_course_get_courses`). Most are forks of zhiru/laravel-moodle, marked work-in-progress, and some are stale. [GitHub Kiba86/laravel-moodle](https://github.com/Kiba86/laravel-moodle); [packagist wimando/laravel-moodle](https://packagist.org/packages/wimando/laravel-moodle)
- **Integration: Laravel as LTI 1.3 tool.** `xcesaralejandro/lti1p3` adds LTI 1.3 + Deep Linking to Laravel but omits LTI Advantage services; needs PHP ≥ 8.0. [GitHub lti1p3](https://github.com/xcesaralejandro/lti1p3)
- **MoodleCloud pricing (USD per year).** Snapshots conflict:
    - Current page: Starter $170 (50 users, 1 GB), Mini $270 (100 users, 2.5 GB), Medium $1,180 (500 users, 20 GB), Standard $2,070 (750 users, 50 GB).
    - A change log says Starter rose from $160 to $170 (pricingsaas 2026-W42).
    - An older page shows Small $460 (200 users), Mini $250, Medium $1,120, Standard $1,970.
    - Free trial: 50 users / 1 GB. Taxes extra.
    - [moodlecloud.com/pricing](https://www.moodlecloud.com/pricing/); [pricingsaas.com diff 2026W42](https://pricingsaas.com/companies/moodle/diffs/2026W42); [MoodleCloud plans overview](https://support.moodle.com/support/solutions/articles/80000833221-moodlecloud-plans-overview)

**Canvas / Open edX / Chamilo.** All of these come from secondary blogs or vendors, so treat them as indicative.

- Self-hosted Canvas OSS needs PostgreSQL, Redis, Elasticsearch and several Ruby/JS services. Some commercial Canvas features are not in the open-source code. [selfhosting.sh](https://selfhosting.sh/best/education/)
- Open edX is "significantly harder to self-host than Moodle" and suited to MOOC or large corporate scale. One source conflictingly says 2 GB RAM is workable. [selfhosting.sh](https://selfhosting.sh/best/education/); [openeducat comparison](https://openeducat.org/comparisons/open-source-lms-comparison/)
- Chamilo is "lighter than Moodle, simpler admin UI, faster to set up". [openeducat comparison](https://openeducat.org/comparisons/open-source-lms-comparison/)
- Self-hosting cost estimates conflict: "USD 50–500/month for most schools" vs "$5K–50K per year". [selfhosting.sh](https://selfhosting.sh/best/education/); [anyforsoft hosted LMS](https://anyforsoft.com/blog/hosted-lms/)

**Google Classroom / Workspace for Education Fundamentals**

- Free only for qualifying institutions. K-12 and higher-ed institutions must be government-recognised and formally accredited, offering nationally/internationally approved certifications. Applicants must verify domain ownership and upload accreditation documents. Approval is at Google's discretion, typically about 14 business days. [Google Workspace qualifications](https://knowledge.workspace.google.com/admin/getting-started/editions/qualifications-for-google-workspace-for-education); [Workspace for Education FAQ](https://support.google.com/a/answer/139019)

**Laravel-based LMS packages and starters**

- **Academia** (kev1ncal): courses and quizzes, free/paid, admin panel; some modules unfinished; based on the discontinued "ULearn Pro". [GitHub](https://github.com/kev1ncal/Academia)
- **rahmasamy/lms**: Laravel REST API + Angular; courses, lessons, quizzes, enrolment, payments. [awesome.ecosyste.ms](https://awesome.ecosyste.ms/projects/github.com%2Frahmasamy%2Flms)
- **Aptree Community Edition**: TALL stack (Tailwind, Alpine, Laravel, Livewire), the closest stack match to LPK Saitama's CRM. Quiz support not confirmed. [GitHub Aptree-Learning](https://github.com/Aptree-Learning/Community_Edition)
- **laerx** (codenteq): open-source Laravel e-exam platform with online quizzes and audio lessons. [GitHub codenteq/laerx](https://github.com/codenteq/laerx)
- **LMS-Laravel** (jrjakiro): README says "still in development". **cyaxaress/lms**: last push Dec 2024. [GitHub jrjakiro](https://github.com/jrjakiro/LMS-Laravel); [packagist cyaxaress/lms](https://packagist.org/packages/cyaxaress/lms)

### Inferences

- **Moodle pros:**
    - Ready quiz engine (question banks, randomisation, timers, audio in questions).
    - Furigana plugin, offline-capable Android app, LTI/REST, huge plugin ecosystem.
    - PHP/MySQL, so the same ops skills as the Laravel CRM.
- **Moodle cons for this LPK:**
    - Separate user store and UI. Batch/angkatan, discipline points, fitness logs, dorm and daily journals are not native and would need custom plugins (PHP but Moodle's plugin API, not Laravel).
    - The furigana filter cannot handle inflected verbs without explicit word lists.
    - SEB-based lockdown is effectively unavailable on Android phones (no Android SEB client listed). Anti-cheating on phones must rely on question randomisation, timers, IP/room restrictions and proctors in a supervised room (dorm/classroom).
    - Moodle app offline quizzes cannot have time limits, so timed CBT tryouts must be online.
- **Integration patterns for Moodle + Laravel CRM** (most to least coupled):
    - (a) The CRM pushes enrolments to Moodle via REST (`core_user_create_users`, `enrol_manual_enrol_users`) when a student is assigned to an angkatan.
    - (b) SSO: Moodle's OAuth2/OIDC auth with Laravel (Passport/an OIDC server) as identity provider. This was not verified in this research; see Gaps.
    - (c) The Laravel CRM acts as LTI platform and launches Moodle courses (needs an LTI platform implementation in Laravel; the `lti1p3` package covers tool-side only).
    - Sharing the raw MySQL database between Moodle and Laravel is not advisable: Moodle's schema is large and version-managed.
- **Recommended evaluation for the team:**
    - Custom Laravel LMS module if the priority is operational tracking (attendance, discipline, fitness, journals, WA notifications) and tight CRM coupling. Most of that domain is CRUD + charts, which is cheap in Laravel.
    - The expensive parts to build are the CBT engine (audio, timers, randomisation, item banks, analytics) and authoring tools. Moodle quiz or H5P via LTI could cover them if time-to-market matters.
- **MoodleCloud** Mini ($270/yr, 100 users) or Medium ($1,180/yr, 500 users) would cover an LPK with a few hundred active students. But MoodleCloud plans restrict plugins: custom/Japanese plugins usually require self-hosting or a Moodle Partner. That restriction is not verified here.
- **Google Classroom** is likely unsuitable: eligibility depends on formal accreditation, it has no batch/discipline/fitness/CBT-audio features, and its data lives in Google accounts outside the CRM.

### Gaps

- Moodle Workplace pricing and features were not researched (it is sold only via Moodle Partners; no public price found).
- MoodleCloud's plugin restrictions per plan were not verified.
- Moodle's OAuth2/OIDC SSO setup with a Laravel IdP was not verified against official docs.
- No official hardware specs for Moodle 5.x / Open edX / Canvas were fetched; the self-hosting cost figures are secondary and conflicting.
- Canvas (Instructure) commercial pricing was not found.
- Whether an Indonesian LPK with a Disnaker licence or LA-LPK accreditation qualifies for Google Workspace for Education is unknown.

---

## 3. Domain-specific features and how others implement them

### Takeaway

Most domain features (attendance, fitness logs, discipline points, journals) are simple CRUD + rules and charts; Honbu OS shows a working design. The hard or risky parts:

- A CBT/tryout engine with listening audio and anti-cheating on Android.
- Japanese text handling: furigana needs morphological analysis.
- Speech/pronunciation scoring: Azure supports ja-JP, but with reported quirks.
- Biometric (face) attendance, which pulls in PDP "data spesifik" obligations.
- AI feedback, which is useful but makes documented errors.

### Cited Findings

**Attendance (QR / geolocation / face)**

- A QR-code web attendance study for an Indonesian course institution reports real-time, automatic recording. [tapisberseri.ubl.ac.id](https://tapisberseri.ubl.ac.id/index.php/jpmtapisberseri/article/download/155/119/1028)
- Honbu OS has teachers mark attendance on their phone; unmarked sessions are excluded from the attendance %. [konsinus.com/produk/honbu-os](https://konsinus.com/produk/honbu-os) (vendor claim)
- SEVIMA Edlink Business markets AI deep-learning face-biometric attendance plus online proctoring. [sevima.com/edlink-business](https://sevima.com/edlink-business/) (vendor claim)
- Biometric data is "data pribadi spesifik" under UU PDP Pasal 4(2). [pasal.id UU 27/2022 Pasal 4](https://pasal.id/peraturan/uu/uu-no-27-tahun-2022/pasal-4). PP 33/2026 lists biometric verification among the DPIA triggers (Pasal 120–122). [verihubs.com](https://verihubs.com/blog/pp-33-tahun-2026)

**Physical fitness tracking**

- Honbu OS records height, weight, push-ups and a 2 km run per applicant and schedules make-up tests. [konsinus.com](https://konsinus.com/produk/honbu-os) (vendor claim)

**Discipline / point system**

- Honbu OS model: 30 starting points; deductions per violation; very severe violation → 0; SP1 at 20 points, SP2 at 10; letters need staff approval and are printable; leave requests via portal. [konsinus.com](https://konsinus.com/produk/honbu-os) (vendor claim)

**CBT tryout engine / anti-cheating**

- Moodle quiz + SEB Config Key works only on Windows, macOS and iOS SEB clients. [docs.moodle.org SEB](https://docs.moodle.org/en/Safe_Exam_Browser)
- Moodle app offline quiz attempts require no time limit + deferred feedback. [docs.moodle.org offline](https://docs.moodle.org/en/Moodle_app_offline_features)
- The open-source Laravel `laerx` e-exam includes quizzes and audio lessons, a possible reference implementation. [GitHub codenteq/laerx](https://github.com/codenteq/laerx)

**Japanese UI: furigana, handwriting, speech**

- **Furigana:** the Moodle filter shows that dictionary/word-list ruby works, but exact matching misses inflections without morphological analysis. [docs.moodle.org Ruby_filter](https://docs.moodle.org/en/Ruby_filter)
- **KanjiVG** (stroke-order SVG data, basis for stroke animation and stroke-input checking): © 2009–2026 Ulrich Apel, CC BY-SA 3.0. A maintainer states commercial apps are allowed. Whether user-traced stroke data becomes share-alike is an open question on the mailing list. [kanjivg.tagaini.net](https://kanjivg.tagaini.net/); [KanjiVG Google Group licensing thread](https://groups.google.com/g/kanjivg/c/ZdUXgHlEEdc)
- **Kanjium** dataset: CC BY-SA 4.0. [GitHub mvf/kanjium](https://github.com/mvf/kanjium)
- **Azure AI Speech:** lists ja-JP for speech-to-text, text-to-speech and pronunciation assessment. [learn.microsoft.com language support](https://learn.microsoft.com/azure/ai-services/speech-service/language-support)
    - Community reports (Microsoft Q&A, 2024) say Japanese results returned empty phoneme fields, and one developer saw consistently low (~50) scores for Japanese. These are anecdotal, not official. [MS Q&A 1659203](https://learn.microsoft.com/en-us/answers/questions/1659203/pronunciation-assessment-results-in-japanese-have); [MS Q&A 1319414](https://learn.microsoft.com/en-us/answers/questions/1319414/pronunciation-assessment-sdk-returns-low-score-wit)

**SRS flashcards**

- **FSRS** (Free Spaced Repetition Scheduler, by Jarrett Ye) is open source and native in Anki since 23.10. Current Anki versions use FSRS-5. Anki's docs cite preliminary tests putting FSRS roughly on par with SuperMemo SM-17. Benchmarks are community-run, not peer-reviewed. [GitHub open-spaced-repetition/fsrs4anki](https://github.com/open-spaced-repetition/fsrs4anki); [Expertium benchmark](https://expertium.github.io/Benchmark.html); [Anki FAQ](https://docs.ankiweb.net/faqs/what-spaced-repetition-algorithm.md)
- **Independent evidence:** Kim & Webb (2022, _Language Learning_ 72(1)) meta-analysed spaced vs massed L2 practice: 48 experiments, 98 effect sizes, N = 3,411; overall a medium-to-large effect favouring spacing. Longer spacing beats shorter spacing on delayed post-tests. Most studies use flashcard-style paired-associate learning. [scite.ai summary](https://scite.ai/authors/su-kyung-kim-XgJWLy); [BL catalogue entry](https://eld.bl.uk/catalog/100152978253_0x000001); [SSLLT 2026 article](https://pressto.amu.edu.pl/index.php/ssllt/article/view/49487)

**Interview (mensetsu) practice and AI feedback**

- **Student reception:** of 134 students at a Japanese national university, 81% viewed ChatGPT writing feedback positively and 16% were cautious about inaccuracies. [Humanities & Social Sciences Communications 2024 (Springer)](https://link.springer.com/10.1057/s41599-024-03209-9)
- **Error rate:** the _Journal of Japanese Language Education Methods_ reports that some of ChatGPT's corrections of "unnatural parts" were inappropriate, and some feedback was inappropriate or insufficient, leading learners to misuse expressions. [J-STAGE jlem 30(2)](https://www.jstage.jst.go.jp/article/jlem/30/2/30_138/_article/-char/en); [J-STAGE jlem 30(1)](https://www.jstage.jst.go.jp/article/jlem/30/1/30_68/_article/-char/en)
- **Scoring accuracy:** on 1,400 learner story-writing scripts, GPT-4 outperformed Jess, JWriter, BERT and Open-Calm in annotation accuracy and level prediction (2024). [Springer HSSC 2024](https://link.springer.com/10.1057/s41599-024-03209-9)
- **Legal guardrail:** under PP 33/2026, data subjects may object to decisions based solely on automated processing with significant effects, and controllers must then offer human review (Pasal 93–94). [verihubs.com](https://verihubs.com/blog/pp-33-tahun-2026)

### Inferences

- **Attendance:** for a dorm (asrama) context, combine (1) teacher-marked roll call on mobile (Honbu-style) with (2) rotating QR codes shown by the teacher and scanned by students, plus optional browser geolocation radius checks.
    - Face recognition adds PDP "data spesifik" duties (DPIA, explicit consent, security) for little gain over a supervised roll call. Treat it as optional and opt-in.
- **Fitness:** a simple table (student, test date, test type, value, unit), test types configurable (push-up count/min, sit-up, 2 km run time, height/weight/BMI), with per-student line charts and batch percentiles. IM Japan's own fitness criteria should drive the test-type list (see other research notes).
- **Discipline:** copy the configurable-threshold pattern: start points, violation catalogue with weights, prestasi (merit) items that add points, auto-generated SP letters with approval workflow, and WA notification to student (and guardian if consented).
- **CBT on Android:**
    - Lockdown browsers are not available, so rely on: supervised rooms; time-boxed sessions; per-student question/option shuffling from item banks; one-question-per-page; audio that plays a limited number of times (JLPT-style, once); blur/visibility-change logging via the Page Visibility API; IP allowlist on the LPK Wi-Fi.
    - Pre-load audio before the timer starts to avoid bandwidth-induced unfairness.
- **Furigana:** a custom Laravel build should store ruby markup explicitly in content (e.g., `{漢字|かんじ}` or HTML `<ruby>`). Auto-furigana can use a server-side morphological analyser; that requires a non-PHP service (e.g., MeCab/Sudachi/kuromoji), not verified here.
- **SRS:** use FSRS (open-source implementations exist in several languages) instead of SM-2.
- **Mensetsu practice:** record video in-browser (MediaRecorder), upload to the video host, then do instructor rubric scoring and timestamped comments. Optionally add ASR transcript + LLM feedback, always teacher-reviewed (human-in-the-loop) given the documented error rates and PP 33/2026 Pasal 93–94.

### Gaps

- Not researched:
    - Google Cloud / Azure TTS and STT pricing in USD.
    - Japanese handwriting-recognition APIs (e.g., Google Input Tools has no official public API).
    - LLM API pricing.
    - Any independent study of video-interview practice tools for technical interns.
- No IM Japan-specific tryout format (question types and timing) was collected here; it should come from the IM Japan research notes.

---

## 4. Mobile and connectivity: PWA vs native vs Flutter/React Native; offline media; video hosting

### Takeaway

Students are mostly on Android: StatCounter puts Android at ~77% of Indonesian mobile web traffic in Aug 2026, with Android 13 and 15 the top versions. That favours an Android-first PWA (Laravel + Alpine/Tailwind, matching the CRM stack). Offline audio is feasible with Workbox (pre-cache + range requests). A native wrapper is worth it only if background sync, reliable push or larger offline storage is required.

For video, Bunny Stream (free encoding, storage from $0.01/GB, $1/month minimum) and Cloudflare Stream ($5 per 1,000 min stored, $1 per 1,000 min delivered) are cheap and predictable. Vimeo pricing is in flux after an Oct 2026 restructure.

### Cited Findings

- **Android share:** StatCounter Indonesia mobile OS, Aug 2026: Android 77.03%, iOS 22.92%. June 2026: Android 77.6%. Top Android versions Aug 2026: Android 13 (15.74%) and Android 15 (15.53%). This measures web traffic, not device ownership. [gs.statcounter.com mobile Indonesia](https://gs.statcounter.com/os-market-share/mobile/indonesia); [Android versions Indonesia](https://gs.statcounter.com/android-version-market-share/mobile-os/indonesia)
- **Workbox audio/video caching:**
    - Runtime caching fails for streamed media because only partial (206) content is fetched. Files must be pre-cached (precache, `cache.add()`, or `warmStrategyCache`).
    - The route needs `RangeRequestsPlugin` (+ `CacheableResponsePlugin` for status 200).
    - Media elements need the `crossorigin` attribute even for same-origin URLs.
    - Large media can exceed storage quotas.
    - [developer.chrome.com Workbox serving cached audio and video](https://developer.chrome.com/docs/workbox/serving-cached-audio-and-video)
- **Moodle app** (a native comparator): large-file prompts at ≥2 MB on mobile data; option to sync only on Wi-Fi; YouTube embeds not downloaded. [docs.moodle.org offline](https://docs.moodle.org/en/Moodle_app_offline_features)
- **Cloudflare Stream:** $5 per 1,000 minutes stored (prepaid, regardless of file size) and $1 per 1,000 minutes delivered (post-paid). [developers.cloudflare.com/stream/pricing](https://developers.cloudflare.com/stream/pricing); [cloudflare.com rates](https://www.cloudflare.com/en-in/rates/)
- **Bunny Stream** (page fetched Dec 2026):
    - Encoding free. Storage "from $0.01/GB". CDN delivery "from $0.005/GB". $1 monthly minimum. Free player. Security features listed as free. 14-day trial. [bunny.net/pricing/stream](https://bunny.net/pricing/stream/)
    - The Stream docs list replication (1 region + 2 replicas) at $0.025/GB; replication regions cannot be removed once enabled. [docs.bunny.net/stream/pricing](https://docs.bunny.net/stream/pricing)
    - Bunny's standard CDN lists Asia & Oceania delivery at $0.03/GB vs $0.01/GB for EU/NA. The Volume network starts at $0.005/GB with fewer PoPs. From the search snippet of the pricing page. [bunny.net/pricing](https://bunny.net/pricing/); [bunny.net/pricing/cdn](https://bunny.net/pricing/cdn/)
- **Vimeo:** secondary sources say Vimeo announced new plans (Creator, Core, Professional, Studio) on 28 Oct 2026 to replace Starter/Standard/Advanced. Legacy prices quoted: Starter ~$12/mo, Standard ~$25/mo, Advanced $65–75/mo (annual billing). Bandwidth caps conflict (2 TB vs 5 TB). PetaPixel (Sept 2026) reports Vimeo can force plan changes at up to 5× cost for high-bandwidth users. [vimeo.com blog update on plans](https://vimeo.com/blog/post/update-on-vimeo-plans); [uscreen Vimeo pricing 2026](https://www.uscreen.tv/blog/vimeo-pricing-guide/); [petapixel 2026-09-04](https://petapixel.com/2026/09/04/vimeo-can-decide-to-change-your-plan-and-force-you-to-pay-5x-more/)

### Inferences

- **App approach:**
    - PWA first: same Laravel/Blade/Alpine stack, no Play Store review, installable on Android Chrome, Web Push works on Android Chrome, Workbox offline audio.
    - Wrap with a TWA (Trusted Web Activity) or Capacitor later if Play Store presence or native features are needed.
    - Flutter/React Native would mean a second codebase and team skillset; justified only if heavy offline video, background audio downloads or on-device speech features become core.
- **Offline lessons:** the "download lesson pack" button should pre-cache audio files explicitly (not rely on runtime caching), show their size, and default to Wi-Fi only, like the Moodle app's 2 MB mobile-data threshold. Dorm Wi-Fi can be the main download channel.
- **Video cost example** (assumptions, not sourced): 200 students each watch 20 h of lesson video per cohort = 240,000 delivered minutes; library of 100 h = 6,000 stored minutes.
    - Cloudflare Stream: ~$240 delivery per cohort + ~$30 storage (6 × $5 blocks).
    - Bunny at an assumed ~0.7 GB/h for 720p: 4,000 h ≈ 2,800 GB × $0.03 (Asia standard) ≈ $84; on the Volume tier ≈ $14. Storage of a few hundred GB is a few dollars per month.
    - Both are far below Vimeo's tier risk. Use signed URLs and token auth to prevent sharing.
- **YouTube unlisted** is free and has an adaptive player but no access control (link sharing), shows ads/recommendations, and cannot be downloaded for offline in a PWA. It suits public promo material, not paid course content.

### Gaps

- No Indonesian mobile-data price data (IDR/GB) or network-speed stats were collected.
- No official YouTube unlisted terms or cost data were fetched.
- PWA storage quotas on Android Chrome (exact limits) were not verified.
- Bunny's Stream-specific Asia delivery price: the official pages were ambiguous ($0.005/GB "from" vs $0.03/GB Asia standard). Confirm with the bunny.net calculator.

---

## 5. Notifications and engagement: WhatsApp (WAHA vs official Cloud API), push, gamification

### Takeaway

Meta's WhatsApp Business Platform has charged per message since 1 July 2025. From 1 Oct 2026, service messages beyond 1,000 free per phone number per month and utility messages inside the 24-h window are no longer free. Indonesia's rates (IDR, Oct 2026, via aggregators) are about Rp 586 per marketing message and about Rp 357 per utility/authentication message, plus VAT.

The CRM's current WAHA setup is unofficial: it can violate WhatsApp's terms and risks a number ban, especially for bulk outbound. For high-volume LMS notifications (schedules, tryout results, SP letters), the official API or Web Push/in-app notifications are safer.

Gamification evidence: small-to-medium positive effects in meta-analyses (cognitive g≈0.49, motivational g≈0.36), weaker for intrinsic motivation (g≈0.26). Streak evidence comes mostly from Duolingo's own A/B tests.

### Cited Findings

- **Meta WhatsApp Business Platform pricing model:**
    - Per-message pricing since 1 Jul 2025; only delivered business-to-user messages are charged. Categories: marketing, utility, authentication, service, and Meta Business Agent ($2 per 1M tokens).
    - The 24-h customer-service window allows non-template messages. The free entry-point window (Click-to-WhatsApp ads) lasts up to 7 days.
    - **From 1 Oct 2026:** service messages are chargeable beyond 1,000 free per business phone number per month (no rollover), and utility messages inside open service windows are chargeable (they had been free since Jul 2025).
    - Volume tiers apply only to utility and authentication.
    - Indonesia (+62) has its own rate card, and IDR is an available billing currency. From 1 Jan 2027 the USD rate card lowers Indonesia rates while IDR rates stay unchanged.
    - [developers.facebook.com WhatsApp pricing](https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing)
- **Indonesia rates (aggregators, Oct 2026 rate card):**
    - Marketing IDR 586.33 per delivered message, no volume discount. Utility IDR 356.65 and authentication IDR 356.65, reducible up to 25% via volume tiers. Service IDR 356.65 from 1 Oct 2026.
    - 11% VAT (PPN) on top, per ChatMaxima.
    - [useinvent.com WhatsApp pricing Indonesia](https://www.useinvent.com/whatsapp-pricing/indonesia); [chatmaxima.com Indonesia](https://chatmaxima.com/whatsapp-api-pricing/indonesia/); [Qontak help center, Oct 2026](https://help-center.qontak.com/hc/en-us/articles/48430892733465-Latest-WhatsApp-Message-Prices-October-2026)
    - Conflict: Qontak lists authentication at IDR 406.65 for "Qontak Lite", effective 16 Mar 2026. The Qontak page returned 403 on fetch, so the figure comes from its search snippet.
- **WAHA risk:**
    - WAHA (WhatsApp HTTP API) is open source (Core under Apache-2.0) and not affiliated with or endorsed by Meta.
    - Guides state that unofficial WhatsApp Web automation can violate WhatsApp's Terms and risks bans. Mitigations: low send rates, warming up numbers, the official Cloud API for bulk.
    - A freelancer's view that inbound/customer-initiated use is "low risk" is anecdotal.
    - [whatsapp.checkleaked.cc WAHA guide](https://whatsapp.checkleaked.cc/blog/waha-whatsapp-http-api); [green-api.com](https://green-api.com/articles/en/unofficial-whatsapp-api-what-is-it-and-how-to-use-it/); [dev.to comment](https://dev.to/mrdiin/comment/37b1h)
- **Gamification meta-analysis** (Sailer & Homner 2020, _Educational Psychology Review_ 32:77–112):
    - Cognitive g = 0.49 (95% CI 0.30–0.69; k=19; N=1,686). Motivational g = 0.36 (CI 0.18–0.54; k=16; N=2,246). Behavioural effects also significant.
    - Game fiction and social interaction moderate behavioural outcomes.
    - Only the cognitive effect was stable in high-rigour studies.
    - [Springer 10.1007/s10648-019-09498-w](https://link.springer.com/article/10.1007/s10648-019-09498-w); [Uni Augsburg OA PDF](https://opus.bibliothek.uni-augsburg.de/opus4/frontdoor/index/index/docId/109056)
- **Intrinsic motivation meta-analysis** (2023, _ETR&D_): Hedges' g = 0.257 across 35 interventions. [Springer 10.1007/s11423-023-10337-7](https://link.springer.com/article/10.1007/s11423-023-10337-7)
- **Duolingo streaks** (company-reported, not independent):
    - Separating the daily goal from the streak raised D14 retention 3.3% and DAU ~1%. [blog.duolingo.com improving the streak](https://blog.duolingo.com/improving-the-streak)
    - The "Weekend Amulet" streak protection raised D7 retention +14%. [making.duolingo.com](https://making.duolingo.com/how-streaks-keep-duolingo-learners-committed-to-their-language-goals)
    - Users at a 7-day streak are 3.6× more likely to complete a course. Observational, so likely self-selection. [blog.duolingo.com streak habit](https://blog.duolingo.com/how-duolingo-streak-builds-habit)
    - Sensor Tower notes broader applicability of streaks "remains to be determined". [businessofapps](https://www.businessofapps.com/news/duolingos-streak-feature-drives-record-17-million-daus)

### Inferences

- **Message cost example:** an LMS sending ~10 utility notifications per student per month (schedule, tryout result, attendance alert) to 200 students = 2,000 utility messages ≈ Rp 713k + VAT per month at Rp 356.65.
    - Marketing-category messages (promos) cost ~1.6× more.
    - Template categorisation matters: Meta re-categorises "utility" templates that look promotional.
- **Channel split:**
    - In-app inbox + Web Push (free) for routine nudges (SRS due, streak reminders).
    - WhatsApp official API for high-value, must-deliver items (SP letters, tryout results, schedule changes, guardian notices).
    - Keep WAHA only for CRM-side conversational/sales chats, if the LPK accepts the ban risk. LMS notifications should not depend on an unofficial channel.
- **Gamification design:** favour mechanics tied to learning (SRS streaks with freeze/"slack", per-batch leaderboards on study minutes or kanji mastered, badges for JLPT/JFT milestones). Social interaction (batch vs batch) is a documented moderator. Avoid leaderboards on discipline points to prevent stigma (design judgement, not evidence-based).

### Gaps

- The official Meta Indonesia rate-card file (CSV/PDF) was not fetched; the IDR figures come from BSP/aggregator pages and should be confirmed in WhatsApp Manager.
- WhatsApp's own Terms of Service text on unofficial clients was not fetched.
- No independent (non-Duolingo) study of streak effects on learning outcomes was found.
- Web Push / FCM cost and reliability on Indonesian Android OEMs (aggressive battery savers on Xiaomi, Oppo, Vivo) were not researched.

---

## 6. Data protection and compliance in Indonesia (UU PDP 27/2022 + PP 33/2026)

### Takeaway

UU PDP classes health data, biometric data and children's data as specific personal data ("data pribadi spesifik"); KTP and contact data are general personal data. The implementing regulation PP 33/2026 was promulgated 16 Jul 2026 and takes effect 16 Jan 2027. It details consent, children's consent, DPIA, DPO, 3×24-hour breach notification, a written retention policy, processor contracts, cross-border transfer tiers and fines up to 2% of annual revenue.

The PDP Authority (Lembaga PDP) had not been formed as of early Oct 2026. An LPK storing KTP scans, medical check-up results, fitness data, photos/face data and test results should run a DPIA, collect explicit, purpose-specific consent, and restrict access by role.

### Cited Findings

- **UU 27/2022 Pasal 4** splits data into "spesifik" and "umum".
    - Specific: health data and information, biometric data, genetic data, criminal records, children's data, personal financial data, and others set by regulation.
    - General: full name, gender, nationality, religion, marital status, and data that identifies a person when combined.
    - [pasal.id Pasal 4](https://pasal.id/peraturan/uu/uu-no-27-tahun-2022/pasal-4); official text [JDIH Kemenkeu PDF](https://jdih.kemenkeu.go.id/download/46c17b53-4a45-411c-9b76-c6799e5769fc/UU_Nomor_27_Tahun_2022%20Perlindungan%20Data%20Pribadi.pdf)
- **UU 27/2022 Pasal 25:** processing children's personal data is "diselenggarakan secara khusus". [id.wikisource UU 27/2022](https://id.wikisource.org/wiki/Undang-Undang_Republik_Indonesia_Nomor_27_Tahun_2022)
- **PP 33/2026:** enacted and promulgated 16 Jul 2026 (LN 2026 No. 88). 12 chapters, 225 articles. In force 16 Jan 2027 (Pasal 225). [kres.id](https://www.kres.id/pp-33-2026-aturan-pelaksana-uu-pdp); [verihubs.com](https://verihubs.com/blog/pp-33-tahun-2026); [cloudku.id](https://cloudku.id/blog/pp-33-2026-pelindungan-data-pribadi-panduan-umkm/); [justisio.com](https://justisio.com/blog/pp-pdp-disahkan-jangan-sampai-kena-sanksi)
- **PP 33/2026 key articles** (per Verihubs' summary; verify against the official text) [verihubs.com](https://verihubs.com/blog/pp-33-tahun-2026):
    - **Consent and legal basis:** a legal basis is required (Pasal 30). Consent must be "bebas, sadar, spesifik, dan tidak ambigu" (Pasal 32) and provable (Pasal 36). Service cannot be conditioned on consent unless the processing is necessary (Pasal 35). Legitimate interest needs a documented balancing test (Pasal 53–54). Privacy notices need seven elements (Pasal 62).
    - **Children:** "anak" means under 18 and unmarried (Pasal 1 angka 21). Controllers must identify child users and obtain verified parent/guardian consent (Pasal 38).
    - **Biometric data** is specific data (Pasal 6).
    - **DPO (PPDP)** is required for public-service processing, large-scale systematic monitoring, or large-scale processing of specific data as a core activity (Pasal 142). The DPO can be internal or external (Pasal 144).
    - **DPIA** is required before processing for seven trigger types, including specific data, large scale and new technology (Pasal 120–122).
    - **Breach notification** to data subjects and the Lembaga within 3×24 h of certain knowledge (Pasal 114). Other 3×24 h deadlines: correction (Pasal 71), access confirmation (Pasal 78), stopping processing after consent withdrawal (Pasal 92).
    - **Retention:** a written policy with periods and destruction methods (Pasal 75).
    - **Processors:** written contracts with minimum content (Pasal 14), relevant for cloud/video/WA/AI vendors.
    - **Automated decisions:** data subjects may object to decisions based solely on automated processing; controllers must offer human review (Pasal 93–94).
    - **Cross-border transfer** tiers: adequacy → binding safeguards/SCCs → consent as last resort (Pasal 165, 169), with prior data-flow mapping (Pasal 161–162). No general localisation requirement is mentioned in the summary.
    - **Sanctions:** warnings, suspension, deletion, and fines up to 2% of annual revenue/receipts (Pasal 184–185). Criminal provisions remain in UU PDP Pasal 67–70.
- **Lembaga PDP:** not established as of early Oct 2026; the Perpres draft was still awaiting enactment. Observers say implementation is "belum efektif" without the authority. [bisnis.com 13 Sep 2026](https://teknologi.bisnis.com/read/20260913/84/2003698/pembentukan-badan-pdp-dipercepat-implementasi-uu-pdp-dinilai-belum-efektif)

### Inferences

- **Data classification for the LMS:**
    - Specific: medical check-up results, health questionnaires, disability info, face templates/biometric attendance, and any data on students under 18.
    - General but sensitive in practice: KTP number and scan, photos, address, test scores, discipline records.
    - Fitness test results (push-ups, run times, BMI) are arguably "data dan informasi kesehatan" and should be treated as health data to be safe. This is an interpretation; the law does not define it.
- **Minimum compliance features to build:**
    - Granular consent capture at enrolment, with versioned consent text and timestamps. Separate consents for face biometrics, sharing with Japanese partners/IM Japan, and WhatsApp contact (incl. guardian contact).
    - Role-based access (teachers see only their batch, as Honbu does). Field-level encryption for KTP/medical data. Audit logs on access to specific data.
    - Retention schedule (e.g., purge or anonymise after departure + N years).
    - Data-subject request workflow (access, correction within 3×24 h). A breach-response runbook.
    - Processor agreements with hosting, video, WA BSP and AI/LLM vendors.
    - Human review on any AI grading.
- **Hosting and residency:** no general localisation rule was found for private-sector controllers. Using non-Indonesian cloud regions (e.g., Singapore) is possible under the cross-border tiers, but needs mapping and a legal basis. Indonesian regions (several major clouds have Jakarta regions) simplify this.
- **Age:** most students are 18–26, but any 17-year-old applicant triggers parental consent under Pasal 38. The CRM/LMS should capture DOB and flag minors.

### Gaps

- The official PP 33/2026 text was not fetched from JDIH Setneg/Komdigi; article numbers come from secondary legal-tech summaries (Verihubs, Kres, Cloudku, Justisio).
- Whether PP 33/2026 explicitly classifies test results, photos or KTP is unknown.
- The status of PP 71/2019 data-placement rules for private electronic system operators (PSE lingkup privat) was not re-checked.
- Whether an LPK must appoint a DPO depends on whether it does "large-scale processing of specific data as a core activity". Thresholds are presumably left to Lembaga regulation, not yet issued.
- Lembaga PDP status after Oct 2026 is unknown.

---

## 7. Standards worth supporting: SCORM, xAPI, LTI, H5P

### Takeaway

For a custom LMS serving one LPK with its own content, SCORM/xAPI are low priority. LTI 1.3 is the most useful standard: it lets the Laravel app embed or launch Moodle quizzes, H5P or third-party tools with SSO and grade passback. H5P is valuable for interactive Japanese exercises, but the free self-hosted version does not export SCORM, and xAPI tracking requires running a Learning Record Store (LRS).

### Cited Findings

- **Self-hosted H5P:**
    - Produces `.h5p` packages and does not export SCORM out of the box. [ispringsolutions H5P alternatives](https://www.ispringsolutions.com/blog/h5p-alternatives)
    - Plugins exist for WordPress, Moodle and Drupal. [itechguides H5P](https://www.itechguides.com/products/h5p/)
    - Tracking H5P answers via xAPI needs an LMS xAPI module plus an LRS. [WordPress GrassBlade xAPI plugin](https://wordpress.org/plugins/grassblade-xapi-learnpress)
- **H5P.com (hosted):**
    - Plans are split by author count, with custom pricing over 10 authors. Extra reporting requires LMS integration via LTI. [h5p.com/pricing](https://h5p.com/pricing); [ap-southeast-2.h5p.com/pricing](https://ap-southeast-2.h5p.com/pricing)
    - Third-party price quotes conflict: "$79/mo" vs "starting at $1,449/year". [softwareadvice H5P](https://www.softwareadvice.com/lms/h5p-profile/); [Capterra H5P](https://www.capterra.com/p/235235/H5P/)
- **LTI 1.3 / LTI Advantage:**
    - LTI 1.3 + Assignment & Grade Services + Names & Role Provisioning + Deep Linking = "LTI Advantage". Security is OAuth 2.0 + OIDC. Moodle can publish courses/activities as an LTI tool. [docs.moodle.org Publish_as_LTI_tool](https://docs.moodle.org/en/Publish_as_LTI_tool)
    - The Laravel LTI 1.3 package covers launch + Deep Linking, not AGS/NRPS. [GitHub xcesaralejandro/lti1p3](https://github.com/xcesaralejandro/lti1p3)
- **Moodle app** downloads SCORM and H5P packages for offline use by default in newer versions. [docs.moodle.org offline](https://docs.moodle.org/en/Moodle_app_offline_features)

### Inferences

- **Priority for a custom Laravel build:**
    1. A clean internal data model + REST API (CRM ↔ LMS).
    2. LTI 1.3 support, if Moodle or third-party tools will be embedded.
    3. H5P rendering (h5p-standalone JS player) for interactive drills.
    4. xAPI statements to a lightweight LRS, only if cross-tool analytics are needed later.
    5. SCORM import, only if the LPK buys packaged courses (unlikely for Japanese/IM Japan prep, where materials are usually textbooks like Minna no Nihongo plus in-house tryouts).
- **Moodle route:** SCORM/H5P/LTI come "for free". This is a point in Moodle's favour if the LPK expects to reuse third-party e-learning packages.

### Gaps

- The h5p-standalone player's license and maintenance status were not verified.
- No lightweight LRS options (e.g., Learning Locker, SQL LRS) were researched for cost and maintenance.
- Current official H5P.com pricing could not be read from the pricing page (it shows author tiers but no clear USD figures in the fetched snippet).
