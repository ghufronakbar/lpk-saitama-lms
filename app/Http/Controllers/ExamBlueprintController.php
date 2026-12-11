<?php

namespace App\Http\Controllers;

use App\Enums\ExamKind;
use App\Enums\QuestionCategory;
use App\Models\ExamBlueprint;
use App\Support\Exams\ExamBuilder;
use App\Support\Exams\ExamScorer;
use App\Support\Exams\MathSheetGenerator;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Test formats (blueprints, K-020): sections, timer, navigation, audio
 * play limit and scoring. Everything about a test that is not a question.
 */
class ExamBlueprintController extends Controller
{
    public const SCORING = [
        'persentase' => 'Persentase benar',
        'skala_jft' => 'Skala JFT-Basic (perkiraan)',
        'skala_jlpt' => 'Skala JLPT (perkiraan)',
    ];

    public const NAVIGATION = [
        'bebas' => 'Bebas pindah soal',
        'terkunci_per_bagian' => 'Terkunci per bagian (tidak bisa kembali)',
    ];

    public function index(Request $request, ExamBuilder $builder): Response
    {
        $blueprints = ExamBlueprint::query()->withCount('exams')->orderByDesc('is_active')->orderBy('name')->get()
            ->map(function (ExamBlueprint $blueprint) use ($builder) {
                $sections = array_values($blueprint->sections ?? []);
                $available = $builder->available($blueprint->program_id, $sections);

                return [
                    'id' => $blueprint->id,
                    'name' => $blueprint->name,
                    'kindLabel' => $blueprint->kind->label(),
                    'description' => $blueprint->description,
                    'duration' => $blueprint->duration_minutes,
                    'scoringLabel' => self::SCORING[$blueprint->scoring_mode] ?? $blueprint->scoring_mode,
                    'navigationLabel' => self::NAVIGATION[$blueprint->navigation] ?? $blueprint->navigation,
                    'audioLimit' => $blueprint->audio_play_limit,
                    'shuffleQuestions' => $blueprint->shuffle_questions,
                    'shuffleOptions' => $blueprint->shuffle_options,
                    'isActive' => $blueprint->is_active,
                    'examsCount' => $blueprint->exams_count,
                    'questionCount' => array_sum(array_map(fn (array $section) => (int) $section['question_count'], $sections)),
                    'sections' => array_map(fn (array $section, int $index) => [
                        'name' => $section['name'],
                        'categories' => collect($section['categories'] ?? [])
                            ->map(fn (string $category) => QuestionCategory::tryFrom($category)?->label() ?? $category)->implode(', '),
                        'topics' => collect($section['topics'] ?? [])
                            ->map(fn (string $topic) => MathSheetGenerator::TOPICS[$topic]['label'] ?? $topic)->implode(', '),
                        'count' => (int) $section['question_count'],
                        'available' => $available[$index],
                        'minutes' => $section['minutes'] ?? null,
                    ], $sections, array_keys($sections)),
                    'form' => [
                        'name' => $blueprint->name,
                        'kind' => $blueprint->kind->value,
                        'description' => $blueprint->description ?? '',
                        'duration_minutes' => (string) $blueprint->duration_minutes,
                        'pass_percent' => $blueprint->pass_percent !== null ? (string) $blueprint->pass_percent : '',
                        'scoring_mode' => $blueprint->scoring_mode,
                        'navigation' => $blueprint->navigation,
                        'audio_play_limit' => (string) $blueprint->audio_play_limit,
                        'shuffle_questions' => $blueprint->shuffle_questions,
                        'shuffle_options' => $blueprint->shuffle_options,
                        'is_active' => $blueprint->is_active,
                        'sections' => array_map(fn (array $section) => [
                            'name' => $section['name'],
                            'categories' => array_values($section['categories'] ?? []),
                            'topics' => array_values($section['topics'] ?? []),
                            'question_count' => (string) $section['question_count'],
                            'minutes' => isset($section['minutes']) ? (string) $section['minutes'] : '',
                        ], $sections),
                    ],
                    'passRule' => ExamScorer::passRule($blueprint),
                ];
            });

        return Inertia::render('exams/blueprints', [
            'blueprints' => $blueprints,
            'canEdit' => $request->user()->isManagement(),
            'options' => [
                'kinds' => ExamKind::options(),
                'scoring' => FormOptions::fromMap(self::SCORING),
                'navigation' => FormOptions::fromMap(self::NAVIGATION),
                'categories' => QuestionCategory::options(),
                'topics' => collect(MathSheetGenerator::TOPICS)->map(fn (array $topic, string $key) => ['value' => $key, 'label' => $topic['label']])->values(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $base = Str::upper(Str::slug($data['name'])) ?: 'FORMAT';
        $code = $base;

        for ($i = 2; ExamBlueprint::query()->where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }

        ExamBlueprint::query()->create($data + ['code' => $code, 'program_id' => ProgramContext::program()?->id]);

        return $this->done('Format tes dibuat.');
    }

    public function update(Request $request, ExamBlueprint $blueprint): RedirectResponse
    {
        $blueprint->update($this->validated($request));

        return $this->done('Format tes disimpan. Ujian yang sudah dibuat tidak berubah susunan soalnya.');
    }

    public function destroy(ExamBlueprint $blueprint): RedirectResponse
    {
        if ($blueprint->exams()->exists()) {
            $blueprint->update(['is_active' => false]);

            return $this->done('Format sudah dipakai ujian, jadi dinonaktifkan (tidak dihapus).');
        }

        $blueprint->delete();

        return $this->done('Format tes dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::enum(ExamKind::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['required', 'integer', 'between:1,300'],
            'pass_percent' => ['nullable', 'integer', 'between:1,100'],
            'scoring_mode' => ['required', Rule::in(array_keys(self::SCORING))],
            'navigation' => ['required', Rule::in(array_keys(self::NAVIGATION))],
            'audio_play_limit' => ['required', 'integer', 'between:0,5'],
            'sections' => ['required', 'array', 'min:1', 'max:10'],
            'sections.*.name' => ['required', 'string', 'max:80'],
            'sections.*.categories' => ['required', 'array', 'min:1'],
            'sections.*.categories.*' => [Rule::enum(QuestionCategory::class)],
            'sections.*.topics' => ['nullable', 'array'],
            'sections.*.topics.*' => [Rule::in(array_keys(MathSheetGenerator::TOPICS))],
            'sections.*.question_count' => ['required', 'integer', 'between:1,100'],
            'sections.*.minutes' => ['nullable', 'integer', 'between:1,180'],
        ], [
            'sections.*.categories.required' => 'Pilih minimal satu kategori soal.',
        ], [
            'name' => 'nama format',
            'duration_minutes' => 'durasi',
            'pass_percent' => 'nilai lulus',
            'audio_play_limit' => 'batas putar audio',
            'sections.*.name' => 'nama bagian',
            'sections.*.question_count' => 'jumlah soal',
            'sections.*.minutes' => 'menit bagian',
        ]);

        $sectionMinutes = array_sum(array_map(fn (array $section) => (int) ($section['minutes'] ?? 0), $data['sections']));

        if ($sectionMinutes > (int) $data['duration_minutes']) {
            throw ValidationException::withMessages([
                'duration_minutes' => "Jumlah menit per bagian ({$sectionMinutes}) melebihi durasi total.",
            ]);
        }

        $data['sections'] = array_map(fn (array $section) => array_filter([
            'name' => $section['name'],
            'categories' => array_values($section['categories']),
            'topics' => array_values($section['topics'] ?? []) ?: null,
            'question_count' => (int) $section['question_count'],
            'minutes' => isset($section['minutes']) ? (int) $section['minutes'] : null,
        ], fn ($value) => $value !== null), array_values($data['sections']));

        return $data + [
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
