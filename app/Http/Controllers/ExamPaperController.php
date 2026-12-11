<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Support\Exams\AttemptPaper;
use App\Support\Exams\ExamScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Paper mode (K-021): print the questions and an answer sheet from the
 * browser (print CSS, no PDF library needed on cPanel), then the teacher
 * types the number of correct answers per section for each student.
 */
class ExamPaperController extends Controller
{
    public function print(Exam $exam): Response
    {
        $exam->load(['blueprint', 'classroom', 'batch']);

        return Inertia::render('exams/print', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'kindLabel' => $exam->blueprint->kind->label(),
                'audience' => $exam->audienceLabel(),
                'duration' => $exam->blueprint->duration_minutes,
                'date' => $exam->opens_at?->translatedFormat('l, j F Y'),
                'passRule' => ExamScorer::passRule($exam->blueprint),
            ],
            'sections' => AttemptPaper::sections($exam, null, true),
            'students' => ExamController::audience($exam)->map(fn (Student $student) => [
                'nis' => $student->nis,
                'name' => $student->full_name,
            ])->values(),
        ]);
    }

    public function edit(Exam $exam): Response
    {
        $exam->load(['blueprint', 'classroom', 'batch']);
        $sections = $this->sections($exam);
        $paper = $this->paperAttempts($exam);

        return Inertia::render('exams/paper', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'audience' => $exam->audienceLabel(),
                'modeLabel' => Exam::MODES[$exam->mode] ?? $exam->mode,
                'passRule' => ExamScorer::passRule($exam->blueprint),
            ],
            'sections' => $sections,
            'students' => ExamController::audience($exam)->map(function (Student $student) use ($paper, $sections) {
                $attempt = $paper->get($student->id);
                $scores = collect($attempt?->section_scores ?? [])->keyBy('index');

                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'scores' => array_map(fn (array $section) => $attempt
                        ? (string) round((float) ($scores[$section['index']]['correct'] ?? 0) / $section['pointsPerQuestion'])
                        : '', $sections),
                    'percent' => $attempt ? (float) $attempt->score_percent : null,
                    'passed' => $attempt?->passed,
                ];
            })->values(),
            'cbtStudents' => $exam->attempts()->where('mode', 'cbt')->distinct()->pluck('student_id'),
        ]);
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $exam->load('blueprint');
        $sections = $this->sections($exam);
        abort_if($sections === [], 422, 'Ujian belum punya soal.');

        $data = $request->validate([
            'scores' => ['present', 'array'],
            'scores.*' => ['array'],
            'scores.*.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $allowed = ExamController::audience($exam)->pluck('id')->all();
        $paper = $this->paperAttempts($exam);
        $saved = 0;
        $removed = 0;

        DB::transaction(function () use ($data, $allowed, $sections, $paper, $exam, $request, &$saved, &$removed) {
            foreach ($data['scores'] as $studentId => $values) {
                if (! in_array((int) $studentId, $allowed, true)) {
                    continue;
                }

                $filled = array_filter($values, fn ($value) => $value !== null && $value !== '');
                $existing = $paper->get((int) $studentId);

                if ($filled === []) {
                    if ($existing) {
                        $existing->delete();
                        $removed++;
                        AuditLog::record('exam.paper_scored', $existing->student, ['exam' => $exam->title, 'score' => 'dihapus']);
                    }

                    continue;
                }

                $earned = [];

                foreach ($sections as $position => $section) {
                    $correct = (int) ($values[$position] ?? 0);

                    if ($correct > $section['count']) {
                        throw ValidationException::withMessages([
                            "scores.{$studentId}.{$position}" => "Maksimal {$section['count']} benar di bagian {$section['name']}.",
                        ]);
                    }

                    $earned[$section['index']] = $correct * $section['pointsPerQuestion'];
                }

                $attempt = $existing ?? new ExamAttempt([
                    'exam_id' => $exam->id,
                    'student_id' => (int) $studentId,
                    'attempt_no' => (int) $exam->attempts()->where('student_id', $studentId)->max('attempt_no') + 1,
                    'mode' => 'kertas',
                ]);

                $attempt->fill(ExamScorer::result($exam, $earned) + [
                    'status' => 'selesai',
                    'submitted_at' => $attempt->submitted_at ?? now(),
                    'entered_by' => $request->user()->id,
                ]);
                $changed = ! $attempt->exists || $attempt->isDirty(['score_raw', 'passed']);
                $attempt->save();

                if ($changed) {
                    AuditLog::record('exam.paper_scored', $attempt->student, [
                        'exam' => $exam->title,
                        'score' => (float) $attempt->score_raw.' / '.(float) $attempt->score_max,
                    ]);
                }
                $saved++;
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Nilai kertas disimpan untuk {$saved} siswa".($removed ? ", {$removed} dihapus" : '').'.',
        ]);

        return back();
    }

    /**
     * @return list<array{index: int, name: string, count: int, pointsPerQuestion: float}>
     */
    private function sections(Exam $exam): array
    {
        $names = array_values($exam->blueprint->sections ?? []);

        return $exam->examQuestions()->get(['section_index', 'points'])->groupBy('section_index')->sortKeys()
            ->map(fn ($questions, $index) => [
                'index' => (int) $index,
                'name' => $names[$index]['name'] ?? 'Bagian '.($index + 1),
                'count' => $questions->count(),
                'pointsPerQuestion' => max(0.01, (float) $questions->avg('points')),
            ])->values()->all();
    }

    /**
     * The latest paper attempt per student (one per student is kept up to date).
     *
     * @return Collection<int, ExamAttempt>
     */
    private function paperAttempts(Exam $exam): Collection
    {
        return $exam->attempts()->where('mode', 'kertas')->orderBy('attempt_no')->get()->keyBy('student_id');
    }
}
