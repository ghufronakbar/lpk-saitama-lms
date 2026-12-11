<?php

namespace App\Support\Exams;

use App\Models\CurriculumUnit;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Picks the questions of an exam from the bank, section by section, as the
 * blueprint describes (K-020):
 *
 * - a section takes `question_count` questions from its `categories`;
 * - `topics` narrows to math questions with that `tags.topik`, and then the
 *   whole exam uses one packet (`tags.paket`) in sheet order, so the paper
 *   looks like the LPK's sample sheet (K-014). The packet the class has
 *   used least is chosen;
 * - an optional chapter range keeps chapter-linked questions within it
 *   (e.g. tryout IM Japan = kana + bab 1–12, K-022); questions without a
 *   chapter always qualify;
 * - a question is used once per exam.
 *
 * The order stored here is the paper order. CBT attempts may shuffle it per
 * student (AttemptPaper).
 */
final class ExamBuilder
{
    /**
     * @return array{count: int, short: list<string>, packet: ?string}
     */
    public function build(Exam $exam, ?int $unitFrom = null, ?int $unitTo = null): array
    {
        $exam->loadMissing('blueprint');
        $blueprint = $exam->blueprint;
        $sections = $blueprint->sections ?? [];
        $packet = $this->usesPackets($sections) ? $this->choosePacket($exam) : null;
        $allowedUnits = $this->unitsInRange($blueprint->program_id, $unitFrom, $unitTo);

        $taken = [];
        $short = [];
        $rows = [];
        $order = 0;

        foreach (array_values($sections) as $index => $section) {
            $wanted = max(0, (int) ($section['question_count'] ?? 0));
            $candidates = $this->candidates($blueprint->program_id, $section, $allowedUnits, $packet)
                ->reject(fn (Question $question) => isset($taken[$question->id]));

            $picked = $packet !== null && ! empty($section['topics'])
                ? $candidates->sortBy(fn (Question $question) => (int) ($question->tags['nomor'] ?? 0))->take($wanted)
                : $candidates->shuffle()->take($wanted);

            if ($picked->count() < $wanted) {
                $short[] = ($section['name'] ?? 'Bagian '.($index + 1)).': '.$picked->count().' dari '.$wanted.' soal';
            }

            foreach ($picked as $question) {
                $taken[$question->id] = true;
                $rows[] = [
                    'exam_id' => $exam->id,
                    'question_id' => $question->id,
                    'section_index' => $index,
                    'sort_order' => ++$order,
                    'points' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::transaction(function () use ($exam, $rows) {
            $exam->examQuestions()->delete();

            foreach (array_chunk($rows, 200) as $chunk) {
                ExamQuestion::query()->insert($chunk);
            }
        });

        return ['count' => count($rows), 'short' => $short, 'packet' => $packet];
    }

    /**
     * How many bank questions each section could draw from (for the
     * blueprint editor and the exam form).
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<int>
     */
    public function available(?int $programId, array $sections, ?int $unitFrom = null, ?int $unitTo = null): array
    {
        $allowedUnits = $this->unitsInRange($programId, $unitFrom, $unitTo);

        return array_map(function (array $section) use ($programId, $allowedUnits): int {
            $questions = $this->candidates($programId, $section, $allowedUnits, null);

            if (empty($section['topics'])) {
                return $questions->count();
            }

            // One packet per exam, so the largest packet is what an exam gets.
            return (int) $questions->countBy(fn (Question $question) => $question->tags['paket'] ?? '-')->max();
        }, array_values($sections));
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  Collection<int, int>|null  $allowedUnits
     * @return Collection<int, Question>
     */
    private function candidates(?int $programId, array $section, ?Collection $allowedUnits, ?string $packet): Collection
    {
        $categories = (array) ($section['categories'] ?? []);
        $topics = (array) ($section['topics'] ?? []);

        return Question::query()
            ->where(fn (Builder $query) => $query->where('program_id', $programId)->orWhereNull('program_id'))
            ->whereIn('category', $categories)
            ->when($topics !== [], fn (Builder $query) => $query->whereIn('tags->topik', $topics))
            ->when($topics !== [] && $packet !== null, fn (Builder $query) => $query->where('tags->paket', $packet))
            ->when($allowedUnits !== null, fn (Builder $query) => $query->where(fn (Builder $units) => $units
                ->whereNull('curriculum_unit_id')
                ->orWhereIn('curriculum_unit_id', $allowedUnits)))
            ->get(['id', 'tags', 'curriculum_unit_id']);
    }

    /**
     * @return Collection<int, int>|null null = no range given
     */
    private function unitsInRange(?int $programId, ?int $from, ?int $to): ?Collection
    {
        if ($from === null && $to === null) {
            return null;
        }

        $sequences = CurriculumUnit::query()->whereIn('id', array_filter([$from, $to]))->pluck('sequence', 'id');

        return CurriculumUnit::query()
            ->where('program_id', $programId)
            ->when($from !== null, fn (Builder $query) => $query->where('sequence', '>=', $sequences[$from] ?? 0))
            ->when($to !== null, fn (Builder $query) => $query->where('sequence', '<=', $sequences[$to] ?? PHP_INT_MAX))
            ->pluck('id');
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     */
    private function usesPackets(array $sections): bool
    {
        return collect($sections)->contains(fn (array $section) => ! empty($section['topics']));
    }

    /** The packet this class (or batch) has used least so far. */
    private function choosePacket(Exam $exam): ?string
    {
        $packets = Question::query()
            ->where('category', 'matematika')
            ->whereNotNull('tags->paket')
            ->get(['tags'])
            ->map(fn (Question $question) => (string) $question->tags['paket'])
            ->unique()
            ->sort()
            ->values();

        if ($packets->isEmpty()) {
            return null;
        }

        $previousExams = Exam::query()
            ->whereKeyNot($exam->id)
            ->where('exam_blueprint_id', $exam->exam_blueprint_id)
            ->when($exam->classroom_id,
                fn (Builder $query) => $query->where('classroom_id', $exam->classroom_id),
                fn (Builder $query) => $query->where('batch_id', $exam->batch_id))
            ->pluck('id');

        $used = Question::query()
            ->whereIn('id', ExamQuestion::query()->whereIn('exam_id', $previousExams)->select('question_id'))
            ->whereNotNull('tags->paket')
            ->get(['tags'])
            ->countBy(fn (Question $question) => (string) $question->tags['paket']);

        // Stable sort: ties keep alphabetical order (A before B).
        return $packets->sortBy(fn (string $packet) => $used->get($packet, 0))->first();
    }
}
