<?php

namespace App\Support\Exams;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Question;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The questions of an exam as one student sees them, grouped by section.
 *
 * With an attempt and a blueprint that shuffles, the order of questions
 * (within each section) and of options is shuffled per student. The
 * shuffle is seeded by the attempt, so a reload shows the same order and
 * nothing extra has to be stored. Without an attempt (printing, review by
 * a teacher) the exam's own order is used.
 *
 * Answer keys are only included when asked for (teachers, reviews after
 * the exam is closed).
 */
final class AttemptPaper
{
    /**
     * @return list<array{index: int, name: string, minutes: ?int, questions: list<array<string, mixed>>}>
     */
    public static function sections(Exam $exam, ?ExamAttempt $attempt = null, bool $withKeys = false): array
    {
        $exam->loadMissing(['blueprint', 'examQuestions.question.unit:id,code,title']);
        $blueprint = $exam->blueprint;
        $definitions = array_values($blueprint->sections ?? []);
        $shuffleQuestions = $attempt !== null && $blueprint->shuffle_questions;
        $shuffleOptions = $attempt !== null && $blueprint->shuffle_options;

        $sections = [];
        $number = 0;

        foreach ($exam->examQuestions->groupBy('section_index')->sortKeys() as $index => $examQuestions) {
            $list = $examQuestions->values()->all();

            if ($shuffleQuestions) {
                $list = self::randomizer($attempt->id, 's'.$index)->shuffleArray($list);
            }

            $sections[] = [
                'index' => (int) $index,
                'name' => $definitions[$index]['name'] ?? 'Bagian '.($index + 1),
                'minutes' => isset($definitions[$index]['minutes']) ? (int) $definitions[$index]['minutes'] : null,
                'questions' => array_map(function (ExamQuestion $examQuestion) use (&$number, $attempt, $shuffleOptions, $withKeys) {
                    $options = $examQuestion->question->options ?? [];

                    if ($shuffleOptions && $options !== []) {
                        $options = self::randomizer($attempt->id, 'q'.$examQuestion->question_id)->shuffleArray($options);
                    }

                    return self::question($examQuestion->question, ++$number, $options, $withKeys);
                }, $list),
            ];
        }

        return $sections;
    }

    /**
     * @param  list<array{key: string, text: string}>|null  $options
     * @return array<string, mixed>
     */
    public static function question(Question $question, ?int $number = null, ?array $options = null, bool $withKeys = false): array
    {
        $payload = [
            'id' => $question->id,
            'number' => $number,
            'type' => $question->type,
            'category' => $question->category->value,
            'categoryLabel' => $question->category->label(),
            'prompt' => $question->prompt,
            'unit' => $question->answer_unit,
            'image' => $question->image_path ? route('questions.image', $question) : null,
            'audio' => match (true) {
                $question->audio_source === 'tts' && filled($question->audio_script) => ['source' => 'tts', 'script' => $question->audio_script],
                $question->audio_source === 'berkas' && filled($question->prompt_audio_path) => ['source' => 'berkas', 'url' => route('questions.audio', $question)],
                default => null,
            },
            'options' => array_values($options ?? $question->options ?? []),
        ];

        if ($withKeys) {
            $payload += [
                'answerKey' => $question->answer_key,
                'accepted' => $question->accepted_answers ?? [],
                'explanation' => $question->explanation,
                'chapter' => $question->unit?->title,
            ];
        }

        return $payload;
    }

    private static function randomizer(int $attemptId, string $salt): Randomizer
    {
        return new Randomizer(new Mt19937(crc32($attemptId.'-'.$salt)));
    }
}
