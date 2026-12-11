<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\ClassSessionController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisciplineController;
use App\Http\Controllers\DisciplineRuleController;
use App\Http\Controllers\ExamAttemptController;
use App\Http\Controllers\ExamBlueprintController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamPaperController;
use App\Http\Controllers\FitnessController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\JourneyController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\RuleSetController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScheduleTemplateController;
use App\Http\Controllers\SelectionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentRecordController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarningLetterController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

// Rapor untuk wali: tautan bertanda tangan, tanpa login (K-088).
Route::get('rapor-wali/{reportCard}', [ReportCardController::class, 'guardian'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('report-cards.guardian');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Program, angkatan, kelas (Fase 1A)
    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('angkatan', [BatchController::class, 'index'])->name('batches.index');
        Route::get('angkatan/{batch}', [BatchController::class, 'show'])->name('batches.show');
    });

    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::post('program', [ProgramController::class, 'store'])->name('programs.store');
        Route::put('program/{program}', [ProgramController::class, 'update'])->name('programs.update');

        Route::post('angkatan', [BatchController::class, 'store'])->name('batches.store');
        Route::put('angkatan/{batch}', [BatchController::class, 'update'])->name('batches.update');
        Route::delete('angkatan/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');

        Route::post('angkatan/{batch}/kelas', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('kelas/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('kelas/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');

        Route::get('kelas-jadwal/template', [ScheduleTemplateController::class, 'index'])->name('schedule-templates.index');
        Route::post('kelas-jadwal/template', [ScheduleTemplateController::class, 'store'])->name('schedule-templates.store');
        Route::put('kelas-jadwal/template/{template}', [ScheduleTemplateController::class, 'update'])->name('schedule-templates.update');
        Route::post('kelas-jadwal/template/{template}/salin', [ScheduleTemplateController::class, 'duplicate'])->name('schedule-templates.duplicate');
        Route::delete('kelas-jadwal/template/{template}', [ScheduleTemplateController::class, 'destroy'])->name('schedule-templates.destroy');
        Route::post('kelas-jadwal/template/{template}/slot', [ScheduleTemplateController::class, 'storeSlot'])->name('schedule-slots.store');
        Route::put('kelas-jadwal/slot/{slot}', [ScheduleTemplateController::class, 'updateSlot'])->name('schedule-slots.update');
        Route::delete('kelas-jadwal/slot/{slot}', [ScheduleTemplateController::class, 'destroySlot'])->name('schedule-slots.destroy');

        Route::post('kelas-jadwal/generate', [ScheduleController::class, 'generate'])->name('schedule.generate');
        Route::post('kelas-jadwal/libur', [ClassSessionController::class, 'cancelDay'])->name('sessions.cancel-day');
    });

    // Kelas & jadwal: everyone can view (students see their own class).
    Route::get('kelas-jadwal', [ScheduleController::class, 'index'])->name('schedule.index');

    // Absensi: students see their own; staff take attendance per session.
    Route::get('absensi', [AttendanceController::class, 'index'])->name('attendance.index');

    Route::middleware('role:pimpinan,admin,guru,pembimbing_asrama')->group(function () {
        Route::get('absensi/rekap', [AttendanceController::class, 'recap'])->name('attendance.recap');
        Route::get('absensi/sesi/{session}', [AttendanceController::class, 'edit'])->name('attendance.edit');
        Route::put('absensi/sesi/{session}', [AttendanceController::class, 'update'])->name('attendance.update');
    });

    // Single sessions: access is checked per session (ClassSession::canBeManagedBy).
    Route::middleware('role:pimpinan,admin,guru,pembimbing_asrama')->group(function () {
        Route::post('sesi', [ClassSessionController::class, 'store'])->name('sessions.store');
        Route::put('sesi/{session}', [ClassSessionController::class, 'update'])->name('sessions.update');
        Route::delete('sesi/{session}', [ClassSessionController::class, 'destroy'])->name('sessions.destroy');
    });

    Route::get('kurikulum', [CurriculumController::class, 'index'])->name('curriculum.index');

    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::put('kurikulum/bab/{unit}', [CurriculumController::class, 'update'])->name('curriculum.update');
        Route::post('kurikulum/bab/{unit}/materi', [CurriculumController::class, 'storeItem'])->name('curriculum.items.store');
        Route::put('kurikulum/materi/{item}', [CurriculumController::class, 'updateItem'])->name('curriculum.items.update');
        Route::delete('kurikulum/materi/{item}', [CurriculumController::class, 'destroyItem'])->name('curriculum.items.destroy');
    });

    // Data siswa: management edits; teachers and dorm supervisors view (docs/02).
    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::get('siswa/baru', [StudentController::class, 'create'])->name('students.create');
        Route::get('siswa/impor', [StudentImportController::class, 'create'])->name('students.import');
        Route::get('siswa/impor/templat', [StudentImportController::class, 'template'])->name('students.import.template');
        Route::post('siswa/impor', [StudentImportController::class, 'preview'])->name('students.import.preview');
        Route::post('siswa/impor/{token}', [StudentImportController::class, 'store'])->name('students.import.store');
        Route::post('siswa', [StudentController::class, 'store'])->name('students.store');
        Route::get('siswa/{student}/ubah', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('siswa/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('siswa/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset-password');

        Route::post('siswa/{student}/wali', [StudentRecordController::class, 'storeGuardian'])->name('guardians.store');
        Route::put('wali/{guardian}', [StudentRecordController::class, 'updateGuardian'])->name('guardians.update');
        Route::delete('wali/{guardian}', [StudentRecordController::class, 'destroyGuardian'])->name('guardians.destroy');
        Route::post('siswa/{student}/persetujuan', [StudentRecordController::class, 'storeConsent'])->name('consents.store');
        Route::post('persetujuan/{consent}/cabut', [StudentRecordController::class, 'revokeConsent'])->name('consents.revoke');
        Route::post('siswa/{student}/status', [StudentRecordController::class, 'changeStatus'])->name('students.status');
        Route::post('siswa/{student}/kesehatan', [StudentRecordController::class, 'storeMedical'])->name('medical.store');
        Route::delete('kesehatan/{check}', [StudentRecordController::class, 'destroyMedical'])->name('medical.destroy');

        Route::get('dokumen', [StudentDocumentController::class, 'index'])->name('documents.index');
        Route::post('siswa/{student}/dokumen/{type}', [StudentDocumentController::class, 'update'])->name('documents.update');
        Route::get('siswa/{student}/dokumen/{type}/unduh', [StudentDocumentController::class, 'download'])->name('documents.download');
    });

    Route::middleware('role:pimpinan,admin,guru,pembimbing_asrama')->group(function () {
        Route::get('siswa', [StudentController::class, 'index'])->name('students.index');
        Route::get('siswa/{student}', [StudentController::class, 'show'])->name('students.show');
    });

    // Bank soal (Fase 1B)
    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('bank-soal', [QuestionController::class, 'index'])->name('questions.index');
        Route::get('bank-soal/baru', [QuestionController::class, 'create'])->name('questions.create');
        Route::post('bank-soal', [QuestionController::class, 'store'])->name('questions.store');
        Route::get('bank-soal/{question}/ubah', [QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('bank-soal/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('bank-soal/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    });

    // Question files: students may load them for exams they take (checked in the controller).
    Route::get('bank-soal/{question}/gambar', [QuestionController::class, 'image'])->name('questions.image');
    Route::get('bank-soal/{question}/audio', [QuestionController::class, 'audio'])->name('questions.audio');

    // Ujian & tryout (Fase 1B)
    Route::middleware('role:pimpinan,admin,guru,siswa')->group(function () {
        Route::get('ujian', [ExamController::class, 'index'])->name('exams.index');
    });

    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('ujian/format', [ExamBlueprintController::class, 'index'])->name('blueprints.index');
        Route::post('ujian', [ExamController::class, 'store'])->name('exams.store');
        Route::get('ujian/{exam}', [ExamController::class, 'show'])->whereNumber('exam')->name('exams.show');
        Route::put('ujian/{exam}', [ExamController::class, 'update'])->whereNumber('exam')->name('exams.update');
        Route::delete('ujian/{exam}', [ExamController::class, 'destroy'])->whereNumber('exam')->name('exams.destroy');
        Route::post('ujian/{exam}/status', [ExamController::class, 'status'])->name('exams.status');
        Route::post('ujian/{exam}/susun-ulang', [ExamController::class, 'rebuild'])->name('exams.rebuild');
        Route::get('ujian/{exam}/cetak', [ExamPaperController::class, 'print'])->name('exams.print');
        Route::get('ujian/{exam}/nilai-kertas', [ExamPaperController::class, 'edit'])->name('exams.paper');
        Route::put('ujian/{exam}/nilai-kertas', [ExamPaperController::class, 'update'])->name('exams.paper.update');
    });

    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::post('ujian/format', [ExamBlueprintController::class, 'store'])->name('blueprints.store');
        Route::put('ujian/format/{blueprint}', [ExamBlueprintController::class, 'update'])->name('blueprints.update');
        Route::delete('ujian/format/{blueprint}', [ExamBlueprintController::class, 'destroy'])->name('blueprints.destroy');
    });

    // CBT attempts: the attempt must belong to the signed-in student (checked in the controller).
    Route::middleware('role:siswa')->group(function () {
        Route::get('ujian/{exam}/persiapan', [ExamAttemptController::class, 'prepare'])->name('exams.prepare');
        Route::post('ujian/{exam}/mulai', [ExamAttemptController::class, 'start'])->name('exams.start');
        Route::get('ujian/percobaan/{attempt}', [ExamAttemptController::class, 'show'])->name('attempts.show');
        Route::post('ujian/percobaan/{attempt}/jawaban', [ExamAttemptController::class, 'answer'])->name('attempts.answer');
        Route::post('ujian/percobaan/{attempt}/putar', [ExamAttemptController::class, 'play'])->name('attempts.play');
        Route::post('ujian/percobaan/{attempt}/pindah-tab', [ExamAttemptController::class, 'tabSwitch'])->name('attempts.tab-switch');
        Route::post('ujian/percobaan/{attempt}/bagian', [ExamAttemptController::class, 'nextSection'])->name('attempts.next-section');
        Route::post('ujian/percobaan/{attempt}/selesai', [ExamAttemptController::class, 'submit'])->name('attempts.submit');
    });

    Route::get('ujian/percobaan/{attempt}/hasil', [ExamAttemptController::class, 'result'])
        ->middleware('role:pimpinan,admin,guru,siswa')
        ->name('attempts.result');

    // Kebugaran / FMD (Fase 1C)
    Route::get('kebugaran', [FitnessController::class, 'index'])
        ->middleware('role:pimpinan,admin,guru,siswa')
        ->name('fitness.index');
    Route::get('kebugaran/siswa/{student}', [FitnessController::class, 'show'])
        ->middleware('role:pimpinan,admin,guru,siswa')
        ->name('fitness.show');

    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('kebugaran/input', [FitnessController::class, 'edit'])->name('fitness.edit');
        Route::put('kebugaran/input', [FitnessController::class, 'update'])->name('fitness.update');
    });

    // Wawancara tiruan (Fase 1C)
    Route::get('wawancara', [InterviewController::class, 'index'])
        ->middleware('role:pimpinan,admin,guru,siswa')
        ->name('interviews.index');

    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('wawancara/baru', [InterviewController::class, 'create'])->name('interviews.create');
        Route::post('wawancara', [InterviewController::class, 'store'])->name('interviews.store');
        Route::get('wawancara/{interview}/ubah', [InterviewController::class, 'edit'])->name('interviews.edit');
        Route::put('wawancara/{interview}', [InterviewController::class, 'update'])->name('interviews.update');
        Route::delete('wawancara/{interview}', [InterviewController::class, 'destroy'])->name('interviews.destroy');
    });

    // Poin disiplin & SP (Fase 1C)
    Route::get('disiplin', [DisciplineController::class, 'index'])->name('discipline.index');

    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::get('disiplin/katalog', [DisciplineRuleController::class, 'index'])->name('discipline-rules.index');
        Route::post('disiplin/katalog', [DisciplineRuleController::class, 'store'])->name('discipline-rules.store');
        Route::put('disiplin/katalog/{rule}', [DisciplineRuleController::class, 'update'])->name('discipline-rules.update');
        Route::delete('disiplin/katalog/{rule}', [DisciplineRuleController::class, 'destroy'])->name('discipline-rules.destroy');
    });

    Route::middleware('role:pimpinan,admin,guru,pembimbing_asrama')->group(function () {
        Route::get('disiplin/siswa/{student}', [DisciplineController::class, 'show'])->name('discipline.show');
        Route::post('disiplin/catat', [DisciplineController::class, 'store'])->name('discipline.store');
        Route::delete('disiplin/catatan/{record}', [DisciplineController::class, 'destroy'])->name('discipline.destroy');
        Route::get('disiplin/sp/{letter}/cetak', [WarningLetterController::class, 'print'])->name('warnings.print');
    });

    Route::post('disiplin/sp/{letter}/keputusan', [WarningLetterController::class, 'decide'])
        ->middleware('role:pimpinan')
        ->name('warnings.decide');

    // Rapor bulanan (Fase 1D)
    Route::middleware('role:pimpinan,admin,guru,siswa')->group(function () {
        Route::get('rapor', [ReportCardController::class, 'index'])->name('report-cards.index');
        Route::get('rapor/{reportCard}', [ReportCardController::class, 'show'])->whereNumber('reportCard')->name('report-cards.show');
        Route::get('rapor/{reportCard}/cetak', [ReportCardController::class, 'print'])->name('report-cards.print');
    });

    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::post('rapor/draf', [ReportCardController::class, 'generate'])->name('report-cards.generate');
        Route::put('rapor/{reportCard}', [ReportCardController::class, 'update'])->name('report-cards.update');
        Route::post('rapor/{reportCard}/terkirim', [ReportCardController::class, 'markSent'])->name('report-cards.sent');
    });

    Route::middleware('role:pimpinan')->group(function () {
        Route::post('rapor/finalkan', [ReportCardController::class, 'finalizeClass'])->name('report-cards.finalize-class');
        Route::post('rapor/{reportCard}/finalkan', [ReportCardController::class, 'finalize'])->name('report-cards.finalize');
        Route::post('rapor/{reportCard}/buka', [ReportCardController::class, 'reopen'])->name('report-cards.reopen');
    });

    // Kesiapan seleksi (Fase 1D)
    Route::middleware('role:pimpinan,admin,guru,siswa')->group(function () {
        Route::get('kesiapan', [ReadinessController::class, 'index'])->name('readiness.index');
        Route::get('kesiapan/{student}', [ReadinessController::class, 'show'])->name('readiness.show');
    });

    Route::post('kesiapan/{student}', [ReadinessController::class, 'store'])
        ->middleware('role:pimpinan,guru')
        ->name('readiness.store');

    // Pelacak seleksi (Fase 1D)
    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('seleksi', [SelectionController::class, 'index'])->name('selection.index');
        Route::get('seleksi/{round}', [SelectionController::class, 'show'])->name('selection.show');
    });

    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::post('seleksi', [SelectionController::class, 'store'])->name('selection.store');
        Route::put('seleksi/{round}', [SelectionController::class, 'update'])->name('selection.update');
        Route::post('seleksi/{round}/peserta', [SelectionController::class, 'register'])->name('selection.register');
        Route::put('seleksi/{round}/tahap/{stage}', [SelectionController::class, 'stage'])->name('selection.stage');
        Route::delete('seleksi/peserta/{participation}', [SelectionController::class, 'destroyParticipation'])->name('selection.participations.destroy');
    });

    // Perjalanan & alumni (Fase 1D)
    Route::middleware('role:pimpinan,admin,guru')->group(function () {
        Route::get('alumni', [JourneyController::class, 'index'])->name('journey.index');
        Route::get('alumni/siswa/{student}', [JourneyController::class, 'show'])->name('journey.show');
    });

    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::post('alumni/siswa/{student}/tonggak', [JourneyController::class, 'storeMilestone'])->name('journey.milestones.store');
        Route::delete('alumni/tonggak/{milestone}', [JourneyController::class, 'destroyMilestone'])->name('journey.milestones.destroy');
        Route::post('alumni/siswa/{student}/sertifikat', [JourneyController::class, 'storeCertificate'])->name('journey.certificates.store');
        Route::delete('alumni/sertifikat/{certificate}', [JourneyController::class, 'destroyCertificate'])->name('journey.certificates.destroy');
    });

    // Audit log: read only, for the head and the data protection officer (K-043, K-095, K-100).
    Route::get('pengaturan/log-audit', [AuditLogController::class, 'index'])
        ->middleware('can:view-audit-log')
        ->name('audit-logs.index');

    // Settings: accounts, institution profile, rule sets (Fase 1E, K-099–K-101).
    Route::middleware('role:pimpinan,admin')->group(function () {
        Route::get('pengaturan/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('pengaturan/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('pengaturan/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('pengaturan/pengguna/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('pengaturan/pengguna/{user}/status', [UserController::class, 'status'])->name('users.status');

        Route::get('pengaturan/lembaga', [InstitutionController::class, 'edit'])->name('institution.edit');
        Route::put('pengaturan/lembaga', [InstitutionController::class, 'update'])->name('institution.update');

        Route::get('pengaturan/rule-set/{ruleSet}', [RuleSetController::class, 'edit'])->name('rule-sets.edit');
        Route::put('pengaturan/rule-set/{ruleSet}', [RuleSetController::class, 'update'])->name('rule-sets.update');
        Route::post('pengaturan/rule-set/{ruleSet}/salin', [RuleSetController::class, 'copy'])->name('rule-sets.copy');
        Route::post('pengaturan/rule-set/{ruleSet}/aktifkan', [RuleSetController::class, 'activate'])->name('rule-sets.activate');
        Route::delete('pengaturan/rule-set/{ruleSet}', [RuleSetController::class, 'destroy'])->name('rule-sets.destroy');
    });

    Route::put('pengaturan/lembaga/privasi', [InstitutionController::class, 'privacy'])
        ->middleware('role:pimpinan')
        ->name('institution.privacy');

    // Modules that are planned (Fase 1) or Coming Soon (Fase 2–3) show their
    // planned features. Replace with a real route when a module is built,
    // and set its status to "siap" in config/lms.php.
    foreach (config('lms.modules') as $key => $module) {
        if ($module['status'] === 'siap') {
            continue;
        }

        Route::get($module['path'], ModulePlaceholderController::class)
            ->defaults('module', $key)
            ->middleware('role:'.implode(',', $module['roles']))
            ->name('modules.'.$key);
    }
});

require __DIR__.'/settings.php';
