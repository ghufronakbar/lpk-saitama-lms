<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Program;
use App\Support\FormOptions;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    public function index(Request $request): Response
    {
        $programs = Program::query()
            ->with('activeRuleSet')
            ->withCount('batches')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Program $program) => [
                'id' => $program->id,
                'code' => $program->code,
                'rawStatus' => $program->status,
                'name' => $program->name,
                'description' => $program->description,
                'status' => $program->status,
                'targetLevels' => $program->target_levels ?? [],
                'durationWeeks' => $program->duration_weeks,
                'batchesCount' => $program->batches_count,
                'ruleSet' => $program->activeRuleSet ? [
                    'name' => $program->activeRuleSet->name,
                    'source' => $program->activeRuleSet->source,
                    'rules' => $program->activeRuleSet->rules,
                ] : null,
            ]);

        $batches = Batch::query()
            ->with(['program:id,name,duration_weeks', 'classrooms.homeroomTeacher:id,name'])
            ->withCount([
                'enrollments',
                'enrollments as active_count' => fn ($query) => $query->where('status', 'aktif'),
                'enrollments as repeat_count' => fn ($query) => $query->where('is_repeat', true),
            ])
            ->orderByDesc('number')
            ->get()
            ->map(function (Batch $batch) {
                $weeks = $batch->program->duration_weeks ?? 17;

                return [
                    'id' => $batch->id,
                    'name' => $batch->displayName(),
                    'program' => $batch->program->name,
                    'form' => $this->batchForm($batch),
                    'status' => $batch->status,
                    'startsOn' => $batch->starts_on->translatedFormat('j M Y'),
                    'plannedEndOn' => $batch->planned_end_on?->translatedFormat('j M Y'),
                    'enrollmentsCount' => $batch->enrollments_count,
                    'activeCount' => $batch->active_count,
                    'repeatCount' => $batch->repeat_count,
                    'week' => $batch->starts_on->isFuture() ? 0 : min($weeks, (int) $batch->starts_on->diffInWeeks(now()) + 1),
                    'totalWeeks' => $weeks,
                    'classrooms' => $batch->classrooms->map(fn ($classroom) => [
                        'id' => $classroom->id,
                        'name' => $classroom->name,
                        'shift' => $classroom->shift,
                        'teacher' => $classroom->homeroomTeacher?->name,
                    ]),
                ];
            });

        return Inertia::render('batches/index', [
            'programs' => $programs,
            'batches' => $batches,
            'canManage' => $request->user()->isManagement(),
            'options' => [
                'programs' => FormOptions::programs(),
                'statuses' => FormOptions::fromMap(FormOptions::BATCH_STATUSES),
                'targetLevels' => FormOptions::fromMap(FormOptions::TARGET_LEVELS),
                'durations' => $programs->mapWithKeys(fn (array $program) => [$program['id'] => $program['durationWeeks']]),
                'nextNumber' => (int) Batch::query()->max('number') + 1,
            ],
        ]);
    }

    public function show(Request $request, Batch $batch): Response
    {
        $batch->load(['program', 'classrooms.homeroomTeacher:id,name', 'classrooms.scheduleTemplate:id,name']);
        $today = now()->toDateString();

        $sessionStats = ClassSession::query()
            ->whereIn('classroom_id', $batch->classrooms->pluck('id'))
            ->where('status', '!=', 'batal')
            ->selectRaw('classroom_id, count(*) as total, sum(case when session_date >= ? then 1 else 0 end) as upcoming, max(session_date) as last_date', [$today])
            ->groupBy('classroom_id')
            ->get()
            ->keyBy('classroom_id');

        $enrollments = $batch->enrollments()
            ->with(['student:id,nis,full_name,gender,lifecycle_status,lives_in_dorm,birth_date', 'classroom:id,name'])
            ->get()
            ->sortBy(fn (Enrollment $enrollment) => $enrollment->student->nis)
            ->values();

        return Inertia::render('batches/show', [
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->displayName(),
                'number' => $batch->number,
                'program' => $batch->program->name,
                'status' => $batch->status,
                'statusLabel' => FormOptions::BATCH_STATUSES[$batch->status] ?? $batch->status,
                'registrationOpensOn' => $batch->registration_opens_on?->translatedFormat('j M Y'),
                'startsOn' => $batch->starts_on->translatedFormat('j M Y'),
                'plannedEndOn' => $batch->planned_end_on?->translatedFormat('j M Y'),
                'notes' => $batch->notes,
                'form' => $this->batchForm($batch),
            ],
            'classrooms' => $batch->classrooms->sortBy('name')->values()->map(fn (Classroom $classroom) => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'shift' => FormOptions::SHIFTS[$classroom->shift] ?? $classroom->shift,
                'teacher' => $classroom->homeroomTeacher?->name,
                'template' => $classroom->scheduleTemplate?->name,
                'capacity' => $classroom->capacity,
                'isActive' => $classroom->is_active,
                'studentsCount' => $enrollments->where('classroom_id', $classroom->id)->where('status', 'aktif')->count(),
                'sessionsTotal' => (int) ($sessionStats[$classroom->id]->total ?? 0),
                'sessionsUpcoming' => (int) ($sessionStats[$classroom->id]->upcoming ?? 0),
                'lastSessionOn' => isset($sessionStats[$classroom->id]) ? CarbonImmutable::parse($sessionStats[$classroom->id]->last_date)->translatedFormat('j M Y') : null,
                'form' => [
                    'name' => $classroom->name,
                    'shift' => $classroom->shift,
                    'homeroom_teacher_id' => $classroom->homeroom_teacher_id ? (string) $classroom->homeroom_teacher_id : '',
                    'schedule_template_id' => $classroom->schedule_template_id ? (string) $classroom->schedule_template_id : '',
                    'capacity' => $classroom->capacity,
                    'is_active' => $classroom->is_active,
                ],
            ]),
            'students' => $enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->student->id,
                'nis' => $enrollment->student->nis,
                'name' => $enrollment->student->full_name,
                'gender' => $enrollment->student->gender,
                'isMinor' => $enrollment->student->isMinor(),
                'livesInDorm' => $enrollment->student->lives_in_dorm,
                'classroom' => $enrollment->classroom?->name,
                'enrollmentStatus' => $enrollment->status,
                'isRepeat' => $enrollment->is_repeat,
                'statusLabel' => $enrollment->student->lifecycle_status->label(),
            ]),
            'canManage' => $request->user()->isManagement(),
            'options' => [
                'programs' => FormOptions::programs(),
                'statuses' => FormOptions::fromMap(FormOptions::BATCH_STATUSES),
                'shifts' => FormOptions::fromMap(FormOptions::SHIFTS),
                'teachers' => FormOptions::teachers(),
                'templates' => FormOptions::templates(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $batch = Batch::query()->create($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => $batch->displayName().' dibuat. Tambahkan kelas untuk mulai menjadwalkan.']);

        return to_route('batches.show', $batch);
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $batch->update($this->validated($request, $batch));

        Inertia::flash('toast', ['type' => 'success', 'message' => $batch->displayName().' disimpan.']);

        return back();
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        if ($batch->enrollments()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Angkatan sudah punya siswa dan tidak bisa dihapus.']);

            return back();
        }

        $batch->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Angkatan dihapus.']);

        return to_route('batches.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Batch $batch = null): array
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'number' => ['required', 'integer', 'min:1', 'max:99999',
                Rule::unique('batches')->where('program_id', $request->integer('program_id'))->ignore($batch?->id)],
            'name' => ['nullable', 'string', 'max:100'],
            'registration_opens_on' => ['nullable', 'date'],
            'starts_on' => ['required', 'date'],
            'planned_end_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::in(array_keys(FormOptions::BATCH_STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'number.unique' => 'Nomor angkatan ini sudah dipakai di program yang sama.',
        ], [
            'program_id' => 'program',
            'number' => 'nomor angkatan',
            'starts_on' => 'tanggal mulai',
            'planned_end_on' => 'rencana selesai',
            'registration_opens_on' => 'pendaftaran dibuka',
        ]);

        // Default end date: start + program duration (K-012: about 4 months).
        if (empty($data['planned_end_on'])) {
            $weeks = Program::query()->whereKey($data['program_id'])->value('duration_weeks') ?? 17;
            $data['planned_end_on'] = CarbonImmutable::parse($data['starts_on'])->addWeeks($weeks)->subDay()->toDateString();
        }

        return $data;
    }

    /**
     * Raw values for the edit form.
     *
     * @return array<string, mixed>
     */
    private function batchForm(Batch $batch): array
    {
        return [
            'program_id' => (string) $batch->program_id,
            'number' => $batch->number,
            'name' => $batch->name ?? '',
            'registration_opens_on' => $batch->registration_opens_on?->toDateString() ?? '',
            'starts_on' => $batch->starts_on->toDateString(),
            'planned_end_on' => $batch->planned_end_on?->toDateString() ?? '',
            'status' => $batch->status,
            'notes' => $batch->notes ?? '',
        ];
    }
}
