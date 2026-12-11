<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Enums\FitnessTestType;
use App\Enums\LifecycleStatus;
use App\Enums\MilestoneType;
use App\Enums\SelectionStage;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\DisciplineRule;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamBlueprint;
use App\Models\Program;
use App\Models\RecruitmentRound;
use App\Models\ReportCard;
use App\Models\RuleSet;
use App\Models\ScheduleTemplate;
use App\Models\SelectionParticipation;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Support\Discipline\DisciplineLedger;
use App\Support\Exams\ExamBuilder;
use App\Support\Exams\ExamScorer;
use App\Support\Fmd\InterviewRubric;
use App\Support\ProgramContext;
use App\Support\Readiness\ReadinessIndicator;
use App\Support\Reports\MonthlyReport;
use App\Support\Students\Lifecycle;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * DEMO cohort for the presentation (K-001): batches 137–142 plus older
 * batches whose students are now in Japan or alumni. Every person here is
 * fictional. Dates are relative to "today" so the demo stays current.
 *
 * Story per batch:
 *  - 137 (finished): 10 passed the official selection and are in government
 *    training, 4 failed and repeat in 140/141, 2 are in the current selection,
 *    2 are recommended and waiting, 2 not ready (repeat), 2 dropped out.
 *  - 138 (week ~15): 6 recommended, 4 of them in the current selection.
 *  - 139, 140 (two shifts), 141 (with two 17-year-olds): in training.
 *  - 142: planned, registration open.
 *  - 124 and 118: in Japan. 96: returned, alumni.
 */
class DemoCohortSeeder extends Seeder
{
    private Program $program;

    private RuleSet $rules;

    private ScheduleTemplate $template;

    private CarbonImmutable $today;

    /** @var array<string, User> */
    private array $staff = [];

    /** @var Collection<string, int> */
    private Collection $units;

    /** @var Collection<string, DisciplineRule> */
    private Collection $disciplineRules;

    private string $passwordHash;

    private string $consentVersion;

    /** @var array<int, float> per-student attendance reliability */
    private array $reliability = [];

    /** @var list<int> students that need attention in the demo */
    private array $problemStudents = [];

    private ?int $nearThreshold = null;

    public function run(): void
    {
        mt_srand(2026);
        fake('id_ID')->seed(2026);

        $this->today = now()->startOfDay();
        $this->program = ProgramContext::program();
        $this->rules = ProgramContext::ruleSet();
        $this->template = ScheduleTemplate::query()->where('is_default', true)->firstOrFail();
        $this->staff = User::query()->where('role', '!=', UserRole::Siswa)->get()->keyBy('username')->all();
        $this->units = CurriculumUnit::query()->where('program_id', $this->program->id)->orderBy('sequence')->pluck('id', 'code');
        $this->disciplineRules = DisciplineRule::query()->get()->keyBy('code');
        $this->passwordHash = Hash::make('password');
        $this->consentVersion = (string) Setting::get('privacy.consent_version', '2026-12-v1');

        $batches = $this->batches();
        $classrooms = $this->classrooms($batches);
        $students = $this->students($batches, $classrooms);

        $this->sessionsAndAttendance($batches, $classrooms);
        $this->fitness($batches);
        $this->exams($batches, $classrooms);
        $this->interviews($students);
        $this->discipline($batches);
        $this->selection($students);
        $this->olderCohorts($batches);
        $this->prepareForSelection($batches);
        $this->freshReviews($students);
        $this->reportCards($classrooms);
    }

    // ------------------------------------------------------------------
    // Batches and classrooms
    // ------------------------------------------------------------------

    /**
     * @return array<int, Batch>
     */
    private function batches(): array
    {
        $weeks = $this->program->duration_weeks ?? 17;
        $offsets = [142 => 1, 141 => 0, 140 => -1, 139 => -2, 138 => -3, 137 => -4, 124 => -17, 118 => -23, 96 => -45];
        $batches = [];

        foreach ($offsets as $number => $monthOffset) {
            $startsOn = $this->firstTuesday($this->today->copy()->startOfMonth()->addMonthsNoOverflow($monthOffset));
            $plannedEnd = $startsOn->copy()->addWeeks($weeks)->subDay();

            $status = match (true) {
                $startsOn->isAfter($this->today) => 'direncanakan',
                $plannedEnd->isBefore($this->today) => 'selesai',
                default => 'berjalan',
            };

            $batches[$number] = Batch::query()->create([
                'program_id' => $this->program->id,
                'number' => $number,
                'name' => "Angkatan {$number}",
                'registration_opens_on' => $startsOn->copy()->subMonth(),
                'starts_on' => $startsOn,
                'planned_end_on' => $plannedEnd,
                'status' => $status,
                'notes' => $number === 142 ? 'Pendaftaran dibuka.' : null,
            ]);
        }

        return $batches;
    }

    /**
     * @param  array<int, Batch>  $batches
     * @return array<string, Classroom>
     */
    private function classrooms(array $batches): array
    {
        $plan = [
            '137-A' => [137, 'penuh', 'guru1'],
            '138-A' => [138, 'penuh', 'guru1'],
            '139-A' => [139, 'penuh', 'guru2'],
            '140-A' => [140, 'pagi', 'guru2'],
            '140-B' => [140, 'siang', 'guru1'],
            '141-A' => [141, 'penuh', 'guru2'],
            '142-A' => [142, 'penuh', 'guru1'],
        ];

        $classrooms = [];

        foreach ($plan as $name => [$batch, $shift, $teacher]) {
            $classrooms[$name] = Classroom::query()->create([
                'batch_id' => $batches[$batch]->id,
                'name' => $name,
                'shift' => $shift,
                'homeroom_teacher_id' => $this->staff[$teacher]->id,
                'schedule_template_id' => $this->template->id,
                'capacity' => 25,
                'is_active' => $batches[$batch]->status !== 'selesai',
            ]);
        }

        return $classrooms;
    }

    // ------------------------------------------------------------------
    // Students
    // ------------------------------------------------------------------

