<?php

namespace App\Http\Controllers;

use App\Enums\LifecycleStatus;
use App\Enums\MilestoneType;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\JourneyMilestone;
use App\Models\LanguageCertificate;
use App\Models\Student;
use App\Support\FormOptions;
use App\Support\Selection\SelectionTracker;
use App\Support\Students\Lifecycle;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * After selection (K-004, K-093): government training, CoE, departure,
 * life in Japan, return; plus language certificates (K-005) and alumni.
 */
class JourneyController extends Controller
{
    public const JOURNEY = [
        LifecycleStatus::LolosSeleksi,
        LifecycleStatus::PelatihanPemerintah,
        LifecycleStatus::Berangkat,
        LifecycleStatus::DiJepang,
    ];

    /** The status a milestone moves the student to (forward only). */
    public const MOVES = [
        'pendalaman_materi' => LifecycleStatus::PelatihanPemerintah,
        'tahap_1' => LifecycleStatus::PelatihanPemerintah,
        'tahap_2' => LifecycleStatus::PelatihanPemerintah,
        'berangkat' => LifecycleStatus::Berangkat,
        'tiba_di_jepang' => LifecycleStatus::DiJepang,
        'pindah_perusahaan' => LifecycleStatus::DiJepang,
        'selesai_kontrak' => LifecycleStatus::Alumni,
        'pulang' => LifecycleStatus::Alumni,
    ];

    /** The usual order, used to suggest the next step. */
    private const SEQUENCE = ['pendalaman_materi', 'tahap_1', 'tahap_2', 'coe_terbit', 'berangkat', 'tiba_di_jepang', 'selesai_kontrak', 'pulang'];

