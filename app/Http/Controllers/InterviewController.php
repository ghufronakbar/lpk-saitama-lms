<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\InterviewSession;
use App\Models\Student;
use App\Models\User;
use App\Support\Fmd\InterviewRubric;
use App\Support\FormOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mock interviews graded by teachers with a rubric (K-027, K-081).
 */
class InterviewController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            abort_if($user->student === null, 403);

            return $this->studentPage($user->student);
        }

        $classrooms = FormOptions::openClassrooms();
        $id = $request->validate(['kelas' => ['nullable', 'integer']])['kelas'] ?? ($classrooms[0]['value'] ?? null);
        $classroom = $id ? Classroom::query()->find($id) : null;

        $students = $classroom
            ? Student::query()
                ->whereHas('enrollments', fn (Builder $query) => $query->where('classroom_id', $classroom->id)->where('status', 'aktif'))
                ->with(['interviewSessions' => fn ($query) => $query->orderBy('conducted_on')->orderBy('id')])
                ->orderBy('full_name')
                ->get(['id', 'nis', 'full_name'])
            : collect();

        $recent = InterviewSession::query()
            ->with(['student:id,nis,full_name', 'interviewer:id,name'])
            ->whereIn('student_id', $students->pluck('id'))
            ->orderByDesc('conducted_on')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return Inertia::render('interviews/index', [
            'classrooms' => $classrooms,
            'classroomId' => $classroom ? (string) $classroom->id : null,
            'classroomName' => $classroom?->name,
            'criteria' => $this->criteria(),
            'ruleText' => InterviewRubric::ruleText(),
            'students' => $students->map(function (Student $student) {
                $sessions = $student->interviewSessions;
                $latest = $sessions->last();

                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'count' => $sessions->count(),
                    'first' => $sessions->count() > 1 ? (float) $sessions->first()->total_score : null,
                    'latest' => $latest ? $this->summary($latest) : null,
                ];
            })->values(),
            'recent' => $recent->map(fn (InterviewSession $session) => [
                ...$this->summary($session),
                'student' => $session->student->full_name,
                'nis' => $session->student->nis,
                'interviewer' => $session->interviewer?->name,
                'canEdit' => $this->canEdit($request->user(), $session),
            ])->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        $studentId = $request->validate(['siswa' => ['nullable', 'integer']])['siswa'] ?? null;

        return $this->form(null, $studentId ? (int) $studentId : null);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $session = InterviewSession::query()->create([
            ...$data,
            'interviewer_id' => $request->user()->id,
        ]);

        return $this->saved($session, 'disimpan', 'interview.recorded');
    }

    public function edit(Request $request, InterviewSession $interview): Response
    {
        abort_unless($this->canEdit($request->user(), $interview), 403);

        return $this->form($interview, $interview->student_id);
    }

    public function update(Request $request, InterviewSession $interview): RedirectResponse
    {
        abort_unless($this->canEdit($request->user(), $interview), 403);

        $interview->update($this->validated($request));

        return $this->saved($interview, 'diperbarui', 'interview.updated');
    }

    public function destroy(Request $request, InterviewSession $interview): RedirectResponse
    {
        abort_unless($this->canEdit($request->user(), $interview), 403);

        $classroomId = $this->classroomOf($interview->student_id);
        $interview->delete();
        AuditLog::record('interview.deleted', $interview->student, ['date' => $interview->conducted_on->toDateString()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil wawancara dihapus.']);

        return to_route('interviews.index', array_filter(['kelas' => $classroomId]));
    }

    private function form(?InterviewSession $interview, ?int $studentId): Response
    {
        $classrooms = collect(FormOptions::openClassrooms())->pluck('label', 'value');

        $enrollments = Enrollment::query()
            ->with('student:id,nis,full_name')
            ->where('status', 'aktif')
            ->whereIn('classroom_id', $classrooms->keys())
            ->get()
            ->sortBy(fn (Enrollment $enrollment) => [$classrooms[$enrollment->classroom_id] ?? '', $enrollment->student->full_name]);

        $last = InterviewSession::query()
            ->whereIn('student_id', $enrollments->pluck('student_id'))
            ->when($interview, fn (Builder $query) => $query->whereKeyNot($interview->id))
            ->orderBy('conducted_on')
            ->orderBy('id')
            ->get()
            ->keyBy('student_id');

        return Inertia::render('interviews/form', [
            'interview' => $interview ? [
                'id' => $interview->id,
                'studentId' => (string) $interview->student_id,
                'conductedOn' => $interview->conducted_on->toDateString(),
                'scores' => array_map('intval', $interview->scores),
                'feedback' => $interview->feedback ?? '',
            ] : null,
            'studentId' => $studentId ? (string) $studentId : '',
            'today' => now()->toDateString(),
            'students' => $enrollments->map(fn (Enrollment $enrollment) => [
                'value' => (string) $enrollment->student_id,
                'label' => $enrollment->student->full_name.' · '.$enrollment->student->nis,
                'group' => $classrooms[$enrollment->classroom_id] ?? '',
                'classroomId' => $enrollment->classroom_id,
            ])->values(),
            'previous' => $last->map(fn (InterviewSession $session) => $this->summary($session)),
            'criteria' => $this->criteria(),
            'questions' => InterviewRubric::QUESTIONS,
            'threshold' => InterviewRubric::threshold(),
            'ruleText' => InterviewRubric::ruleText(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $rules = [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'conducted_on' => ['required', 'date', 'before_or_equal:today'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];

        foreach (InterviewRubric::keys() as $key) {
            $rules["scores.{$key}"] = ['required', 'integer', 'between:1,5'];
        }

        $data = $request->validate($rules, [
            'scores.*.required' => 'Beri nilai 1–5.',
            'conducted_on.before_or_equal' => 'Tanggal wawancara tidak boleh setelah hari ini.',
        ], ['student_id' => 'siswa', 'conducted_on' => 'tanggal', 'feedback' => 'umpan balik']);

        $scores = array_map('intval', array_intersect_key($data['scores'], InterviewRubric::CRITERIA));

        return [
            'student_id' => (int) $data['student_id'],
            'conducted_on' => $data['conducted_on'],
            'scores' => $scores,
            'total_score' => InterviewRubric::average($scores),
            'result' => InterviewRubric::result($scores),
            'feedback' => $data['feedback'] ?? null,
        ];
    }

    private function saved(InterviewSession $session, string $verb, string $action): RedirectResponse
    {
        $session->loadMissing('student:id,nis,full_name');

        AuditLog::record($action, $session->student, [
            'date' => $session->conducted_on->toDateString(),
            'score' => (float) $session->total_score,
            'result' => InterviewRubric::resultLabel($session->result),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Wawancara {$session->student->full_name} {$verb}: rata-rata "
                .str_replace('.', ',', (string) (float) $session->total_score).' · '.InterviewRubric::resultLabel($session->result).'.',
        ]);

        return to_route('interviews.index', array_filter(['kelas' => $this->classroomOf($session->student_id)]));
    }

    private function studentPage(Student $student): Response
    {
        $sessions = $student->interviewSessions()->with('interviewer:id,name')->orderByDesc('conducted_on')->orderByDesc('id')->get();

        return Inertia::render('interviews/student', [
            'criteria' => $this->criteria(),
            'ruleText' => InterviewRubric::ruleText(),
            'questions' => InterviewRubric::QUESTIONS,
            'sessions' => $sessions->map(fn (InterviewSession $session) => [
                ...$this->summary($session),
                'interviewer' => $session->interviewer?->name,
            ])->values(),
        ]);
    }

    /**
     * @return array{id: int, date: string, dateValue: string, average: float, result: string, resultLabel: string, scores: array<string, int>, feedback: string|null}
     */
    private function summary(InterviewSession $session): array
    {
        return [
            'id' => $session->id,
            'date' => $session->conducted_on->translatedFormat('j M Y'),
            'dateValue' => $session->conducted_on->toDateString(),
            'average' => (float) $session->total_score,
            'result' => $session->result,
            'resultLabel' => InterviewRubric::resultLabel($session->result),
            'scores' => array_map('intval', $session->scores ?? []),
            'feedback' => $session->feedback,
        ];
    }

    /**
     * @return list<array{key: string, label: string, hint: string, levels: array<int, string>}>
     */
    private function criteria(): array
    {
        return collect(InterviewRubric::CRITERIA)
            ->map(fn (array $criterion, string $key) => ['key' => $key, ...$criterion])
            ->values()
            ->all();
    }

    private function canEdit(User $user, InterviewSession $session): bool
    {
        return $user->hasRole(UserRole::Pimpinan, UserRole::Admin) || $session->interviewer_id === $user->id;
    }

    private function classroomOf(int $studentId): ?int
    {
        return Enrollment::query()->where('student_id', $studentId)->where('status', 'aktif')->value('classroom_id');
    }
}