    /**
     * @param  array<int, Batch>  $batches
     * @param  array<string, Classroom>  $classrooms
     * @return array<int, list<Student>>
     */
    private function students(array $batches, array $classrooms): array
    {
        $students = [];

        // Batch 137 (finished) with its outcomes.
        $outcomes137 = [
            ...array_fill(0, 10, 'lolos'),
            ...array_fill(0, 4, 'gugur'),
            ...array_fill(0, 2, 'seleksi'),
            ...array_fill(0, 2, 'direkomendasikan'),
            ...array_fill(0, 2, 'belum_siap'),
            ...array_fill(0, 2, 'berhenti'),
        ];

        foreach ($outcomes137 as $index => $outcome) {
            $status = match ($outcome) {
                'lolos' => LifecycleStatus::PelatihanPemerintah,
                'seleksi' => LifecycleStatus::Seleksi,
                'direkomendasikan' => LifecycleStatus::Direkomendasikan,
                'berhenti' => LifecycleStatus::Berhenti,
                default => LifecycleStatus::Aktif,
            };

            $student = $this->makeStudent($batches[137], $index + 1, $status, ['outcome' => $outcome]);
            $this->enroll($student, $batches[137], $classrooms['137-A'], status: $outcome === 'berhenti' ? 'berhenti' : 'selesai', endReason: $outcome === 'berhenti' ? 'Mengundurkan diri' : null);
            $students[137][] = $student;
        }

        // Repeaters from 137 move to 140 and 141 with full history.
        $repeaters = collect($students[137])->filter(fn (Student $s) => in_array($s->getAttribute('demo_outcome'), ['gugur', 'belum_siap'], true))->values();

        foreach ($repeaters as $i => $student) {
            [$batch, $classroom] = $i < 2 ? [140, '140-A'] : [141, '141-A'];
            $this->enroll($student, $batches[$batch], $classrooms[$classroom], isRepeat: true);
            $this->logStatus($student, LifecycleStatus::Aktif, LifecycleStatus::Aktif, 'Mengulang gratis di Angkatan '.$batch, $batches[$batch]->starts_on);
        }

        // Batch 138: 6 recommended (4 already in selection), the rest active.
        foreach (range(1, 22) as $n) {
            $status = match (true) {
                $n <= 4 => LifecycleStatus::Seleksi,
                $n <= 6 => LifecycleStatus::Direkomendasikan,
                default => LifecycleStatus::Aktif,
            };
            $student = $this->makeStudent($batches[138], $n, $status, ['outcome' => $n <= 6 ? 'direkomendasikan' : null]);
            $this->enroll($student, $batches[138], $classrooms['138-A']);
            $students[138][] = $student;
        }

        foreach ([139 => [21, ['139-A']], 140 => [22, ['140-A', '140-B']], 141 => [20, ['141-A']]] as $number => [$count, $rooms]) {
            foreach (range(1, $count) as $n) {
                $minor = $number === 141 && $n <= 2;
                $student = $this->makeStudent($batches[$number], $n, LifecycleStatus::Aktif, ['minor' => $minor]);
                $room = $rooms[count($rooms) > 1 && $n % 2 === 0 ? 1 : 0];
                $this->enroll($student, $batches[$number], $classrooms[$room]);
                $students[$number][] = $student;
            }
        }

        // Students the dashboard should flag.
        $this->problemStudents = [
            $students[138][9]->id,
            $students[139][4]->id,
            $students[140][6]->id,
        ];
        $this->reliability[$students[139][4]->id] = 0.72;

        // 22 points in class 140-A: one more "terlambat" (−2) reaches SP1
        // during the live demo.
        $this->nearThreshold = $students[140][2]->id;

        return $students;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function makeStudent(Batch $batch, int $sequence, LifecycleStatus $status, array $options = []): Student
    {
        $faker = fake('id_ID');
        $name = $faker->firstNameMale().' '.$faker->lastName();
        $birthDate = ($options['minor'] ?? false)
            ? $batch->starts_on->copy()->subYears(17)->subMonths(mt_rand(1, 6))
            : $batch->starts_on->copy()->subYears(mt_rand(18, 24))->subDays(mt_rand(30, 330));
        $education = ['SMA', 'SMK_TEKNIS', 'SMK_TEKNIS', 'SMK_NONTEKNIS'][mt_rand(0, 3)];
        $nis = sprintf('%03d%04d', $batch->number, $sequence);

        $hasAccount = in_array($status, [LifecycleStatus::Aktif, LifecycleStatus::Direkomendasikan, LifecycleStatus::Seleksi, LifecycleStatus::PelatihanPemerintah], true);

        $user = $hasAccount ? User::query()->create([
            'name' => $name,
            'username' => $nis,
            'role' => UserRole::Siswa,
            'password' => $this->passwordHash,
            'is_active' => true,
        ]) : null;

        $student = Student::query()->create([
            'user_id' => $user?->id,
            'nis' => $nis,
            'full_name' => $name,
            'nickname' => explode(' ', $name)[0],
            'gender' => 'L',
            'birth_place' => $this->regency(),
            'birth_date' => $birthDate,
            'phone' => '08'.mt_rand(11, 99).mt_rand(1000, 9999).mt_rand(1000, 9999),
            'address' => 'Alamat contoh, '.$this->regency(),
            'province' => mt_rand(1, 6) === 1 ? 'DI Yogyakarta' : 'Jawa Tengah',
            'regency' => $this->regency(),
            'education_level' => $education,
            'education_major' => match ($education) {
                'SMK_TEKNIS' => ['Teknik Mesin', 'Teknik Otomotif', 'Teknik Listrik', 'Teknik Pengelasan'][mt_rand(0, 3)],
                'SMK_NONTEKNIS' => ['Akuntansi', 'Pemasaran', 'Perhotelan'][mt_rand(0, 2)],
                default => ['IPA', 'IPS'][mt_rand(0, 1)],
            },
            'graduation_year' => (int) $birthDate->copy()->addYears(18)->format('Y'),
            'initial_height_cm' => mt_rand(1580, 1780) / 10,
            'initial_weight_kg' => mt_rand(500, 720) / 10,
            'lives_in_dorm' => mt_rand(1, 100) <= 60,
            'lifecycle_status' => $status,
            'target_level' => mt_rand(1, 4) === 1 ? 'JFT_A2' : 'JFT_A1',
            'lead_source' => ['Instagram', 'TikTok', 'Website', 'Referensi alumni', 'Facebook'][mt_rand(0, 4)],
            'joined_on' => $batch->starts_on->copy()->subDays(mt_rand(3, 20)),
        ]);

        $student->setAttribute('demo_outcome', $options['outcome'] ?? null);
        $this->reliability[$student->id] = mt_rand(90, 99) / 100;

        $this->guardiansAndConsents($student, $options['minor'] ?? false);
        $this->documentsAndMedical($student, $status);
        $this->logStatus($student, null, LifecycleStatus::Aktif, 'Masuk '.$batch->displayName(), $batch->starts_on);

        if ($status !== LifecycleStatus::Aktif) {
            $this->statusPath($student, $status, $batch);
        }

        return $student;
    }

    private function guardiansAndConsents(Student $student, bool $minor): void
    {
        $faker = fake('id_ID');
        $family = explode(' ', $student->full_name);
        $father = $faker->firstNameMale().' '.end($family);

        $student->guardians()->createMany([
            ['name' => $father, 'relationship' => 'ayah', 'phone' => '08'.mt_rand(11, 99).mt_rand(10000000, 99999999), 'is_primary' => true],
            ['name' => $faker->firstNameFemale(), 'relationship' => 'ibu', 'phone' => '08'.mt_rand(11, 99).mt_rand(10000000, 99999999), 'is_primary' => false],
        ]);

        $grantedAt = $student->joined_on;
        $consents = ['data_pribadi', 'kontak_wali', 'notifikasi_whatsapp'];

        if ($minor) {
            $consents[] = 'persetujuan_wali_minor';
        }

        foreach ($consents as $type) {
            $byGuardian = $type === 'persetujuan_wali_minor' || $minor;

            $student->consents()->create([
                'type' => $type,
                'version' => $this->consentVersion,
                'granted' => true,
                'granted_by_name' => $byGuardian ? $father : $student->full_name,
                'granted_by_relationship' => $byGuardian ? 'ayah' : 'diri_sendiri',
                'granted_at' => $grantedAt,
                'recorded_by' => $this->staff['admin']->id,
            ]);
        }
    }

    private function documentsAndMedical(Student $student, LifecycleStatus $status): void
    {
        $ready = $status !== LifecycleStatus::Aktif;

        foreach (DocumentType::cases() as $type) {
            $documentStatus = match (true) {
                $type === DocumentType::Paspor => in_array($status, [LifecycleStatus::PelatihanPemerintah, LifecycleStatus::DiJepang, LifecycleStatus::Alumni], true) ? 'terverifikasi' : 'belum',
                $type === DocumentType::Skck => in_array($status, [LifecycleStatus::Berangkat, LifecycleStatus::DiJepang, LifecycleStatus::Alumni], true) ? 'terverifikasi' : 'belum',
                $ready => 'terverifikasi',
                default => ['belum', 'ada', 'ada', 'terverifikasi'][mt_rand(0, 3)],
            };

            $student->documents()->create([
                'document_type' => $type,
                'status' => $documentStatus,
                'verified_by' => $documentStatus === 'terverifikasi' ? $this->staff['admin']->id : null,
                'verified_at' => $documentStatus === 'terverifikasi' ? $student->joined_on->copy()->addWeeks(3) : null,
            ]);
        }

        if ($ready || mt_rand(1, 3) === 1) {
            $followUp = ! $ready && mt_rand(1, 6) === 1;

            $student->medicalChecks()->create([
                'type' => 'pra_mcu',
                'checked_on' => $student->joined_on->copy()->addWeeks(4),
                'result' => $followUp ? 'tindak_lanjut' : 'lolos',
                'summary' => $followUp ? 'Perlu pemeriksaan ulang gigi' : null,
                'recorded_by' => $this->staff['admin']->id,
            ]);
        }
    }

    /**
     * Status history from "aktif" to the student's current lifecycle status.
     */
    private function statusPath(Student $student, LifecycleStatus $target, Batch $batch): void
    {
        $recommendedOn = $batch->starts_on->copy()->addWeeks(10);
        $selectionOn = $batch->starts_on->copy()->addWeeks(11);
        $passedOn = $batch->starts_on->copy()->addWeeks(13);

        $path = match ($target) {
            LifecycleStatus::Direkomendasikan => [[LifecycleStatus::Direkomendasikan, $recommendedOn, 'Memenuhi indikator kesiapan']],
            LifecycleStatus::Seleksi => [[LifecycleStatus::Direkomendasikan, $recommendedOn, 'Memenuhi indikator kesiapan'], [LifecycleStatus::Seleksi, $selectionOn, 'Terdaftar seleksi resmi']],
            LifecycleStatus::PelatihanPemerintah => [
                [LifecycleStatus::Direkomendasikan, $recommendedOn, 'Memenuhi indikator kesiapan'],
                [LifecycleStatus::Seleksi, $selectionOn, 'Terdaftar seleksi resmi'],
                [LifecycleStatus::LolosSeleksi, $passedOn, 'Lolos 8 tahap seleksi'],
                [LifecycleStatus::PelatihanPemerintah, $passedOn->copy()->addWeeks(2), 'Mulai pendalaman materi'],
            ],
            LifecycleStatus::Berhenti => [[LifecycleStatus::Berhenti, $batch->starts_on->copy()->addWeeks(6), 'Mengundurkan diri']],
            default => [],
        };

        $from = LifecycleStatus::Aktif;

        foreach ($path as [$to, $date, $reason]) {
            $this->logStatus($student, $from, $to, $reason, $date);
            $from = $to;
        }
    }

    private function logStatus(Student $student, ?LifecycleStatus $from, LifecycleStatus $to, string $reason, CarbonInterface $at): void
    {
        $student->statusLogs()->create([
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by' => $this->staff['admin']->id,
            'changed_at' => $at,
        ]);
    }

    private function enroll(Student $student, Batch $batch, Classroom $classroom, string $status = 'aktif', bool $isRepeat = false, ?string $endReason = null): Enrollment
    {
        return Enrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'classroom_id' => $classroom->id,
            'enrolled_on' => $batch->starts_on,
            'status' => $status,
            'is_repeat' => $isRepeat,
            'ended_on' => $status === 'aktif' ? null : min($batch->planned_end_on, $this->today)->copy(),
            'end_reason' => $endReason,
        ]);
    }

    // ------------------------------------------------------------------
    // Sessions and attendance
    // ------------------------------------------------------------------

    /**
     * @param  array<int, Batch>  $batches
     * @param  array<string, Classroom>  $classrooms
     */
    private function sessionsAndAttendance(array $batches, array $classrooms): void
    {
        $slots = $this->template->slots()->get();
        $until = $this->today->copy()->addDays(6);
        $now = now();
        $attendanceRows = [];

        foreach ($classrooms as $classroom) {
            $batch = collect($batches)->firstWhere('id', $classroom->batch_id);

            if ($batch->status !== 'berjalan') {
                continue;
            }

            $roster = Enrollment::query()->where('classroom_id', $classroom->id)->where('status', 'aktif')->pluck('student_id');
            // Full history from the batch start, so chapter progress and the
            // attendance recap look like a class that has really been running.
            for ($date = $batch->starts_on->copy(); $date->lte($until); $date = $date->addDay()) {
                $classDayIndex = $this->classDayIndex($batch->starts_on, $date);

                foreach ($slots->where('day_of_week', $date->dayOfWeekIso)->where('audience', 'kelas') as $slot) {
                    $isLanguage = in_array($slot->session_type, [SessionType::Bahasa, SessionType::Kaiwa], true);
                    $unitCode = $isLanguage ? $this->unitForClassDay($classDayIndex) : null;
                    $isPast = $date->lt($this->today);

                    $sessionId = DB::table('class_sessions')->insertGetId([
                        'classroom_id' => $classroom->id,
                        'schedule_slot_id' => $slot->id,
                        'session_date' => $date->toDateString(),
                        'starts_at' => $slot->starts_at,
                        'ends_at' => $slot->ends_at,
                        'session_type' => $slot->session_type->value,
                        'audience' => 'kelas',
                        'curriculum_unit_id' => $unitCode ? $this->units[$unitCode] : null,
                        'teacher_id' => $isLanguage ? $classroom->homeroom_teacher_id : $this->staff['guru3']->id,
                        'topic' => $isLanguage ? ($unitCode ? null : 'Review & persiapan tryout') : $slot->label,
                        'status' => $isPast ? 'selesai' : 'terjadwal',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    if ($isPast) {
                        foreach ($roster as $studentId) {
                            $attendanceRows[] = $this->attendanceRow($sessionId, $studentId, $classroom->homeroom_teacher_id, $date, $slot->starts_at, $now);
                        }
                    }
                }
            }
        }

        // Dorm night study (jisshujikan) for dorm residents of running batches.
        $residents = Student::query()->where('lives_in_dorm', true)
            ->whereIn('lifecycle_status', ['aktif', 'direkomendasikan', 'seleksi'])
            ->whereHas('enrollments', fn ($q) => $q->where('status', 'aktif'))
            ->pluck('id');

        for ($date = $this->today->copy()->subDays(14); $date->lte($until); $date = $date->addDay()) {
            foreach ($slots->where('day_of_week', $date->dayOfWeekIso)->where('audience', 'asrama') as $slot) {
                $isPast = $date->lt($this->today);

                $sessionId = DB::table('class_sessions')->insertGetId([
                    'classroom_id' => null,
                    'schedule_slot_id' => $slot->id,
                    'session_date' => $date->toDateString(),
                    'starts_at' => $slot->starts_at,
                    'ends_at' => $slot->ends_at,
                    'session_type' => SessionType::Jisshujikan->value,
                    'audience' => 'asrama',
                    'teacher_id' => $this->staff['asrama']->id,
                    'topic' => 'Belajar mandiri diawasi',
                    'status' => $isPast ? 'selesai' : 'terjadwal',
                    'notes' => 'Jam belum fix',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($isPast) {
                    foreach ($residents as $studentId) {
                        $attendanceRows[] = $this->attendanceRow($sessionId, $studentId, $this->staff['asrama']->id, $date, $slot->starts_at, $now);
                    }
                }
            }
        }

        foreach (array_chunk($attendanceRows, 300) as $chunk) {
            DB::table('attendances')->insert($chunk);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function attendanceRow(int $sessionId, int $studentId, ?int $recordedBy, CarbonInterface $date, string $startsAt, CarbonInterface $now): array
    {
        $reliability = $this->reliability[$studentId] ?? 0.95;
        $roll = mt_rand(1, 1000) / 1000;

        $status = match (true) {
            $roll <= $reliability => 'hadir',
            $roll <= $reliability + 0.02 => 'terlambat',
            $roll <= $reliability + 0.04 => 'izin',
            $roll <= $reliability + 0.06 => 'sakit',
            default => 'alpa',
        };

        return [
            'class_session_id' => $sessionId,
            'student_id' => $studentId,
            'status' => $status,
            'recorded_by' => $recordedBy,
            'recorded_at' => $date->copy()->setTimeFromTimeString($startsAt)->addMinutes(10),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * Number of class days (Tue/Wed/Thu/Sat) from the batch start up to and including the date.
     */
    private function classDayIndex(CarbonInterface $start, CarbonInterface $date): int
    {
        $count = 0;

        for ($day = $start->copy(); $day->lte($date); $day = $day->addDay()) {
            if (in_array($day->dayOfWeekIso, [2, 3, 4, 6], true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * K-012: 8 class days of kana (4 hiragana, 4 katakana), then one chapter per class day.
     */
    private function unitForClassDay(int $index): ?string
    {
        return match (true) {
            $index <= 0 => null,
            $index <= 4 => 'KANA-H',
            $index <= 8 => 'KANA-K',
            $index - 8 <= 35 => sprintf('BAB-%02d', $index - 8),
            default => null,
        };
    }

    // ------------------------------------------------------------------
    // Fitness, exams, interviews
    // ------------------------------------------------------------------

    /**
     * @param  array<int, Batch>  $batches
     */
    private function fitness(array $batches): void
    {
        $now = now();
        $rows = [];

        foreach ([137, 138, 139, 140, 141] as $number) {
            $batch = $batches[$number];
            $studentIds = Enrollment::query()->where('batch_id', $batch->id)->pluck('student_id');
            $allFridays = $this->fridaysBetween($batch->starts_on, min($batch->planned_end_on, $this->today));
            $fridays = array_slice($allFridays, -8);
            // Weeks trained before the seeded window: older batches start fitter.
            $earlier = count($allFridays) - count($fridays);

            foreach ($studentIds as $studentId) {
                $run = mt_rand(780, 900);
                $push = mt_rand(16, 28);
                $sit = mt_rand(14, 22);
                $isProblem = in_array($studentId, $this->problemStudents, true);
                $run = max(640, $run - $earlier * ($isProblem ? 4 : 12));
                $push = min(44, $push + intdiv($earlier * 3, 2));
                $sit = min(36, $sit + $earlier);

                $height = mt_rand(1555, 1760) / 10;
                $weight = mt_rand(520, 720) / 10;

                foreach ($fridays as $week => $friday) {
                    // Height and weight on the first and the latest test day.
                    if ($week === 0 || $week === count($fridays) - 1) {
                        $weight = round($weight + ($week === 0 ? 0 : mt_rand(-15, 10) / 10), 1);

                        foreach ([[FitnessTestType::TinggiBadan, $height, 'cm'], [FitnessTestType::BeratBadan, $weight, 'kg']] as [$type, $value, $unit]) {
                            $rows[] = [
                                'student_id' => $studentId,
                                'tested_on' => $friday->toDateString(),
                                'test_type' => $type->value,
                                'value' => $value,
                                'unit' => $unit,
                                'recorded_by' => $this->staff['guru3']->id,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    $run = max(610, $run - mt_rand($isProblem ? 0 : 6, $isProblem ? 8 : 18));
                    $push = min(48, $push + mt_rand(0, 3));
                    $sit = min(40, $sit + mt_rand(0, 2));

                    foreach ([[FitnessTestType::Lari2400, $run, 'detik'], [FitnessTestType::PushUp, $push, 'kali'], [FitnessTestType::SitUp, $sit, 'kali']] as [$type, $value, $unit]) {
                        $rows[] = [
                            'student_id' => $studentId,
                            'tested_on' => $friday->toDateString(),
                            'test_type' => $type->value,
                            'value' => $value,
                            'unit' => $unit,
                            'recorded_by' => $this->staff['guru3']->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }
        }

        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('fitness_tests')->insert($chunk);
        }
    }

    /**
     * Exams are built from blueprints by ExamBuilder and scored by
     * ExamScorer, exactly like exams made in the app, so pass marks come
     * from the rule set (K-020, K-022). CBT attempts get answers per
     * question, which feeds the item analysis on the exam page.
     *
     * History: weekly math simulations on paper (batches 137–141) and two
     * CBT tryouts for batches 137–139. Open now for the live demo: the
     * tryout of class 140-A (CBT + paper), a kana quiz for 141-A, a
     * JFT-Basic sample for 139-A, and a draft quiz for 140-B.
     *
     * @param  array<int, Batch>  $batches
     * @param  array<string, Classroom>  $classrooms
     */
    private function exams(array $batches, array $classrooms): void
    {
        $blueprints = ExamBlueprint::query()->get()->keyBy('code');
        $bab12 = [$this->units['KANA-H'], $this->units['BAB-12']];

        foreach ([137, 138, 139, 140, 141] as $number) {
            $batch = $batches[$number];
            $studentIds = Enrollment::query()->where('batch_id', $batch->id)->pluck('student_id');
            $fridays = array_slice($this->fridaysBetween($batch->starts_on->addWeeks(2), min($batch->planned_end_on, $this->today->subDay())), -4);

            foreach ($fridays as $week => $friday) {
                $exam = $this->createExam($blueprints['SIMULASI-MTK'], $batch, null, "Simulasi matematika — {$batch->displayName()} — ".$friday->translatedFormat('j M'), 'kertas', $friday->setTime(8, 0));

                foreach ($studentIds as $studentId) {
                    $correct = min(50, mt_rand(24, 38) + $week * mt_rand(1, 3) + ($number <= 138 ? 4 : 0) - (in_array($studentId, $this->problemStudents, true) ? 6 : 0));
                    $this->paperAttempt($exam, $studentId, $correct / 50, $friday->setTime(9, 0));
                }
            }

            if ($number <= 139) {
                foreach ([3, 1] as $i => $weeksAgo) {
                    $date = min($batch->planned_end_on, $this->today)->subWeeks($weeksAgo)->next(CarbonInterface::SATURDAY)->setTime(8, 0);
                    $date = $date->isBefore($this->today) ? $date : $date->subWeek();
                    $exam = $this->createExam($blueprints['TRYOUT-IMJ-12'], $batch, null, 'Tryout bahasa IM Japan #'.($i + 1)." — {$batch->displayName()}", 'cbt', $date, units: $bab12);

                    foreach ($studentIds as $studentId) {
                        $percent = min(98, mt_rand(55, 85) + $i * mt_rand(3, 10) - (in_array($studentId, $this->problemStudents, true) ? 12 : 0));
                        $this->cbtAttempt($exam, $studentId, $percent / 100, $date->addMinutes(mt_rand(0, 5)));
                    }
                }
            }
        }

        $opened = $this->today->subDay()->setTime(8, 0);

        // Class 140-A: tryout bab 1–12, CBT + paper. Some have finished; the
        // demo student 1400001 has not, to show the whole flow live.
        $tryout = $this->createExam($blueprints['TRYOUT-IMJ-12'], $batches[140], $classrooms['140-A'], 'Tryout bahasa IM Japan #1 — Kelas 140-A', 'campuran', $opened, $this->today->addDays(6)->setTime(17, 0), 'dibuka', $bab12);
        $class140 = Enrollment::query()->where('enrollments.classroom_id', $classrooms['140-A']->id)->where('enrollments.status', 'aktif')
            ->join('students', 'students.id', '=', 'enrollments.student_id')->orderBy('students.nis')->pluck('students.id', 'students.nis');

        foreach ($class140->except('1400001')->values()->take(7) as $i => $studentId) {
            $afternoon = $opened->setTime(13, 0)->addMinutes($i * 3);

            if ($i < 2) {
                $this->paperAttempt($tryout, $studentId, mt_rand(60, 85) / 100, $opened->setTime(15, 0), $this->staff['guru2']);

                continue;
            }

            $this->cbtAttempt($tryout, $studentId, mt_rand(45, 90) / 100, $afternoon, tabSwitches: $i === 4 ? 2 : 0);

            if ($i === 2) {
                // A second try after a failed first one (limit from the rule set).
                $this->cbtAttempt($tryout, $studentId, 0.82, $afternoon->addHours(2), attemptNo: 2);
            }
        }

        $this->createExam($blueprints['KUIS-KANA'], $batches[141], $classrooms['141-A'], 'Kuis huruf kana — Kelas 141-A', 'cbt', $opened, $this->today->addDays(3)->setTime(17, 0), 'dibuka', [$this->units['KANA-H'], $this->units['KANA-K']]);

        $jft = $this->createExam($blueprints['JFT-BASIC-MOCK'], $batches[139], $classrooms['139-A'], 'Contoh JFT-Basic — Kelas 139-A', 'cbt', $opened, $this->today->addDays(7)->setTime(17, 0), 'dibuka');

        foreach (Enrollment::query()->where('classroom_id', $classrooms['139-A']->id)->limit(3)->pluck('student_id') as $i => $studentId) {
            $this->cbtAttempt($jft, $studentId, mt_rand(55, 85) / 100, $opened->setTime(10, 0)->addMinutes($i * 7));
        }

        $this->createExam($blueprints['KUIS-BAB'], $batches[140], $classrooms['140-B'], 'Kuis bab 5–6 — Kelas 140-B', 'cbt', $this->today->addDay()->setTime(9, 0), $this->today->addDay()->setTime(12, 0), 'draf', [$this->units['BAB-05'], $this->units['BAB-06']]);
    }

    /**
     * @param  array{0: int, 1: int}|null  $units  chapter range for the questions
     */
    private function createExam(ExamBlueprint $blueprint, Batch $batch, ?Classroom $classroom, string $title, string $mode, CarbonInterface $opensAt, ?CarbonInterface $closesAt = null, string $status = 'ditutup', ?array $units = null): Exam
    {
        $exam = Exam::query()->create([
            'exam_blueprint_id' => $blueprint->id,
            'batch_id' => $batch->id,
            'classroom_id' => $classroom?->id,
            'title' => $title,
            'mode' => $mode,
            'opens_at' => $opensAt,
            'closes_at' => $closesAt ?? $opensAt->addMinutes($blueprint->duration_minutes + 30),
            'max_attempts' => ExamScorer::defaultAttempts($blueprint->kind->value),
            'status' => $status,
            'created_by' => ($classroom?->homeroom_teacher_id) ?? $this->staff['guru1']->id,
        ]);

        (new ExamBuilder)->build($exam, $units[0] ?? null, $units[1] ?? null);

        return $exam->load(['blueprint', 'examQuestions.question']);
    }

    /**
     * Chance that a student of this ability answers this question right:
     * each question gets its own fixed difficulty, so the item analysis
     * shows easy and hard questions.
     */
    private function answersRight(int $questionId, float $ability): bool
    {
        $difficulty = (crc32('q'.$questionId) % 31 - 15) / 100;

        return mt_rand(0, 999) / 1000 < max(0.05, min(0.98, $ability - $difficulty));
    }

    private function paperAttempt(Exam $exam, int $studentId, float $ability, CarbonInterface $at, ?User $enteredBy = null): void
    {
        $earned = [];

        foreach ($exam->examQuestions as $examQuestion) {
            if ($this->answersRight($examQuestion->question_id, $ability)) {
                $earned[$examQuestion->section_index] = ($earned[$examQuestion->section_index] ?? 0) + (float) $examQuestion->points;
            }
        }

        $exam->attempts()->create(ExamScorer::result($exam, $earned) + [
            'student_id' => $studentId,
            'attempt_no' => (int) $exam->attempts()->where('student_id', $studentId)->max('attempt_no') + 1,
            'mode' => 'kertas',
            'started_at' => $exam->opens_at,
            'submitted_at' => $at,
            'status' => 'selesai',
            'entered_by' => ($enteredBy ?? $this->staff['guru3'])->id,
        ]);
    }

    private function cbtAttempt(Exam $exam, int $studentId, float $ability, CarbonInterface $startedAt, int $attemptNo = 1, int $tabSwitches = 0): void
    {
        $duration = $exam->blueprint->duration_minutes;
        $attempt = $exam->attempts()->create([
            'student_id' => $studentId,
            'attempt_no' => $attemptNo,
            'mode' => 'cbt',
            'started_at' => $startedAt,
            'deadline_at' => $startedAt->addMinutes($duration),
            'status' => 'berlangsung',
            'current_section' => 0,
            'section_started_at' => $startedAt,
            'tab_switch_count' => $tabSwitches,
        ]);

        $rows = [];

        foreach ($exam->examQuestions as $examQuestion) {
            $question = $examQuestion->question;

            if (mt_rand(1, 100) <= 4) {
                continue; // left blank
            }

            $right = $this->answersRight($question->id, $ability);
            $wrong = collect($question->options ?? [])->pluck('key')->reject(fn (string $key) => $key === $question->answer_key)->values();

            $rows[] = [
                'exam_attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'answer' => $right ? $question->answer_key : ($wrong->isNotEmpty() ? $wrong[mt_rand(0, $wrong->count() - 1)] : '0'),
                'is_correct' => $right,
                'audio_plays' => $question->audio_source ? 1 : 0,
                'answered_at' => $startedAt->addMinutes(mt_rand(1, $duration - 1)),
                'created_at' => $startedAt,
                'updated_at' => $startedAt,
            ];
        }

        ExamAnswer::query()->insert($rows);
        $attempt->setRelation('exam', $exam);
        ExamScorer::finish($attempt, 'selesai', $startedAt->addMinutes(mt_rand(max(5, intdiv($duration, 2)), $duration - 1)));
    }

    /**
     * @param  array<int, list<Student>>  $students
     */
    private function interviews(array $students): void
    {
        $sessions = [137 => [5, 3, 1], 138 => [3, 1], 139 => [2], 140 => [1]];

        foreach ($sessions as $number => $weeksAgo) {
            foreach ($students[$number] as $student) {
                $base = $student->lifecycle_status === LifecycleStatus::Aktif ? 2 : 3;
                $isProblem = in_array($student->id, $this->problemStudents, true);

                foreach ($weeksAgo as $i => $weeks) {
                    $scores = collect(InterviewRubric::keys())
                        ->mapWithKeys(fn (string $key) => [$key => max(1, min(5, $base + mt_rand(0, 2) + $i - ($isProblem ? 1 : 0)))])
                        ->all();
                    $result = InterviewRubric::result($scores);

                    $student->interviewSessions()->create([
                        'interviewer_id' => $this->staff[$number <= 138 ? 'guru3' : 'guru1']->id,
                        'conducted_on' => $this->today->subWeeks($weeks)->previous(CarbonInterface::FRIDAY),
                        'scores' => $scores,
                        'total_score' => InterviewRubric::average($scores),
                        'result' => $result,
                        'feedback' => $result === 'siap'
                            ? 'Jawaban motivasi sudah jelas dan runtut. Pertahankan postur dan suara yang tegas.'
                            : 'Latih perkenalan diri dan jawaban rencana usaha sepulang dari Jepang; jawab lebih singkat dan yakin.',
                    ]);
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // Discipline
    // ------------------------------------------------------------------

    /**
     * @param  array<int, Batch>  $batches
     */
    private function discipline(array $batches): void
    {
        $minor = ['TERLAMBAT', 'HP_KELAS', 'TIDAK_PR', 'KAMAR_KOTOR'];
        $merit = ['NILAI_SEMPURNA', 'BANTU_TEMAN', 'KAMAR_TERBAIK'];

        $active = Student::query()->whereIn('lifecycle_status', ['aktif', 'direkomendasikan', 'seleksi'])->get();

        foreach ($active as $student) {
            $count = in_array($student->id, [...$this->problemStudents, $this->nearThreshold], true) ? 0 : mt_rand(0, 3);

            for ($i = 0; $i < $count; $i++) {
                $this->record($student, mt_rand(1, 4) === 1 ? $merit[mt_rand(0, 2)] : $minor[mt_rand(0, 3)], mt_rand(2, 40));
            }
        }

        // Problem students reach the SP1 threshold; the ledger proposes the
        // letter exactly as it does in the app. One is approved, one rejected,
        // one waits for the head of the LPK.
        foreach ($this->problemStudents as $index => $studentId) {
            $student = $active->firstWhere('id', $studentId);

            foreach (['ALPA', 'TERLAMBAT', 'JAM_MALAM', 'TIDAK_SOPAN'] as $i => $code) {
                $this->record($student, $code, 30 - $i * 6);
            }

            $proposer = $index === 0 ? $this->staff['guru1'] : $this->staff['asrama'];
            $letter = DisciplineLedger::propose($student, $proposer);
            $letter?->update(['created_at' => $this->today->subDays(10 - $index * 2)->setTime(15, 0)]);

            if ($index === 1) {
                $letter?->update([
                    'status' => 'ditolak',
                    'approved_by' => $this->staff['pimpinan']->id,
                    'decided_at' => $this->today->subDays(7)->setTime(9, 0),
                    'decision_note' => 'Siswa dan wali sudah dipanggil dan membuat surat pernyataan. Beri kesempatan dua minggu.',
                ]);
            } elseif ($index === 2) {
                $letter?->update([
                    'status' => 'disetujui',
                    'approved_by' => $this->staff['pimpinan']->id,
                    'decided_at' => $this->today->subDays(3)->setTime(9, 0),
                    'issued_on' => $this->today->subDays(3),
                ]);
            }
        }

        $student = $active->firstWhere('id', $this->nearThreshold);

        foreach (['ALPA' => 20, 'HP_KELAS' => 12, 'TIDAK_PR' => 5] as $code => $daysAgo) {
            $this->record($student, $code, $daysAgo);
        }
    }

    private function record(Student $student, string $code, int $daysAgo): void
    {
        $rule = $this->disciplineRules[$code];

        $student->disciplineRecords()->create([
            'discipline_rule_id' => $rule->id,
            'occurred_on' => $this->today->copy()->subDays($daysAgo),
            'points' => $rule->points,
            'recorded_by' => $rule->applies_to === 'asrama' ? $this->staff['asrama']->id : $this->staff['guru1']->id,
        ]);
    }

    // ------------------------------------------------------------------
    // Readiness, selection, journey
    // ------------------------------------------------------------------

    /**
     * @param  array<int, list<Student>>  $students
     */
    private function selection(array $students): void
    {
        $finished = RecruitmentRound::query()->create([
            'program_id' => $this->program->id,
            'name' => 'Seleksi IM Japan — Jawa Tengah (contoh)',
            'location' => 'Semarang',
            'organizer' => 'Disnaker Provinsi (contoh)',
            'registration_deadline' => $students[137][0]->enrollments()->first()->batch->starts_on->copy()->addWeeks(10),
            'test_starts_on' => $students[137][0]->enrollments()->first()->batch->starts_on->copy()->addWeeks(11),
            'rule_set_id' => $this->rules->id,
            'status' => 'selesai',
        ]);

        $current = RecruitmentRound::query()->create([
            'program_id' => $this->program->id,
            'name' => 'Seleksi IM Japan — Kab. Magelang (contoh)',
            'location' => 'Magelang',
            'organizer' => 'Disnaker Kabupaten (contoh)',
            'registration_deadline' => $this->today->copy()->subDays(5),
            'test_starts_on' => $this->today->copy()->subDays(2),
            'rule_set_id' => $this->rules->id,
            'status' => 'berjalan',
        ]);

        $failedStages = [SelectionStage::Matematika, SelectionStage::KetahananFisik, SelectionStage::Wawancara, SelectionStage::BahasaJepang];
        $failIndex = 0;

        foreach ($students[137] as $student) {
            $outcome = $student->getAttribute('demo_outcome');
            $batchStart = $student->enrollments()->where('is_repeat', false)->first()->batch->starts_on;

            if (in_array($outcome, ['lolos', 'gugur', 'seleksi', 'direkomendasikan'], true)) {
                $this->review($student, 'direkomendasikan', $batchStart->copy()->addWeeks(10), mt_rand(1, 5) === 1 ? 'kuning' : 'hijau');
            } elseif ($outcome === 'belum_siap') {
                $this->review($student, 'belum_siap', $batchStart->copy()->addWeeks(10), 'merah', 'Simulasi matematika dan lari belum memenuhi ambang.');
            }

            if ($outcome === 'lolos') {
                $this->participate($student, $finished, 'lolos', null, $finished->test_starts_on);
                $this->milestone($student, MilestoneType::PendalamanMateri, $batchStart->copy()->addWeeks(15));
                $this->milestone($student, MilestoneType::Tahap1, $batchStart->copy()->addWeeks(16)->addDays(2), ['lokasi' => 'BLK daerah']);
            } elseif ($outcome === 'gugur') {
                $stage = $failedStages[$failIndex++ % 4];
                $this->participate($student, $finished, 'gugur', $stage, $finished->test_starts_on);
                $this->logStatus($student, LifecycleStatus::Aktif, LifecycleStatus::Direkomendasikan, 'Memenuhi indikator kesiapan', $batchStart->copy()->addWeeks(10));
                $this->logStatus($student, LifecycleStatus::Direkomendasikan, LifecycleStatus::Seleksi, 'Terdaftar seleksi resmi', $batchStart->copy()->addWeeks(11));
                $this->logStatus($student, LifecycleStatus::Seleksi, LifecycleStatus::Aktif, 'Gugur di tahap '.$stage->label().'; mengulang', $batchStart->copy()->addWeeks(13));
            } elseif ($outcome === 'seleksi') {
                $this->participate($student, $current, 'berjalan', null, $current->test_starts_on);
            }
        }

        foreach (array_slice($students[138], 0, 6) as $i => $student) {
            $this->review($student, 'direkomendasikan', $this->today->copy()->subDays(12), 'hijau');

            if ($i < 4) {
                $this->participate($student, $current, 'berjalan', null, $current->test_starts_on);
            }
        }
    }

    private function review(Student $student, string $decision, CarbonInterface $at, string $indicator, ?string $reason = null): void
    {
        $student->readinessReviews()->create([
            'enrollment_id' => $student->enrollments()->where('is_repeat', false)->value('id'),
            'indicator' => $indicator,
            'indicator_snapshot' => [
                'simulasi_matematika' => ['status' => $indicator === 'merah' ? 'bad' : 'good', 'value' => $indicator === 'merah' ? '31, 33, 36 (1 dari 3 lulus)' : '38, 41, 40 (3 dari 3 lulus)'],
                'kebugaran' => ['status' => ['hijau' => 'good', 'kuning' => 'warning', 'merah' => 'bad'][$indicator], 'value' => $indicator === 'hijau' ? 'Semua memenuhi' : '1 belum memenuhi'],
                'tryout_bahasa' => ['status' => $indicator === 'merah' ? 'warning' : 'good', 'value' => $indicator === 'merah' ? '66%' : '82%'],
                'wawancara' => ['status' => 'good', 'value' => 'Siap'],
                'kehadiran' => ['status' => 'good', 'value' => '96%'],
                'poin_disiplin' => ['status' => 'good', 'value' => '28 poin'],
                'dokumen' => ['status' => 'good', 'value' => '9 dari 9 terverifikasi'],
                'pra_mcu' => ['status' => 'good', 'value' => 'Lolos'],
            ],
            'decision' => $decision,
            'reason' => $reason ?? ($indicator === 'kuning' ? 'Lari masih tipis di atas target, tetap direkomendasikan dengan latihan tambahan.' : 'Semua indikator terpenuhi.'),
            'reviewed_by' => mt_rand(0, 1) ? $this->staff['pimpinan']->id : $this->staff['guru1']->id,
            'reviewed_at' => $at,
        ]);
    }

    private function participate(Student $student, RecruitmentRound $round, string $status, ?SelectionStage $failedAt, CarbonInterface $testDate): SelectionParticipation
    {
        $participation = $student->selectionParticipations()->create([
            'recruitment_round_id' => $round->id,
            'status' => $status,
            'failed_stage' => $failedAt,
            'registered_on' => ($round->registration_deadline ?? $testDate)->copy()->subDays(7),
            'finished_on' => in_array($status, ['lolos', 'gugur'], true) ? $testDate->copy()->addWeeks(2) : null,
        ]);

        $stopped = false;

        foreach (SelectionStage::cases() as $i => $stage) {
            if ($stopped) {
                break;
            }

            $result = match (true) {
                $status === 'berjalan' => $i < 2 ? 'lolos' : ($i === 2 ? 'menunggu' : null),
                $failedAt === $stage => 'gugur',
                default => 'lolos',
            };

            if ($result === null) {
                break;
            }

            $participation->stageResults()->create([
                'stage' => $stage,
                'held_on' => $testDate->copy()->addDays($i),
                'result' => $result,
                'score' => $stage === SelectionStage::Matematika ? ($result === 'lolos' ? mt_rand(36, 46) : mt_rand(28, 34)) : null,
                'recorded_by' => $this->staff['admin']->id,
            ]);

            $stopped = $result !== 'lolos';
        }

        return $participation;
    }

    /**
     * @param  array<string, mixed>|null  $details
     */
    private function milestone(Student $student, MilestoneType $type, CarbonInterface $date, ?array $details = null): void
    {
        $student->milestones()->create([
            'type' => $type,
            'occurred_on' => $date,
            'details' => $details,
            'recorded_by' => $this->staff['admin']->id,
        ]);
    }

    /**
     * Batches close to selection (138, 139) have most documents verified and
     * a pre-MCU done, with a few gaps left on purpose (deterministic, so the
     * random sequence of the rest of the demo data stays the same).
     *
     * @param  array<int, Batch>  $batches
     */
    private function prepareForSelection(array $batches): void
    {
        $required = (array) $this->rules->rule('readiness.required_documents', []);
        $students = Student::query()
            ->whereIn('lifecycle_status', [LifecycleStatus::Aktif->value, LifecycleStatus::Direkomendasikan->value])
            ->whereHas('enrollments', fn ($query) => $query->whereIn('batch_id', [$batches[138]->id, $batches[139]->id])->where('status', 'aktif'))
            ->orderBy('id')
            ->get();

        foreach ($students as $i => $student) {
            foreach ($required as $type) {
                $status = match (true) {
                    $i % 7 === 3 && $type === 'ak1' => 'ada',
                    $i % 11 === 5 && $type === 'izin_orang_tua' => 'belum',
                    default => 'terverifikasi',
                };

                $student->documents()->where('document_type', $type)->update([
                    'status' => $status,
                    'verified_by' => $status === 'terverifikasi' ? $this->staff['admin']->id : null,
                    'verified_at' => $status === 'terverifikasi' ? $student->joined_on->addWeeks(3) : null,
                ]);
            }

            if ($i % 6 !== 0 && ! $student->medicalChecks()->where('type', 'pra_mcu')->exists()) {
                $student->medicalChecks()->create([
                    'type' => 'pra_mcu',
                    'checked_on' => $student->joined_on->addWeeks(6),
                    'result' => $i % 9 === 4 ? 'tindak_lanjut' : 'lolos',
                    'summary' => $i % 9 === 4 ? 'Perlu pemeriksaan ulang gigi' : null,
                    'recorded_by' => $this->staff['admin']->id,
                ]);
            }
        }
    }

    /**
     * Batch 139 is at the readiness review point (week ~10): two decisions
     * made with the live indicator, the rest still open (K-090).
     *
     * @param  array<int, list<Student>>  $students
     */
    private function freshReviews(array $students): void
    {
        $decisions = [
            [$students[139][3], 'direkomendasikan', 'Simulasi dan tryout stabil; lari tinggal sedikit lagi, lanjut latihan pagi.'],
            [$students[139][8], 'belum_siap', 'Matematika belum konsisten di atas ambang. Tinjau ulang dua minggu lagi.'],
        ];

        foreach ($decisions as [$seeded, $decision, $reason]) {
            // A fresh model: the seeded one carries a non-column demo attribute.
            $student = $seeded->fresh();
            $readiness = ReadinessIndicator::forStudent($student);
            $at = $this->today->subDays(2)->setTime(14, 30);

            $student->readinessReviews()->create([
                'enrollment_id' => $student->enrollments()->value('id'),
                'indicator' => $readiness['overall'],
                'indicator_snapshot' => ReadinessIndicator::snapshot($readiness),
                'decision' => $decision,
                'reason' => $reason,
                'reviewed_by' => $this->staff['guru1']->id,
                'reviewed_at' => $at,
            ]);

            if ($decision === 'direkomendasikan') {
                Lifecycle::forward($student, LifecycleStatus::Direkomendasikan, 'Direkomendasikan ikut seleksi: '.$reason, $at, $this->staff['guru1']);
            }
        }
    }

    /**
     * Last month's report cards (K-025): 139-A finalized and mostly sent to
     * guardians, 138-A still drafts with half the notes written.
     *
     * @param  array<string, Classroom>  $classrooms
     */
    private function reportCards(array $classrooms): void
    {
        $period = $this->today->subMonthNoOverflow()->startOfMonth();
        $monthEnd = $period->endOfMonth();
        $latest = $this->today->subDay();
        $finalizedAt = ($monthEnd->addDays(3)->lessThan($latest) ? $monthEnd->addDays(3) : $latest)->setTime(10, 0);

        foreach (['139-A' => true, '138-A' => false] as $name => $finalize) {
            $classroom = $classrooms[$name];
            $enrollments = $classroom->enrollments()->with('student')->where('status', 'aktif')->get()->sortBy('student.full_name')->values();

            foreach ($enrollments as $i => $enrollment) {
                $student = $enrollment->student;
                $data = MonthlyReport::build($student, $period, $classroom);
                [$note, $target] = $this->teacherNote($student, $data);
                $written = $finalize || $i % 2 === 0;
                $sent = $finalize && $i % 5 !== 4;

                ReportCard::query()->create([
                    'student_id' => $student->id,
                    'enrollment_id' => $enrollment->id,
                    'classroom_id' => $classroom->id,
                    'period' => $period->toDateString(),
                    'status' => $finalize ? ($sent ? 'terkirim' : 'final') : 'draf',
                    'data' => $finalize ? $data : null,
                    'teacher_note' => $written ? $note : null,
                    'next_target' => $written ? $target : null,
                    'finalized_by' => $finalize ? $this->staff['pimpinan']->id : null,
                    'finalized_at' => $finalize ? $finalizedAt : null,
                    'sent_at' => $sent ? $finalizedAt->addHours(2) : null,
                    'viewed_at' => $sent && $i % 3 === 0 ? $finalizedAt->addHours(5 + $i) : null,
                ]);
            }
        }
    }

    /**
     * An original, data-based homeroom note and next-month target.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string}
     */
    private function teacherNote(Student $student, array $data): array
    {
        $name = $student->nickname ?: strtok($student->full_name, ' ');
        $comma = fn (float|int|null $value) => str_replace('.', ',', (string) $value);
        $rate = $data['attendance']['rate'];
        $best = $data['math']['best'];
        $min = $data['math']['target'];
        $language = $data['language']['average'];
        $runMissed = collect($data['fitness'])->first()['met'] === false;

        $sentences = [
            match (true) {
                $rate === null => "{$name} mulai mengikuti kelas bulan ini.",
                $rate >= 95 => "{$name} sangat rajin hadir ({$comma($rate)}%) dan aktif bertanya di kelas.",
                $rate >= 85 => "Kehadiran {$name} baik ({$comma($rate)}%).",
                default => "Kehadiran {$name} perlu ditingkatkan ({$comma($rate)}%); mohon dukungan keluarga agar tidak absen tanpa keterangan.",
            },
            match (true) {
                $best === null => 'Simulasi matematika belum diikuti.',
                $min !== null && $best >= $min => "Simulasi matematika sudah mencapai ambang seleksi (terbaik {$comma($best)} benar).",
                default => "Matematika masih di bawah ambang: terbaik {$comma($best)} benar dari {$comma($min)} yang dibutuhkan.",
            },
            match (true) {
                $language === null => 'Belum ada tryout bahasa bulan ini.',
                $language >= 80 => 'Nilai bahasa Jepang stabil dan sudah baik.',
                default => 'Kosakata dan tata bahasa perlu diulang setiap hari.',
            },
        ];

        $target = match (true) {
            $min !== null && $best !== null && $best < $min => "Latihan soal matematika 15 menit setiap malam sampai konsisten minimal {$comma($min)} benar.",
            $runMissed => 'Lari pagi tiga kali seminggu untuk mengejar target lari 2,4 km.',
            $language !== null && $language < 80 => 'Menghafal 10 kosakata baru per hari dan mengulang pola kalimat bab terakhir.',
            default => 'Mempertahankan nilai dan mulai berlatih menjawab pertanyaan wawancara dengan suara tegas.',
        };

        return [implode(' ', $sentences), $target];
    }

    /**
     * Older batches: students now in Japan (124, 118) and alumni who returned (96).
     *
     * @param  array<int, Batch>  $batches
     */
    private function olderCohorts(array $batches): void
    {
        $classroom = fn (int $number) => Classroom::query()->create([
            'batch_id' => $batches[$number]->id,
            'name' => "{$number}-A",
            'shift' => 'penuh',
            'homeroom_teacher_id' => $this->staff['guru1']->id,
            'is_active' => false,
        ]);

        $placements = [
            ['Aichi', 'Manufaktur — pengecoran logam'],
            ['Gifu', 'Manufaktur — permesinan'],
            ['Shizuoka', 'Konstruksi — perancah'],
            ['Saitama', 'Manufaktur — pengelasan'],
            ['Ibaraki', 'Pertanian — tanaman'],
            ['Hiroshima', 'Manufaktur — pengecatan'],
        ];

        foreach ([124 => [6, LifecycleStatus::DiJepang], 118 => [5, LifecycleStatus::DiJepang], 96 => [5, LifecycleStatus::Alumni]] as $number => [$count, $status]) {
            $batch = $batches[$number];
            $room = $classroom($number);
            $round = RecruitmentRound::query()->create([
                'program_id' => $this->program->id,
                'name' => "Seleksi IM Japan — {$batch->starts_on->copy()->addWeeks(11)->translatedFormat('F Y')} (contoh)",
                'location' => 'Semarang',
                'registration_deadline' => $batch->starts_on->copy()->addWeeks(10),
                'test_starts_on' => $batch->starts_on->copy()->addWeeks(11),
                'status' => 'selesai',
            ]);

            foreach (range(1, $count) as $n) {
                $student = $this->makeStudent($batch, $n, $status);
                $this->enroll($student, $batch, $room, status: 'selesai');
                $this->review($student, 'direkomendasikan', $batch->starts_on->copy()->addWeeks(10), 'hijau');
                $this->participate($student, $round, 'lolos', null, $round->test_starts_on);

                $passed = $batch->starts_on->copy()->addWeeks(13);
                [$prefecture, $sector] = $placements[($n + $number) % count($placements)];
                $departed = $passed->copy()->addMonths(6);

                $this->milestone($student, MilestoneType::PendalamanMateri, $passed->copy()->addWeeks(2));
                $this->milestone($student, MilestoneType::Tahap1, $passed->copy()->addWeeks(4));
                $this->milestone($student, MilestoneType::Tahap2, $passed->copy()->addWeeks(14));
                $this->milestone($student, MilestoneType::CoeTerbit, $passed->copy()->addWeeks(22));
                $this->milestone($student, MilestoneType::Berangkat, $departed);
                $this->milestone($student, MilestoneType::TibaDiJepang, $departed->copy()->addDay(), ['prefektur' => $prefecture, 'sektor' => $sector, 'perusahaan' => 'Perusahaan contoh']);

                $this->logStatus($student, LifecycleStatus::Aktif, LifecycleStatus::LolosSeleksi, 'Lolos 8 tahap seleksi', $passed);
                $this->logStatus($student, LifecycleStatus::LolosSeleksi, LifecycleStatus::PelatihanPemerintah, 'Mulai pendalaman materi', $passed->copy()->addWeeks(2));
                $this->logStatus($student, LifecycleStatus::PelatihanPemerintah, LifecycleStatus::Berangkat, 'Berangkat ke Jepang', $departed);
                $this->logStatus($student, LifecycleStatus::Berangkat, LifecycleStatus::DiJepang, 'Tiba di '.$prefecture, $departed->copy()->addDay());

                if ($n <= 3) {
                    $student->languageCertificates()->create([
                        'test' => $n === 1 ? 'jft_basic' : 'jlpt',
                        'level' => $n === 1 ? 'A2.1' : ($n === 2 ? 'N4' : 'N5'),
                        'score' => $n === 1 ? 182 : null,
                        // Taken during Tahap II, before departure: always in the past for these batches.
                        'test_date' => $passed->copy()->addWeeks(18),
                        'verified_by' => $this->staff['admin']->id,
                    ]);
                }

                if ($status === LifecycleStatus::Alumni) {
                    $returned = $departed->copy()->addYears(3);
                    $this->milestone($student, MilestoneType::SelesaiKontrak, $returned->copy()->subDays(5));
                    $this->milestone($student, MilestoneType::Pulang, $returned);
                    $this->logStatus($student, LifecycleStatus::DiJepang, LifecycleStatus::Alumni, 'Selesai kontrak 3 tahun', $returned);

                    if ($n <= 2) {
                        // Never after today: these dates are relative to the demo day.
                        $this->milestone($student, MilestoneType::Wirausaha, $returned->copy()->addMonths(2)->min(today()), ['usaha' => $n === 1 ? 'Bengkel las' : 'Warung makan']);
                    }
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function firstTuesday(CarbonInterface $month): CarbonInterface
    {
        $day = $month->copy()->startOfMonth();

        while ($day->dayOfWeekIso !== 2) {
            $day = $day->addDay();
        }

        return $day;
    }

    /**
     * @return list<CarbonInterface>
     */
    private function fridaysBetween(CarbonInterface $from, CarbonInterface $until): array
    {
        $fridays = [];

        for ($day = $from->copy(); $day->lte($until); $day = $day->addDay()) {
            if ($day->dayOfWeekIso === 5 && $day->lt($this->today)) {
                $fridays[] = $day->copy();
            }
        }

        return $fridays;
    }

    private function regency(): string
    {
        return ['Kab. Magelang', 'Kota Magelang', 'Temanggung', 'Wonosobo', 'Purworejo', 'Kebumen', 'Boyolali', 'Klaten', 'Sleman', 'Kulon Progo', 'Kab. Semarang'][mt_rand(0, 10)];
    }
}
