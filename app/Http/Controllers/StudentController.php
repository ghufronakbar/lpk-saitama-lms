<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\FitnessTestType;
use App\Enums\LifecycleStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\FitnessTest;
use App\Models\Setting;
use App\Models\Student;
use App\Support\Attendance\Roster;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use App\Support\Students\StudentRegistrar;
use App\Support\Students\StudentRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'batch' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ]);

        $students = $this->visibleStudents($request)
            ->with(['currentEnrollment.batch', 'currentEnrollment.classroom'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $q) => $q->where('full_name', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%"),
            ))
            ->when($filters['batch'] ?? null, fn (Builder $query, int $batchId) => $query->whereHas(
                'enrollments',
                fn (Builder $q) => $q->where('batch_id', $batchId),
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('lifecycle_status', $status))
            ->orderBy('nis', 'desc')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Student $student) => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'gender' => $student->gender,
                'age' => $student->age(),
                'education' => $student->educationLabel(),
                'batch' => $student->currentEnrollment?->batch->displayName(),
                'classroom' => $student->currentEnrollment?->classroom?->name,
                'isRepeat' => (bool) $student->currentEnrollment?->is_repeat,
                'livesInDorm' => $student->lives_in_dorm,
                'status' => $student->lifecycle_status->value,
                'statusLabel' => $student->lifecycle_status->label(),
            ]);

        return Inertia::render('students/index', [
            'students' => $students,
            'filters' => $filters,
            'batches' => Batch::query()->orderByDesc('number')->get(['id', 'number', 'name'])
                ->map(fn (Batch $batch) => ['value' => $batch->id, 'label' => $batch->displayName()]),
            'statuses' => LifecycleStatus::options(),
            'canManage' => $request->user()->isManagement(),
        ]);
    }

    public function create(Request $request): Response
    {
        $batchId = $request->integer('angkatan') ?: null;

        return Inertia::render('students/form', [
            'student' => null,
            'defaults' => [
                'batch_id' => $batchId ? (string) $batchId : '',
                'joined_on' => now()->toDateString(),
                'education_level' => 'SMA',
                'target_level' => 'JFT_A1',
                'gender' => 'L',
                'guardian_relationship' => 'ayah',
            ],
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request, StudentRegistrar $registrar): RedirectResponse
    {
        $data = $request->validate([
            ...StudentRules::profile(),
            'batch_id' => ['required', 'exists:batches,id'],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'guardian_relationship' => ['required', Rule::in(array_keys(FormOptions::RELATIONSHIPS))],
            'guardian_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
        ], [], StudentRules::attributes());

        $batch = Batch::query()->findOrFail($data['batch_id']);
        $classroom = isset($data['classroom_id']) ? Classroom::query()->find($data['classroom_id']) : null;

        if ($classroom && $classroom->batch_id !== $batch->id) {
            throw ValidationException::withMessages(['classroom_id' => 'Kelas tidak termasuk angkatan yang dipilih.']);
        }

        $profile = collect($data)->only(array_keys(StudentRules::profile()))->all();
        $profile['lives_in_dorm'] = $request->boolean('lives_in_dorm');

        ['student' => $student, 'password' => $password] = $registrar->register(
            $profile,
            $batch,
            $classroom,
            ['name' => $data['guardian_name'], 'relationship' => $data['guardian_relationship'], 'phone' => $data['guardian_phone'] ?? null],
            $request->user(),
        );

        AuditLog::record('student.created', $student, ['nis' => $student->nis]);

        Inertia::flash('credentials', [
            'name' => $student->full_name,
            'username' => $student->nis,
            'password' => $password,
            'inactive' => $student->isMinor(),
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => $student->full_name.' terdaftar dengan NIS '.$student->nis.'.']);

        return to_route('students.show', $student);
    }

    public function edit(Student $student): Response
    {
        return Inertia::render('students/form', [
            'student' => ['id' => $student->id, 'nis' => $student->nis, 'name' => $student->full_name],
            'defaults' => [
                ...collect($student->only(array_keys(StudentRules::profile())))->map(fn ($value) => $value ?? '')->all(),
                'birth_date' => $student->birth_date?->toDateString() ?? '',
                'joined_on' => $student->joined_on?->toDateString() ?? '',
                'initial_height_cm' => $student->initial_height_cm !== null ? (float) $student->initial_height_cm : '',
                'initial_weight_kg' => $student->initial_weight_kg !== null ? (float) $student->initial_weight_kg : '',
                'lives_in_dorm' => $student->lives_in_dorm,
            ],
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate(StudentRules::profile(), [], StudentRules::attributes());
        $data['lives_in_dorm'] = $request->boolean('lives_in_dorm');

        $student->fill($data);
        $changed = array_keys($student->getDirty());
        $student->save();

        if ($student->user && $student->user->name !== $student->full_name) {
            $student->user->update(['name' => $student->full_name]);
        }

        StudentRegistrar::syncAccountActivation($student);
        AuditLog::record('student.updated', $student, ['fields' => $changed]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data siswa disimpan.']);

        return to_route('students.show', $student);
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        abort_if($student->user === null, 404);

        $password = StudentRegistrar::generatePassword();
        $student->user->update(['password' => $password]);

        AuditLog::record('student.password_reset', $student);

        Inertia::flash('credentials', [
            'name' => $student->full_name,
            'username' => $student->nis,
            'password' => $password,
            'inactive' => ! $student->user->is_active,
        ]);

        return back();
    }

    public function show(Request $request, Student $student): Response
    {
        abort_unless($this->visibleStudents($request)->whereKey($student->id)->exists(), 403);

        $student->load([
            'user:id,is_active,last_login_at',
            'consents.recorder:id,name',
            'documents.verifier:id,name',
            'guardians',
            'enrollments.batch',
            'enrollments.classroom',
            'statusLogs.changer',
            'medicalChecks.recorder:id,name',
            'disciplineRecords.rule',
            'selectionParticipations.round',
            'selectionParticipations.stageResults',
            'milestones',
            'languageCertificates',
            'examAttempts.exam',
            'interviewSessions',
        ]);

        AuditLog::record('student.viewed', $student);

        $rules = ProgramContext::ruleSet();
        $start = (int) ($rules?->rule('discipline.start_points') ?? 30);

        return Inertia::render('students/show', [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'nickname' => $student->nickname,
                'gender' => $student->gender === 'L' ? 'Laki-laki' : 'Perempuan',
                'birth' => trim(($student->birth_place ? $student->birth_place.', ' : '').($student->birth_date?->translatedFormat('j F Y') ?? '')),
                'age' => $student->age(),
                'isMinor' => $student->isMinor(),
                'phone' => $student->phone,
                'address' => collect([$student->regency, $student->province])->filter()->implode(', '),
                'education' => trim($student->educationLabel().($student->education_major ? ' — '.$student->education_major : '')),
                'livesInDorm' => $student->lives_in_dorm,
                'status' => $student->lifecycle_status->value,
                'statusLabel' => $student->lifecycle_status->label(),
                'targetLevel' => $student->target_level,
                'joinedOn' => $student->joined_on?->translatedFormat('j F Y'),
                'height' => $student->initial_height_cm,
                'weight' => $student->initial_weight_kg,
                'points' => $student->disciplinePoints($start),
                'account' => $student->user ? [
                    'isActive' => $student->user->is_active,
                    'lastLogin' => $student->user->last_login_at?->translatedFormat('j M Y H:i'),
                ] : null,
                'needsGuardianConsent' => $student->isMinor() && ! $student->consents
                    ->where('type', 'persetujuan_wali_minor')
                    ->where('granted', true)
                    ->whereNull('revoked_at')
                    ->isNotEmpty(),
            ],
            'attendance' => $this->attendanceSummary($student),
            'consents' => $student->consents->sortByDesc('granted_at')->values()->map(fn ($consent) => [
                'id' => $consent->id,
                'type' => $consent->type,
                'typeLabel' => FormOptions::CONSENT_TYPES[$consent->type] ?? $consent->type,
                'version' => $consent->version,
                'granted' => $consent->granted,
                'by' => $consent->granted_by_name,
                'relationship' => FormOptions::RELATIONSHIPS[$consent->granted_by_relationship] ?? ($consent->granted_by_relationship === 'diri_sendiri' ? 'Diri sendiri' : $consent->granted_by_relationship),
                'at' => $consent->granted_at?->translatedFormat('j M Y'),
                'revokedAt' => $consent->revoked_at?->translatedFormat('j M Y'),
                'recordedBy' => $consent->recorder?->name,
            ]),
            'guardians' => $student->guardians->map(fn ($guardian) => [
                'id' => $guardian->id,
                'name' => $guardian->name,
                'relationship' => $guardian->relationship,
                'relationshipLabel' => FormOptions::RELATIONSHIPS[$guardian->relationship] ?? $guardian->relationship,
                'phone' => $guardian->phone,
                'address' => $guardian->address,
                'is_primary' => $guardian->is_primary,
            ]),
            'enrollments' => $student->enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'batch' => $enrollment->batch->displayName(),
                'classroom' => $enrollment->classroom?->name,
                'status' => $enrollment->status,
                'isRepeat' => $enrollment->is_repeat,
                'enrolledOn' => $enrollment->enrolled_on->translatedFormat('j M Y'),
                'endReason' => $enrollment->end_reason,
            ]),
            'statusLogs' => $student->statusLogs->map(fn ($log) => [
                'id' => $log->id,
                'from' => $log->from_status?->label(),
                'to' => $log->to_status->label(),
                'reason' => $log->reason,
                'by' => $log->changer?->name,
                'at' => $log->changed_at->translatedFormat('j M Y'),
            ]),
            'documents' => $student->documents->sortBy(fn ($document) => array_search($document->document_type, DocumentType::cases(), true))->values()->map(fn ($document) => [
                'type' => $document->document_type->value,
                'typeLabel' => $document->document_type->label(),
                'status' => $document->status,
                'notes' => $document->notes,
                'hasFile' => $document->file_path !== null,
                'verifiedBy' => $document->verifier?->name,
                'verifiedAt' => $document->verified_at?->translatedFormat('j M Y'),
            ]),
            'medical' => $student->medicalChecks->sortByDesc('checked_on')->values()->map(fn ($check) => [
                'id' => $check->id,
                'type' => $check->type,
                'typeLabel' => FormOptions::MEDICAL_TYPES[$check->type] ?? $check->type,
                'result' => $check->result,
                'resultLabel' => FormOptions::MEDICAL_RESULTS[$check->result] ?? $check->result,
                'summary' => $check->summary,
                'date' => $check->checked_on->translatedFormat('j M Y'),
                'recordedBy' => $check->recorder?->name,
            ]),
            'fitness' => $this->fitnessSeries($student),
            'targets' => [
                'run' => $rules?->rule('fitness.run_max_seconds'),
                'pushUp' => $rules?->rule('fitness.push_up_min'),
                'sitUp' => $rules?->rule('fitness.sit_up_min'),
                'sp1' => $rules?->rule('discipline.sp1_at'),
                'start' => $rules?->rule('discipline.start_points', 30),
            ],
            'discipline' => $student->disciplineRecords->take(10)->map(fn ($record) => [
                'id' => $record->id,
                'rule' => $record->rule->name,
                'points' => $record->points,
                'date' => $record->occurred_on->translatedFormat('j M Y'),
            ])->values(),
            'attempts' => $student->examAttempts->sortByDesc('submitted_at')->take(8)->map(fn ($attempt) => [
                'id' => $attempt->id,
                'title' => $attempt->exam->title,
                'score' => $attempt->score_percent,
                'passed' => $attempt->passed,
                'date' => $attempt->submitted_at?->translatedFormat('j M Y'),
            ])->values(),
            'selections' => $student->selectionParticipations->map(fn ($participation) => [
                'id' => $participation->id,
                'round' => $participation->round->name,
                'status' => $participation->status,
                'failedStage' => $participation->failed_stage?->label(),
                'stages' => $participation->stageResults->map(fn ($result) => [
                    'stage' => $result->stage->label(),
                    'result' => $result->result,
                    'date' => $result->held_on?->translatedFormat('j M'),
                ]),
            ]),
            'milestones' => $student->milestones->map(fn ($milestone) => [
                'id' => $milestone->id,
                'type' => $milestone->type->label(),
                'date' => $milestone->occurred_on?->translatedFormat('j M Y'),
                'details' => $milestone->details,
            ]),
            'certificates' => $student->languageCertificates->map->only(['id', 'test', 'level', 'score']),
            'canManage' => $request->user()->isManagement(),
            'auditHref' => $request->user()->can('view-audit-log') ? route('audit-logs.index', ['siswa' => $student->nis]) : null,
            'options' => $request->user()->isManagement() ? [
                'relationships' => FormOptions::fromMap(FormOptions::RELATIONSHIPS),
                'consentTypes' => FormOptions::fromMap(FormOptions::CONSENT_TYPES),
                'documentStatuses' => FormOptions::fromMap(FormOptions::DOCUMENT_STATUSES),
                'medicalTypes' => FormOptions::fromMap(FormOptions::MEDICAL_TYPES),
                'medicalResults' => FormOptions::fromMap(FormOptions::MEDICAL_RESULTS),
                'statuses' => LifecycleStatus::options(),
                'consentVersion' => (string) Setting::get('privacy.consent_version', '2026-12-v1'),
            ] : null,
        ]);
    }

    /**
     * @return array{rate30: float|null, rateAll: float|null, hours: float, counts: array<string, int>}
     */
    private function attendanceSummary(Student $student): array
    {
        $records = $student->attendances()->with('session:id,session_date,starts_at,ends_at')->get();
        $since = now()->subDays(30)->startOfDay();
        $all = Roster::summarize($records);

        return [
            'rate30' => Roster::summarize($records->filter(fn (Attendance $record) => $record->session->session_date->greaterThanOrEqualTo($since)))['rate'],
            'rateAll' => $all['rate'],
            'hours' => round($all['minutes'] / 60, 1),
            'counts' => $all['counts'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'batches' => Batch::query()->whereIn('status', ['berjalan', 'direncanakan'])->orderByDesc('number')->get()
                ->map(fn (Batch $batch) => ['value' => (string) $batch->id, 'label' => $batch->displayName()]),
            'classrooms' => FormOptions::openClassrooms(),
            'genders' => FormOptions::fromMap(FormOptions::GENDERS),
            'educationLevels' => FormOptions::fromMap(FormOptions::EDUCATION_LEVELS),
            'targetLevels' => FormOptions::fromMap(FormOptions::TARGET_LEVELS),
            'relationships' => FormOptions::fromMap(FormOptions::RELATIONSHIPS),
        ];
    }

    /**
     * Dorm supervisors only see dorm residents; other staff see everyone.
     *
     * @return Builder<Student>
     */
    private function visibleStudents(Request $request): Builder
    {
        return Student::query()->when(
            $request->user()->hasRole(UserRole::PembimbingAsrama),
            fn (Builder $query) => $query->where('lives_in_dorm', true),
        );
    }

    /**
     * @return array<string, list<array{date: string, value: float}>>
     */
    private function fitnessSeries(Student $student): array
    {
        return collect([FitnessTestType::Lari2400, FitnessTestType::PushUp, FitnessTestType::SitUp])
            ->mapWithKeys(fn (FitnessTestType $type) => [
                $type->value => $student->fitnessTests()
                    ->where('test_type', $type->value)
                    ->orderBy('tested_on')
                    ->get()
                    ->map(fn (FitnessTest $test) => [
                        'date' => $test->tested_on->translatedFormat('j M'),
                        'value' => (float) $test->value,
                    ])
                    ->all(),
            ])
            ->all();
    }
}
