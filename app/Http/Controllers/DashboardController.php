<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\LifecycleStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\DisciplineRecord;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Models\WarningLetter;
use App\Support\Exams\StudentExamList;
use App\Support\ProgramContext;
use App\Support\Readiness\ReadinessIndicator;
use App\Support\Reports\MonthlyReport;
use App\Support\Selection\SelectionFunnel;
use App\Support\Selection\SelectionTracker;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Role-specific dashboard (docs/02-spesifikasi-mvp.md §2.10, K-094): what
 * stands today, and a short list of things waiting on this user, each with a
 * link to the page where it is done.
 */
class DashboardController extends Controller
{
    /** Lifecycle statuses that still study at the LPK. */
    private const IN_TRAINING = ['aktif', 'direkomendasikan', 'seleksi'];

    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $data = match ($user->role) {
            UserRole::Pimpinan, UserRole::Admin => $this->management(),
            UserRole::Guru => $this->teacher($user),
            UserRole::PembimbingAsrama => $this->dorm(),
            UserRole::Siswa => $this->student($user),
        };

        return Inertia::render('dashboard', [
            'view' => match ($user->role) {
                UserRole::Pimpinan, UserRole::Admin => 'management',
                UserRole::Guru => 'teacher',
                UserRole::PembimbingAsrama => 'dorm',
                UserRole::Siswa => 'student',
            },
            'today' => now()->translatedFormat('l, j F Y'),
            ...$data,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function management(): array
    {
        $lifecycle = Student::query()
            ->selectRaw('lifecycle_status, count(*) as total')
            ->groupBy('lifecycle_status')
            ->pluck('total', 'lifecycle_status');

        $readiness = $this->readinessByClassroom();

        return [
            'stats' => [
                'activeStudents' => (int) $lifecycle->only(self::IN_TRAINING)->sum(),
                'runningBatches' => Batch::query()->where('status', 'berjalan')->count(),
                'attendanceRate' => $this->attendanceRate(now()->subDays(7)),
                'ready' => $readiness->sum('ready'),
                'recommended' => (int) ($lifecycle['direkomendasikan'] ?? 0),
                'inSelection' => (int) ($lifecycle['seleksi'] ?? 0),
                'inJapan' => (int) ($lifecycle['di_jepang'] ?? 0),
                'alumni' => (int) ($lifecycle['alumni'] ?? 0),
            ],
            'tasks' => $this->managementTasks($readiness),
            'lifecycle' => collect(LifecycleStatus::cases())->map(fn (LifecycleStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($lifecycle[$status->value] ?? 0),
            ])->values(),
            'batches' => $this->batchSummaries(),
            'funnel' => $this->funnel(),
            'attention' => $this->attentionList(),
        ];
    }

    /**
     * Things waiting on the head or the admin, newest decisions first.
     *
     * @param  Collection<int, array{classroom: Classroom, ready: int, undecided: int}>  $readiness
     * @return list<array{key: string, label: string, detail: string, count: int, href: string, tone: string}>
     */
    private function managementTasks(Collection $readiness): array
    {
        $tasks = [];

        $pending = WarningLetter::query()->where('status', 'diajukan')->count();

        if ($pending > 0) {
            $tasks[] = $this->task('sp', 'SP menunggu persetujuan', 'Hanya pimpinan yang menyetujui atau menolak.', $pending, route('discipline.index', ['tab' => 'sp']), 'critical');
        }

        foreach ($this->reportStatus() as $row) {
            $query = ['kelas' => $row['classroom']->id, 'bulan' => $row['period']];

            if ($row['missing'] > 0) {
                $tasks[] = $this->task('rapor_dibuat', "Rapor {$row['label']} belum dibuat · {$row['classroom']->name}", "{$row['missing']} siswa belum punya draf.", $row['missing'], route('report-cards.index', $query), 'warning');
            }

            if ($row['drafts'] > 0) {
                $tasks[] = $this->task('rapor_draf', "Rapor {$row['label']} masih draf · {$row['classroom']->name}", "{$row['complete']} sudah ada catatan guru dan siap difinalkan pimpinan.", $row['drafts'], route('report-cards.index', $query), 'warning');
            }

            if ($row['unsent'] > 0) {
                $tasks[] = $this->task('rapor_kirim', "Rapor {$row['label']} final, belum dikirim · {$row['classroom']->name}", 'Kirim tautan ke wali lewat WhatsApp.', $row['unsent'], route('report-cards.index', $query), 'info');
            }
        }

        foreach ($readiness->where('undecided', '>', 0) as $row) {
            $tasks[] = $this->task('kesiapan', "Indikator hijau, belum diputuskan · {$row['classroom']->name}", 'Guru atau pimpinan memutuskan rekomendasi.', $row['undecided'], route('readiness.index', ['kelas' => $row['classroom']->id, 'indikator' => 'hijau']), 'good');
        }

        $waiting = SelectionTracker::candidates()->count();

        if ($waiting > 0) {
            $tasks[] = $this->task('seleksi', 'Direkomendasikan, belum terdaftar seleksi', 'Daftarkan ke jadwal rekrutmen yang dibuka.', $waiting, route('selection.index'), 'info');
        }

        $unchecked = StudentDocument::query()
            ->where('status', 'ada')
            ->whereHas('student', fn (Builder $query) => $query->whereIn('lifecycle_status', [...self::IN_TRAINING, 'lolos_seleksi', 'pelatihan_pemerintah']))
            ->get(['student_id']);

        if ($unchecked->isNotEmpty()) {
            $tasks[] = $this->task('dokumen', 'Siswa dengan dokumen belum dicek', "{$unchecked->count()} berkas sudah diserahkan dan menunggu verifikasi.", $unchecked->unique('student_id')->count(), route('documents.index'), 'info');
        }

        return $tasks;
    }

    /**
     * @return array<string, mixed>
     */
    private function teacher(User $user): array
    {
        $classrooms = $this->taughtClassrooms($user);
        $ids = $classrooms->pluck('id');

        return [
            'sessionsToday' => $this->sessionsOn(now(), audience: 'kelas', teacherId: $user->id),
            'tasks' => $this->teacherTasks($user, $classrooms),
            'classrooms' => $this->classroomSummaries($classrooms),
            'attention' => $this->attentionList(classroomIds: $ids),
            'homeroom' => $classrooms->where('homeroom_teacher_id', $user->id)->pluck('name')->values(),
        ];
    }

    /**
     * Classes of running batches the teacher is homeroom of or taught in the
     * last four weeks (or will teach this week).
     *
     * @return Collection<int, Classroom>
     */
    private function taughtClassrooms(User $user): Collection
    {
        $taught = ClassSession::query()
            ->where('teacher_id', $user->id)
            ->whereNotNull('classroom_id')
            ->whereBetween('session_date', [now()->subDays(28)->toDateString(), now()->addDays(7)->toDateString()])
            ->distinct()
            ->pluck('classroom_id');

        return Classroom::query()
            ->with('batch')
            ->where(fn (Builder $query) => $query->where('homeroom_teacher_id', $user->id)->orWhereIn('id', $taught))
            ->whereHas('batch', fn (Builder $query) => $query->whereIn('status', ['berjalan', 'direncanakan']))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  Collection<int, Classroom>  $classrooms
     * @return list<array{key: string, label: string, detail: string, count: int, href: string, tone: string}>
     */
    private function teacherTasks(User $user, Collection $classrooms): array
    {
        $tasks = [];
        $ids = $classrooms->pluck('id');

        // Sessions of the past week that still have no attendance.
        $missed = ClassSession::query()
            ->where('teacher_id', $user->id)
            ->where('audience', 'kelas')
            ->where('status', '!=', 'batal')
            ->whereBetween('session_date', [now()->subDays(7)->toDateString(), now()->subDay()->toDateString()])
            ->whereDoesntHave('attendances')
            ->with('classroom')
            ->orderBy('session_date')
            ->get();

        if ($missed->isNotEmpty()) {
            $first = $missed->first();
            $tasks[] = $this->task('absen', 'Sesi minggu ini belum diabsen', $missed->map(fn (ClassSession $session) => $session->session_date->translatedFormat('D j M').' '.($session->classroom?->name ?? ''))->unique()->take(3)->implode(', '), $missed->count(), $missed->count() === 1 ? route('attendance.edit', $first) : route('attendance.index', ['tanggal' => $first->session_date->toDateString()]), 'warning');
        }

        // Paper exams of these classes that still miss scores.
        $exams = Exam::query()
            ->with('blueprint')
            ->whereIn('mode', ['kertas', 'campuran'])
            ->whereIn('status', ['dibuka', 'ditutup'])
            ->where('opens_at', '<=', now())
            ->where('opens_at', '>=', now()->subDays(30))
            ->where(fn (Builder $query) => $query->whereIn('classroom_id', $ids)->orWhere(fn (Builder $q) => $q->whereNull('classroom_id')->whereIn('batch_id', $classrooms->pluck('batch_id'))))
            ->get();

        foreach ($exams as $exam) {
            $audience = Enrollment::query()
                ->where('status', 'aktif')
                ->when($exam->classroom_id, fn (Builder $query) => $query->where('classroom_id', $exam->classroom_id), fn (Builder $query) => $query->where('batch_id', $exam->batch_id))
                ->pluck('student_id');
            $scored = ExamAttempt::query()->where('exam_id', $exam->id)->where('status', '!=', 'berlangsung')->distinct()->pluck('student_id');
            $missing = $audience->diff($scored)->count();

            if ($missing > 0 && ($exam->mode === 'kertas' || $exam->status === 'ditutup')) {
                $tasks[] = $this->task('nilai', "Nilai belum lengkap · {$exam->title}", $exam->mode === 'kertas' ? 'Input nilai lembar jawaban kertas.' : 'Siswa yang belum mengerjakan bisa diberi nilai kertas.', $missing, route('exams.paper', $exam), 'warning');
            }
        }

        // Monthly reports of the homeroom classes without the teacher's note.
        foreach ($this->reportStatus($classrooms->where('homeroom_teacher_id', $user->id)) as $row) {
            $needNote = $row['drafts'] - $row['complete'];

            if ($row['missing'] > 0 || $needNote > 0) {
                $tasks[] = $this->task('rapor', "Catatan rapor {$row['label']} · {$row['classroom']->name}", $row['missing'] > 0 ? "{$row['missing']} siswa belum punya draf rapor." : 'Tulis catatan dan target bulan depan.', max($row['missing'], $needNote), route('report-cards.index', ['kelas' => $row['classroom']->id, 'bulan' => $row['period']]), 'warning');
            }
        }

        return $tasks;
    }

    /**
     * @param  Collection<int, Classroom>  $classrooms
     * @return Collection<int, array<string, mixed>>
     */
    private function classroomSummaries(Collection $classrooms): Collection
    {
        $weeks = ProgramContext::program()?->duration_weeks ?? 17;
        $since = now()->subDays(14)->toDateString();

        return $classrooms->map(function (Classroom $classroom) use ($weeks, $since) {
            $students = Enrollment::query()->where('classroom_id', $classroom->id)->where('status', 'aktif')->pluck('student_id');
            $marks = Attendance::query()
                ->whereIn('student_id', $students)
                ->whereHas('session', fn (Builder $query) => $query->where('classroom_id', $classroom->id)->whereDate('session_date', '>=', $since))
                ->get(['status']);
            $present = $marks->whereIn('status', [AttendanceStatus::Hadir, AttendanceStatus::Terlambat])->count();

            return [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'batch' => $classroom->batch->displayName(),
                'week' => $classroom->batch->starts_on->isFuture() ? 0 : min($weeks, (int) $classroom->batch->starts_on->diffInWeeks(now()) + 1),
                'totalWeeks' => $weeks,
                'students' => $students->count(),
                'attendanceRate' => $marks->isEmpty() ? null : round($present / $marks->count() * 100, 1),
                'links' => [
                    'recap' => route('attendance.recap', ['kelas' => $classroom->id]),
                    'readiness' => route('readiness.index', ['kelas' => $classroom->id]),
                    'fitness' => route('fitness.index', ['kelas' => $classroom->id]),
                ],
            ];
        })->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function dorm(): array
    {
        $residents = Student::query()->where('lives_in_dorm', true)->whereIn('lifecycle_status', self::IN_TRAINING);

        return [
            'stats' => [
                'residents' => (clone $residents)->count(),
                'pendingWarnings' => WarningLetter::query()->where('status', 'diajukan')->count(),
            ],
            'sessionsToday' => $this->sessionsOn(now(), audience: 'asrama'),
            'recentRecords' => DisciplineRecord::query()
                ->with(['student:id,full_name,nis', 'rule:id,name,type'])
                ->whereHas('student', fn ($query) => $query->where('lives_in_dorm', true))
                ->latest('occurred_on')
                ->limit(8)
                ->get()
                ->map(fn (DisciplineRecord $record) => [
                    'id' => $record->id,
                    'studentId' => $record->student_id,
                    'student' => $record->student->full_name,
                    'nis' => $record->student->nis,
                    'rule' => $record->rule->name,
                    'points' => $record->points,
                    'date' => $record->occurred_on->translatedFormat('j M'),
                ]),
            'attention' => $this->attentionList(dormOnly: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function student(User $user): array
    {
        $student = $user->student()->with(['currentEnrollment.batch', 'currentEnrollment.classroom'])->first();

        if (! $student) {
            return ['profile' => null];
        }

        $start = ProgramContext::rule('discipline.start_points', 30);
        $readiness = ReadinessIndicator::forStudent($student);
        $report = $student->reportCards()->where('status', '!=', 'draf')->latest('period')->first();

        return [
            'profile' => [
                'id' => $student->id,
                'name' => $student->full_name,
                'nis' => $student->nis,
                'status' => $student->lifecycle_status->label(),
                'batch' => $student->currentEnrollment?->batch->displayName(),
                'classroom' => $student->currentEnrollment?->classroom?->name,
                'points' => $student->disciplinePoints($start),
                'startPoints' => $start,
                'sp1' => ProgramContext::rule('discipline.sp1_at'),
                'attendanceRate' => $this->attendanceRate(now()->subDays(30), $student->id),
            ],
            'exams' => StudentExamList::rows($student)
                ->whereIn('state', StudentExamList::UPCOMING)
                ->take(4)
                ->map(fn (array $row) => [
                    'id' => $row['id'],
                    'title' => $row['title'],
                    'kindLabel' => $row['kindLabel'],
                    'state' => $row['state'],
                    'runningAttemptId' => $row['runningAttemptId'],
                    'closesAt' => $row['closesAt'],
                    'opensAt' => $row['opensAt'],
                    'attemptsLeft' => $row['attemptsLeft'],
                ])
                ->values(),
            'readiness' => [
                'overall' => $readiness['overall'],
                'items' => array_map(fn (array $item) => [
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'status' => $item['status'],
                    'value' => $item['value'],
                    'target' => $item['target'],
                ], $readiness['items']),
            ],
            'report' => $report ? [
                'id' => $report->id,
                'label' => MonthlyReport::label($report->period),
            ] : null,
            'attempts' => ExamAttempt::query()
                ->with('exam')
                ->where('student_id', $student->id)
                ->where('status', '!=', 'berlangsung')
                ->latest('submitted_at')
                ->limit(5)
                ->get()
                ->map(fn (ExamAttempt $attempt) => [
                    'id' => $attempt->id,
                    'title' => $attempt->exam->title,
                    'score' => $attempt->score_percent,
                    'passed' => $attempt->passed,
                    'date' => $attempt->submitted_at?->translatedFormat('j M Y'),
                ]),
            'sessionsToday' => $student->currentEnrollment?->classroom_id
                ? $this->sessionsOn(now(), classroomId: $student->currentEnrollment->classroom_id)
                : [],
        ];
    }

    /**
     * @return array{key: string, label: string, detail: string, count: int, href: string, tone: string}
     */
    private function task(string $key, string $label, string $detail, int $count, string $href, string $tone): array
    {
        return compact('key', 'label', 'detail', 'count', 'href', 'tone');
    }

    /**
     * Last month's report cards per class of a running batch that already
     * studied in that month.
     *
     * @param  Collection<int, Classroom>|null  $classrooms
     * @return Collection<int, array{classroom: Classroom, period: string, label: string, missing: int, drafts: int, complete: int, unsent: int}>
     */
    private function reportStatus(?Collection $classrooms = null): Collection
    {
        $period = CarbonImmutable::now()->startOfMonth()->subMonthNoOverflow();
        $end = $period->endOfMonth();

        $classrooms ??= Classroom::query()
            ->with('batch')
            ->where('is_active', true)
            ->whereHas('batch', fn (Builder $query) => $query->where('status', 'berjalan'))
            ->orderBy('name')
            ->get();

        return $classrooms
            ->filter(fn (Classroom $classroom) => $classroom->batch->starts_on->lte($end))
            ->map(function (Classroom $classroom) use ($period, $end) {
                $roster = Enrollment::query()
                    ->where('classroom_id', $classroom->id)
                    ->whereDate('enrolled_on', '<=', $end->toDateString())
                    ->where(fn (Builder $query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $period->toDateString()))
                    ->pluck('student_id');
                $cards = ReportCard::query()
                    ->where('classroom_id', $classroom->id)
                    ->whereDate('period', $period->toDateString())
                    ->get(['student_id', 'status', 'teacher_note', 'next_target']);
                $drafts = $cards->where('status', 'draf');

                return [
                    'classroom' => $classroom,
                    'period' => $period->format('Y-m'),
                    'label' => MonthlyReport::label($period),
                    'missing' => $roster->diff($cards->pluck('student_id'))->count(),
                    'drafts' => $drafts->count(),
                    'complete' => $drafts->filter(fn (ReportCard $card) => filled($card->teacher_note) && filled($card->next_target))->count(),
                    'unsent' => $cards->where('status', 'final')->count(),
                ];
            })
            ->values();
    }

    /**
     * Readiness of every student in training, per active class: how many are
     * green, and how many of those have no decision yet.
     *
     * @return Collection<int, array{classroom: Classroom, ready: int, undecided: int}>
     */
    private function readinessByClassroom(): Collection
    {
        $enrollments = Enrollment::query()
            ->where('status', 'aktif')
            ->whereNotNull('classroom_id')
            ->whereHas('student', fn (Builder $query) => $query->whereIn('lifecycle_status', self::IN_TRAINING))
            ->with(['classroom.batch', 'student.readinessReviews'])
            ->get();

        if ($enrollments->isEmpty()) {
            return collect();
        }

        $readiness = ReadinessIndicator::forStudents($enrollments->pluck('student'));

        return $enrollments
            ->groupBy('classroom_id')
            ->map(function (Collection $rows) use ($readiness) {
                $green = $rows->filter(fn (Enrollment $row) => $readiness[$row->student_id]['overall'] === 'hijau');

                return [
                    'classroom' => $rows->first()->classroom,
                    'ready' => $green->count(),
                    'undecided' => $green->filter(fn (Enrollment $row) => $row->student->readinessReviews->isEmpty())->count(),
                ];
            })
            ->sortBy(fn (array $row) => $row['classroom']->name)
            ->values();
    }

    /**
     * Share of present/late marks among all attendance records since a date.
     */
    private function attendanceRate(CarbonInterface $since, ?int $studentId = null): ?float
    {
        $query = Attendance::query()
            ->whereHas('session', fn ($q) => $q->whereDate('session_date', '>=', $since));

        if ($studentId) {
            $query->where('student_id', $studentId);
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            return null;
        }

        $present = (clone $query)->whereIn('status', [AttendanceStatus::Hadir->value, AttendanceStatus::Terlambat->value])->count();

        return round($present / $total * 100, 1);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function batchSummaries(): Collection
    {
        $weeks = ProgramContext::program()?->duration_weeks ?? 17;

        return Batch::query()
            ->withCount([
                'enrollments as active_count' => fn ($query) => $query->where('status', 'aktif'),
                'classrooms',
            ])
            ->whereIn('status', ['berjalan', 'direncanakan'])
            ->orderByDesc('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->displayName(),
                'status' => $batch->status,
                'startsOn' => $batch->starts_on->translatedFormat('j M Y'),
                'activeCount' => $batch->active_count,
                'classroomsCount' => $batch->classrooms_count,
                'week' => $batch->starts_on->isFuture() ? 0 : min($weeks, (int) $batch->starts_on->diffInWeeks(now()) + 1),
                'totalWeeks' => $weeks,
            ]);
    }

    /**
     * Selection funnel of the most recent finished batch.
     *
     * @return array<string, mixed>|null
     */
    private function funnel(): ?array
    {
        $batch = Batch::query()->where('status', 'selesai')->orderByDesc('number')->first();

        return $batch ? SelectionFunnel::summary($batch) : null;
    }

    /**
     * Students in training who need attention: low discipline points or low attendance.
     *
     * @param  Collection<int, int>|null  $classroomIds  only students active in these classes
     * @return Collection<int, array<string, mixed>>
     */
    private function attentionList(bool $dormOnly = false, ?Collection $classroomIds = null): Collection
    {
        $start = (int) ProgramContext::rule('discipline.start_points', 30);
        $sp1 = ProgramContext::rule('discipline.sp1_at');
        $minAttendance = ProgramContext::rule('attendance.min_percent');
        $since = now()->subDays(14)->toDateString();

        $students = Student::query()
            ->whereIn('lifecycle_status', self::IN_TRAINING)
            ->when($dormOnly, fn ($query) => $query->where('lives_in_dorm', true))
            ->when($classroomIds !== null, fn ($query) => $query->whereHas('enrollments', fn ($q) => $q->where('status', 'aktif')->whereIn('classroom_id', $classroomIds)))
            ->withSum('disciplineRecords as points_delta', 'points')
            ->withCount([
                'attendances as attendance_total' => fn ($query) => $query->whereHas('session', fn ($q) => $q->whereDate('session_date', '>=', $since)),
                'attendances as attendance_present' => fn ($query) => $query
                    ->whereIn('status', ['hadir', 'terlambat'])
                    ->whereHas('session', fn ($q) => $q->whereDate('session_date', '>=', $since)),
            ])
            ->with('currentEnrollment.batch', 'currentEnrollment.classroom')
            ->get();

        return $students
            ->map(function (Student $student) use ($start, $sp1, $minAttendance) {
                $points = $start + (int) $student->points_delta;
                $rate = $student->attendance_total > 0 ? round($student->attendance_present / $student->attendance_total * 100, 1) : null;
                $lowPoints = $sp1 !== null && $points <= (int) $sp1;
                $lowAttendance = $rate !== null && $minAttendance !== null && $rate < (float) $minAttendance;
                $reasons = [];

                if ($lowPoints) {
                    $reasons[] = "Poin disiplin {$points}";
                }

                if ($lowAttendance) {
                    $reasons[] = "Kehadiran {$rate}%";
                }

                return [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'nis' => $student->nis,
                    'batch' => $student->currentEnrollment?->batch->displayName(),
                    'classroom' => $student->currentEnrollment?->classroom?->name,
                    'points' => $points,
                    'attendanceRate' => $rate,
                    'lowPoints' => $lowPoints,
                    'lowAttendance' => $lowAttendance,
                    'reasons' => $reasons,
                ];
            })
            ->filter(fn (array $row) => $row['reasons'] !== [])
            ->sortBy('points')
            ->take(8)
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function sessionsOn(CarbonInterface $date, ?string $audience = null, ?int $classroomId = null, ?int $teacherId = null): Collection
    {
        return ClassSession::query()
            ->with(['classroom.batch', 'unit', 'teacher'])
            ->withCount('attendances')
            ->whereDate('session_date', $date->toDateString())
            ->when($audience, fn ($query) => $query->where('audience', $audience))
            ->when($classroomId, fn ($query) => $query->where('classroom_id', $classroomId))
            ->when($teacherId, fn ($query) => $query->where('teacher_id', $teacherId))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (ClassSession $session) => [
                'id' => $session->id,
                'time' => substr($session->starts_at, 0, 5).'–'.substr($session->ends_at, 0, 5),
                'type' => $session->session_type->label(),
                'isFmd' => in_array($session->session_type, [SessionType::FmdFisik, SessionType::FmdMatematika, SessionType::FmdWawancara], true),
                'fitnessHref' => $session->session_type === SessionType::FmdFisik && $session->classroom_id
                    ? route('fitness.edit', ['kelas' => $session->classroom_id, 'tanggal' => $session->session_date->toDateString()])
                    : null,
                'classroom' => $session->classroom?->name ?? 'Asrama',
                'batch' => $session->classroom?->batch->displayName(),
                'unit' => $session->unit?->title,
                'teacher' => $session->teacher?->name,
                'attendanceCount' => $session->attendances_count,
                'status' => $session->status,
            ]);
    }
}
