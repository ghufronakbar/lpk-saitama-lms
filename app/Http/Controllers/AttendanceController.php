<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\User;
use App\Support\Attendance\Roster;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Attendance per session (taken by the teacher, K-033), recaps per class,
 * and study hours computed from attendance (K-006).
 */
class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            return $this->studentView($user);
        }

        $data = $request->validate(['tanggal' => ['nullable', 'date']]);
        $date = CarbonImmutable::parse($data['tanggal'] ?? now())->startOfDay();

        $sessions = ClassSession::query()
            ->with(['classroom.batch', 'unit:id,title', 'teacher:id,name'])
            ->withCount('attendances')
            ->whereDate('session_date', $date->toDateString())
            ->when($user->hasRole(UserRole::Guru), fn (Builder $query) => $query->where('audience', 'kelas'))
            ->when($user->hasRole(UserRole::PembimbingAsrama), fn (Builder $query) => $query->where('audience', 'asrama'))
            ->orderBy('starts_at')
            ->get();

        $rosterSizes = $this->rosterSizes($sessions);

        $rows = $sessions
            ->sortBy(fn (ClassSession $session) => [$session->teacher_id === $user->id ? 0 : 1, $session->starts_at])
            ->values()
            ->map(fn (ClassSession $session) => [
                'id' => $session->id,
                'time' => $session->timeRange(),
                'type' => $session->session_type->value,
                'typeLabel' => $session->session_type->label(),
                'classroom' => $session->classroom ? 'Kelas '.$session->classroom->name : 'Asrama',
                'batch' => $session->classroom?->batch->displayName(),
                'unit' => $session->unit?->title,
                'topic' => $session->topic,
                'teacher' => $session->teacher?->name,
                'isMine' => $session->teacher_id === $user->id,
                'status' => $session->status,
                'recorded' => $session->attendances_count,
                'expected' => $rosterSizes[$session->id] ?? 0,
            ]);

        return Inertia::render('attendance/index', [
            'date' => [
                'value' => $date->toDateString(),
                'label' => $date->translatedFormat('l, j F Y'),
                'previous' => $date->subDay()->toDateString(),
                'next' => $date->addDay()->toDateString(),
                'isToday' => $date->isToday(),
            ],
            'sessions' => $rows,
            'classrooms' => $user->hasRole(UserRole::PembimbingAsrama) ? [] : FormOptions::openClassrooms(),
            'canRecapDorm' => ! $user->hasRole(UserRole::Guru),
        ]);
    }

    public function edit(Request $request, ClassSession $session): Response
    {
        abort_unless($session->canBeManagedBy($request->user()), 403);

        $session->load(['classroom.batch', 'unit:id,title', 'teacher:id,name']);
        $records = $session->attendances()->with('recorder:id,name')->get()->keyBy('student_id');
        $roster = Roster::forSession($session);

        // Suggest the unit after the last one taught in this class.
        $lastUnitId = $session->classroom_id === null ? null : ClassSession::query()
            ->where('classroom_id', $session->classroom_id)
            ->whereNotNull('curriculum_unit_id')
            ->where('session_date', '<', $session->session_date->addDay()->toDateString())
            ->whereKeyNot($session->id)
            ->orderByDesc('session_date')
            ->orderByDesc('starts_at')
            ->value('curriculum_unit_id');

        $lastRecord = $records->sortByDesc('recorded_at')->first();

        return Inertia::render('attendance/edit', [
            'session' => [
                'id' => $session->id,
                'date' => $session->session_date->translatedFormat('l, j F Y'),
                'dateValue' => $session->session_date->toDateString(),
                'time' => $session->timeRange(),
                'type' => $session->session_type->value,
                'typeLabel' => $session->session_type->label(),
                'classroom' => $session->classroom ? 'Kelas '.$session->classroom->name : 'Asrama (jisshujikan)',
                'classroomId' => $session->classroom_id,
                'batch' => $session->classroom?->batch->displayName(),
                'teacher' => $session->teacher?->name,
                'status' => $session->status,
                'unitId' => $session->curriculum_unit_id ? (string) $session->curriculum_unit_id : '',
                'lastUnitId' => $lastUnitId ? (string) $lastUnitId : null,
                'topic' => $session->topic ?? '',
                'isLanguage' => in_array($session->session_type->value, ['bahasa', 'kaiwa', 'tryout'], true),
                'recordedBy' => $lastRecord?->recorder?->name,
                'recordedAt' => $lastRecord?->recorded_at?->translatedFormat('j M Y H:i'),
            ],
            'students' => $roster->map(fn (Student $student) => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                'nickname' => $student->nickname,
                'livesInDorm' => $student->lives_in_dorm,
                'status' => $records->get($student->id)?->status->value,
                'note' => $records->get($student->id)?->note ?? '',
            ])->values(),
            'statuses' => AttendanceStatus::options(),
            'units' => FormOptions::units(),
        ]);
    }

    public function update(Request $request, ClassSession $session): RedirectResponse
    {
        $user = $request->user();
        abort_unless($session->canBeManagedBy($user), 403);

        $rosterIds = Roster::forSession($session)->pluck('id')->all();

        $data = $request->validate([
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*' => ['required', Rule::enum(AttendanceStatus::class)],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:255'],
            'curriculum_unit_id' => ['nullable', 'exists:curriculum_units,id'],
            'topic' => ['nullable', 'string', 'max:255'],
        ], [
            'attendance.required' => 'Belum ada siswa yang diabsen.',
        ]);

        $unknown = array_diff(array_map('intval', array_keys($data['attendance'])), $rosterIds);
        abort_if($unknown !== [], 422, 'Ada siswa yang bukan peserta sesi ini.');

        $now = now();

        DB::transaction(function () use ($data, $session, $user, $now) {
            foreach ($data['attendance'] as $studentId => $status) {
                Attendance::query()->updateOrCreate(
                    ['class_session_id' => $session->id, 'student_id' => (int) $studentId],
                    [
                        'status' => $status,
                        'note' => $data['notes'][$studentId] ?? null,
                        'recorded_by' => $user->id,
                        'recorded_at' => $now,
                    ],
                );
            }

            $session->update([
                'status' => 'selesai',
                'curriculum_unit_id' => $data['curriculum_unit_id'] ?? null,
                'topic' => $data['topic'] ?? $session->topic,
            ]);
        });

        $absent = collect($data['attendance'])->reject(fn (string $status) => in_array($status, ['hadir', 'terlambat'], true))->count();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Absensi tersimpan: '.(count($data['attendance']) - $absent).' hadir, '.$absent.' tidak hadir.',
        ]);

        return to_route('attendance.index', ['tanggal' => $session->session_date->toDateString()]);
    }

    /**
     * Attendance recap per class (or the dorm) for a period.
     */
    public function recap(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'kelas' => ['nullable', 'string', 'max:20'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'format' => ['nullable', Rule::in(['csv'])],
        ]);

        $choices = $user->hasRole(UserRole::PembimbingAsrama) ? [] : FormOptions::openClassrooms();

        if (! $user->hasRole(UserRole::Guru)) {
            $choices[] = ['value' => ScheduleController::DORM, 'label' => 'Asrama (jisshujikan)', 'batchId' => 0];
        }

        $target = $data['kelas'] ?? ($choices[0]['value'] ?? null);
        abort_if($target === null, 404);

        $isDorm = $target === ScheduleController::DORM;
        abort_if($isDorm && $user->hasRole(UserRole::Guru), 403);
        abort_if(! $isDorm && $user->hasRole(UserRole::PembimbingAsrama), 403);

        $classroom = $isDorm ? null : Classroom::query()->with('batch')->findOrFail((int) $target);

        $until = CarbonImmutable::parse($data['sampai'] ?? now())->startOfDay();
        $from = CarbonImmutable::parse($data['dari'] ?? ($classroom ? max($classroom->batch->starts_on, $until->subDays(29)) : $until->subDays(29)))->startOfDay();

        $sessions = ClassSession::query()
            ->when($isDorm,
                fn (Builder $query) => $query->whereNull('classroom_id')->where('audience', 'asrama'),
                fn (Builder $query) => $query->where('classroom_id', $classroom->id))
            ->where('status', '!=', 'batal')
            ->onDates($from, $until)
            ->get();

        $records = Attendance::query()
            ->with('session')
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->get()
            ->groupBy('student_id');

        $students = Student::query()
            ->where(fn (Builder $query) => $query
                ->whereIn('id', $records->keys())
                ->when($classroom, fn (Builder $q) => $q->orWhereHas('enrollments', fn (Builder $e) => $e->where('classroom_id', $classroom->id)->where('status', 'aktif'))))
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name']);

        $minPercent = (float) ProgramContext::rule('attendance.min_percent', 85);
        $heldSessions = $sessions->filter(fn (ClassSession $session) => $session->status === 'selesai');

        $rows = $students->map(function (Student $student) use ($records, $minPercent, $heldSessions) {
            $summary = Roster::summarize($records->get($student->id, collect()));

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->full_name,
                ...$summary['counts'],
                'recorded' => $summary['recorded'],
                'missing' => max(0, $heldSessions->count() - $summary['recorded']),
                'rate' => $summary['rate'],
                'hours' => round($summary['minutes'] / 60, 1),
                'isLow' => $summary['rate'] !== null && $summary['rate'] < $minPercent,
            ];
        })->values();

        $label = $isDorm ? 'Asrama' : 'Kelas '.$classroom->name;

        if (($data['format'] ?? null) === 'csv') {
            return $this->csv($rows, $label, $from, $until);
        }

        return Inertia::render('attendance/recap', [
            'choices' => array_map(fn (array $choice) => ['value' => $choice['value'], 'label' => $choice['label']], $choices),
            'filters' => [
                'kelas' => $target,
                'dari' => $from->toDateString(),
                'sampai' => $until->toDateString(),
            ],
            'title' => $label.($classroom ? ' · '.$classroom->batch->displayName() : ''),
            'period' => $from->translatedFormat('j M Y').' – '.$until->translatedFormat('j M Y'),
            'stats' => [
                'sessions' => $sessions->count(),
                'held' => $heldSessions->count(),
                'hours' => round($heldSessions->sum(fn (ClassSession $session) => $session->durationMinutes()) / 60, 1),
                'rate' => $rows->whereNotNull('rate')->avg('rate') !== null ? round($rows->whereNotNull('rate')->avg('rate'), 1) : null,
                'minPercent' => $minPercent,
            ],
            'rows' => $rows,
            'statuses' => AttendanceStatus::options(),
        ]);
    }

    /**
     * Student's own attendance (siswa role).
     */
    private function studentView(User $user): Response
    {
        $student = $user->student;
        abort_if($student === null, 404);

        $records = $student->attendances()
            ->with(['session.classroom', 'session.unit:id,title'])
            ->get()
            ->sortByDesc(fn (Attendance $record) => $record->session->session_date->toDateString().$record->session->starts_at)
            ->values();

        $since = now()->subDays(30)->startOfDay();
        $recent = $records->filter(fn (Attendance $record) => $record->session->session_date->greaterThanOrEqualTo($since));
        $all = Roster::summarize($records);

        return Inertia::render('attendance/student', [
            'summary' => [
                'rate30' => Roster::summarize($recent)['rate'],
                'rateAll' => $all['rate'],
                'hours' => round($all['minutes'] / 60, 1),
                'counts' => $all['counts'],
                'minPercent' => (float) ProgramContext::rule('attendance.min_percent', 85),
            ],
            'records' => $records->take(60)->map(fn (Attendance $record) => [
                'id' => $record->id,
                'date' => $record->session->session_date->translatedFormat('D, j M'),
                'time' => $record->session->timeRange(),
                'type' => $record->session->session_type->label(),
                'unit' => $record->session->unit?->title,
                'place' => $record->session->classroom ? 'Kelas '.$record->session->classroom->name : 'Asrama',
                'status' => $record->status->value,
                'statusLabel' => $record->status->label(),
                'note' => $record->note,
            ]),
            'statuses' => AttendanceStatus::options(),
        ]);
    }

    /**
     * Number of expected students per session, without loading every roster.
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, int>
     */
    private function rosterSizes(Collection $sessions): array
    {
        $byClassroom = DB::table('enrollments')
            ->whereIn('classroom_id', $sessions->pluck('classroom_id')->filter()->unique())
            ->where('status', 'aktif')
            ->selectRaw('classroom_id, count(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        $residents = $sessions->contains(fn (ClassSession $session) => $session->classroom_id === null)
            ? Student::query()->where('lives_in_dorm', true)->whereIn('lifecycle_status', Roster::STUDYING)
                ->whereHas('enrollments', fn (Builder $q) => $q->where('status', 'aktif'))->count()
            : 0;

        return $sessions->mapWithKeys(fn (ClassSession $session) => [
            $session->id => max($session->attendances_count, $session->classroom_id ? (int) ($byClassroom[$session->classroom_id] ?? 0) : $residents),
        ])->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function csv(Collection $rows, string $label, CarbonImmutable $from, CarbonImmutable $until): StreamedResponse
    {
        $filename = 'rekap-absensi-'.str($label)->slug().'-'.$from->format('Ymd').'-'.$until->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8
            fputcsv($out, ['NIS', 'Nama', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Kehadiran (%)', 'Jam belajar'], ';');

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['nis'], $row['name'], $row['hadir'], $row['terlambat'], $row['izin'], $row['sakit'], $row['alpa'],
                    $row['rate'] === null ? '' : str_replace('.', ',', (string) $row['rate']),
                    str_replace('.', ',', (string) $row['hours']),
                ], ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