    public const TESTS = [
        'jft_basic' => 'JFT-Basic',
        'jlpt' => 'JLPT',
        'lainnya' => 'Lainnya',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['perjalanan', 'alumni'])],
            'angkatan' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'perjalanan';
        $statuses = $tab === 'alumni' ? [LifecycleStatus::Alumni] : self::JOURNEY;

        $students = Student::query()
            ->whereIn('lifecycle_status', $statuses)
            ->when($filters['angkatan'] ?? null, fn ($query, int $batchId) => $query->whereHas('enrollments', fn ($q) => $q->where('batch_id', $batchId)))
            ->with(['milestones', 'languageCertificates', 'enrollments.batch:id,number,name'])
            ->orderBy('full_name')
            ->get();

        $counts = Student::query()
            ->whereIn('lifecycle_status', [...self::JOURNEY, LifecycleStatus::Alumni])
            ->selectRaw('lifecycle_status, count(*) as total')
            ->groupBy('lifecycle_status')
            ->pluck('total', 'lifecycle_status');

        return Inertia::render('journey/index', [
            'tab' => $tab,
            'rows' => $students->map(fn (Student $student) => $this->row($student))
                ->sortBy([['batchNumber', 'desc'], ['name', 'asc']])
                ->values(),
            'counts' => collect([...self::JOURNEY, LifecycleStatus::Alumni])->map(fn (LifecycleStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ]),
            'batches' => Batch::query()->orderByDesc('number')->get()->map(fn (Batch $batch) => ['value' => (string) $batch->id, 'label' => $batch->displayName()]),
            'batchId' => isset($filters['angkatan']) ? (string) $filters['angkatan'] : null,
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        $student->load([
            'milestones.recorder:id,name',
            'languageCertificates.verifier:id,name',
            'enrollments.batch:id,number,name',
            'selectionParticipations.round:id,name',
            'guardians',
        ]);

        AuditLog::record('journey.viewed', $student);

        return Inertia::render('journey/show', [
            'student' => [
                ...$this->row($student),
                'phone' => $student->phone,
            ],
            'milestones' => $student->milestones
                ->sortBy([['occurred_on', 'asc'], ['id', 'asc']])
                ->values()
                ->map(fn (JourneyMilestone $milestone) => [
                    'id' => $milestone->id,
                    'type' => $milestone->type->value,
                    'label' => $milestone->type->label(),
                    'date' => $milestone->occurred_on?->translatedFormat('j F Y'),
                    'details' => $this->details($milestone->details),
                    'notes' => $milestone->notes,
                    'by' => $milestone->recorder?->name,
                ]),
            'selections' => $student->selectionParticipations->map(fn ($participation) => [
                'id' => $participation->id,
                'roundId' => $participation->recruitment_round_id,
                'round' => $participation->round->name,
                'status' => $participation->status,
                'statusLabel' => SelectionTracker::STATUSES[$participation->status] ?? $participation->status,
                'finishedOn' => $participation->finished_on?->translatedFormat('j M Y'),
            ]),
            'certificates' => $student->languageCertificates->sortByDesc('test_date')->values()->map(fn (LanguageCertificate $certificate) => [
                'id' => $certificate->id,
                'test' => self::TESTS[$certificate->test] ?? $certificate->test,
                'level' => $certificate->level,
                'score' => $certificate->score,
                'date' => $certificate->test_date?->translatedFormat('j M Y'),
                'verifiedBy' => $certificate->verifier?->name,
            ]),
            'options' => $request->user()->isManagement() ? [
                'types' => MilestoneType::options(),
                'tests' => FormOptions::fromMap(self::TESTS),
                'next' => $this->nextStep($student->milestones),
                'today' => now()->toDateString(),
            ] : null,
        ]);
    }

    public function storeMilestone(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(MilestoneType::class)],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'perusahaan' => ['nullable', 'string', 'max:150'],
            'prefektur' => ['nullable', 'string', 'max:60'],
            'sektor' => ['nullable', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'usaha' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['type' => 'tonggak', 'occurred_on' => 'tanggal']);

        $type = MilestoneType::from($data['type']);
        $details = array_filter(collect($data)->only(['perusahaan', 'prefektur', 'sektor', 'lokasi', 'usaha'])->all(), 'filled');

        $student->milestones()->create([
            'type' => $type,
            'occurred_on' => $data['occurred_on'],
            'details' => $details ?: null,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        $moved = isset(self::MOVES[$type->value]) && Lifecycle::forward(
            $student,
            self::MOVES[$type->value],
            $type->label().(isset($details['prefektur']) ? ' — '.$details['prefektur'] : ''),
            CarbonImmutable::parse($data['occurred_on']),
            $request->user(),
        );

        AuditLog::record('journey.milestone_recorded', $student, ['type' => $type->value]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "\"{$type->label()}\" dicatat untuk {$student->full_name}.".($moved ? ' Status kini '.$student->lifecycle_status->label().'.' : ''),
        ]);

        return back();
    }

    public function destroyMilestone(JourneyMilestone $milestone): RedirectResponse
    {
        $milestone->delete();
        AuditLog::record('journey.milestone_deleted', $milestone->student, ['type' => $milestone->type->value]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tonggak dihapus. Status siswa tidak berubah; ubah dari profil bila perlu.']);

        return back();
    }

    public function storeCertificate(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'test' => ['required', Rule::in(array_keys(self::TESTS))],
            'level' => ['required', 'string', 'max:10'],
            'score' => ['nullable', 'integer', 'min:0', 'max:999'],
            'test_date' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['test' => 'jenis tes', 'level' => 'level', 'score' => 'skor', 'test_date' => 'tanggal tes']);

        $student->languageCertificates()->create([
            ...$data,
            'verified_by' => $request->user()->id,
        ]);
        AuditLog::record('journey.certificate_recorded', $student, ['type' => self::TESTS[$data['test']], 'level' => $data['level']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sertifikat '.self::TESTS[$data['test']].' '.$data['level'].' ditambahkan.']);

        return back();
    }

    public function destroyCertificate(LanguageCertificate $certificate): RedirectResponse
    {
        $certificate->delete();
        AuditLog::record('journey.certificate_deleted', $certificate->student, ['type' => self::TESTS[$certificate->test] ?? $certificate->test, 'level' => $certificate->level]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sertifikat dihapus.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Student $student): array
    {
        $milestones = $student->milestones->sortBy([['occurred_on', 'asc'], ['id', 'asc']])->values();
        $latest = $milestones->last();
        $placement = $milestones->last(fn (JourneyMilestone $milestone) => in_array($milestone->type, [MilestoneType::TibaDiJepang, MilestoneType::PindahPerusahaan], true));
        $batch = $student->enrollments->sortBy('enrolled_on')->first()?->batch;
        $departed = $milestones->firstWhere('type', MilestoneType::Berangkat);

        return [
            'id' => $student->id,
            'nis' => $student->nis,
            'name' => $student->full_name,
            'batch' => $batch?->displayName(),
            'batchNumber' => $batch?->number,
            'status' => $student->lifecycle_status->value,
            'statusLabel' => $student->lifecycle_status->label(),
            'latest' => $latest ? [
                'label' => $latest->type->label(),
                'date' => $latest->occurred_on?->translatedFormat('j M Y'),
            ] : null,
            'placement' => $placement ? $this->details($placement->details) : null,
            'departedOn' => $departed?->occurred_on?->translatedFormat('M Y'),
            'certificates' => $student->languageCertificates->map(fn (LanguageCertificate $certificate) => (self::TESTS[$certificate->test] ?? $certificate->test).' '.$certificate->level)->values(),
            'next' => $this->nextStep($milestones)['label'] ?? null,
        ];
    }

    /**
     * The first usual step not recorded yet.
     *
     * @param  Collection<int, JourneyMilestone>  $milestones
     * @return array{value: string, label: string}|null
     */
    private function nextStep(Collection $milestones): ?array
    {
        $done = $milestones->map(fn (JourneyMilestone $milestone) => $milestone->type->value)->all();
        $lastIndex = collect($done)->map(fn (string $type) => array_search($type, self::SEQUENCE, true))->filter(fn ($index) => $index !== false)->max();
        $next = self::SEQUENCE[$lastIndex === null ? 0 : $lastIndex + 1] ?? null;

        return $next ? ['value' => $next, 'label' => MilestoneType::from($next)->label()] : null;
    }

    /**
     * @param  array<string, mixed>|null  $details
     * @return list<array{label: string, value: string}>
     */
    private function details(?array $details): array
    {
        $labels = ['perusahaan' => 'Perusahaan', 'prefektur' => 'Prefektur', 'sektor' => 'Sektor', 'lokasi' => 'Lokasi', 'usaha' => 'Usaha'];

        return collect($details ?? [])
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value, string $key) => ['label' => $labels[$key] ?? ucfirst($key), 'value' => (string) $value])
            ->values()
            ->all();
    }
}
