<?php

namespace App\Http\Controllers;

use App\Enums\QuestionCategory;
use App\Enums\UserRole;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Question;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Question bank (Fase 1B). Multiple choice and short answer, with furigana
 * markup `{漢字|かんじ}`, an optional picture, and audio as a file or as a
 * Japanese script read by TTS (K-013). Files sit on the private disk.
 */
class QuestionController extends Controller
{
    public const TYPES = [
        'pilihan_ganda' => 'Pilihan ganda',
        'isian' => 'Isian singkat',
    ];

    public const AUDIO_SOURCES = [
        'tts' => 'TTS (naskah Jepang dibacakan perangkat)',
        'berkas' => 'Berkas audio (rekaman LPK)',
    ];

    private const OPTION_KEYS = ['A', 'B', 'C', 'D', 'E', 'F'];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'kategori' => ['nullable', Rule::enum(QuestionCategory::class)],
            'bab' => ['nullable', 'integer'],
            'tipe' => ['nullable', Rule::in(array_keys(self::TYPES))],
            'sumber' => ['nullable', Rule::in(['contoh', 'asli'])],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $questions = Question::query()
            ->with('unit:id,title')
            ->withCount('examQuestions')
            ->when($filters['kategori'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['bab'] ?? null, fn (Builder $query, int $unit) => $query->where('curriculum_unit_id', $unit))
            ->when($filters['tipe'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['sumber'] ?? null, fn (Builder $query, string $source) => $query->where('is_sample', $source === 'contoh'))
            ->when($filters['cari'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                ->where('prompt', 'like', "%{$search}%")
                ->orWhere('audio_script', 'like', "%{$search}%")))
            ->orderBy('category')
            ->orderBy('curriculum_unit_id')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Question $question) => [
                'id' => $question->id,
                'category' => $question->category->value,
                'categoryLabel' => $question->category->label(),
                'type' => $question->type,
                'prompt' => $question->prompt,
                'chapter' => $question->unit?->title,
                'answerKey' => $question->answer_key,
                'answerUnit' => $question->answer_unit,
                'options' => $question->options ?? [],
                'hasImage' => $question->image_path !== null,
                'audio' => $question->audio_source,
                'packet' => isset($question->tags['paket']) ? 'Paket '.$question->tags['paket'].' no. '.($question->tags['nomor'] ?? '?') : null,
                'isSample' => $question->is_sample,
                'usedIn' => $question->exam_questions_count,
            ]);

        $counts = Question::query()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');

        return Inertia::render('questions/index', [
            'questions' => $questions,
            'filters' => [
                'kategori' => $filters['kategori'] ?? '',
                'bab' => isset($filters['bab']) ? (string) $filters['bab'] : '',
                'tipe' => $filters['tipe'] ?? '',
                'sumber' => $filters['sumber'] ?? '',
                'cari' => $filters['cari'] ?? '',
            ],
            'categories' => collect(QuestionCategory::cases())->map(fn (QuestionCategory $category) => [
                'value' => $category->value,
                'label' => $category->label(),
                'count' => (int) ($counts[$category->value] ?? 0),
            ]),
            'units' => FormOptions::units(),
            'types' => FormOptions::fromMap(self::TYPES),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null, [
            'category' => $request->string('kategori')->toString() ?: QuestionCategory::Kosakata->value,
            'curriculum_unit_id' => $request->filled('bab') ? (string) $request->integer('bab') : '',
        ]);
    }

    public function edit(Question $question): Response
    {
        return $this->form($question);
    }

    public function store(Request $request): RedirectResponse
    {
        $question = new Question([
            'program_id' => ProgramContext::program()?->id,
            'created_by' => $request->user()->id,
        ]);

        $this->save($request, $question);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Soal ditambahkan ke bank soal.']);

        return $request->boolean('add_another')
            ? to_route('questions.create', ['kategori' => $question->category->value, 'bab' => $question->curriculum_unit_id])
            : to_route('questions.index', ['kategori' => $question->category->value]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $this->save($request, $question);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Soal disimpan.']);

        return to_route('questions.index', ['kategori' => $question->category->value]);
    }

    public function destroy(Question $question): RedirectResponse
    {
        if ($question->examQuestions()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Soal sudah dipakai di ujian, jadi tidak bisa dihapus. Ubah isinya bila perlu.']);

            return back();
        }

        Storage::disk('local')->deleteDirectory('questions/'.$question->id);
        $question->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Soal dihapus.']);

        return back();
    }

    public function image(Request $request, Question $question): BinaryFileResponse
    {
        return $this->file($request, $question, $question->image_path);
    }

    public function audio(Request $request, Question $question): BinaryFileResponse
    {
        return $this->file($request, $question, $question->prompt_audio_path);
    }

    /**
     * @param  array<string, string>  $defaults
     */
    private function form(?Question $question, array $defaults = []): Response
    {
        $options = collect($question?->options ?? [])->pluck('text')->all();

        return Inertia::render('questions/form', [
            'question' => $question ? [
                'id' => $question->id,
                'usedIn' => $question->examQuestions()->count(),
                'imageUrl' => $question->image_path ? route('questions.image', $question) : null,
                'audioUrl' => $question->prompt_audio_path ? route('questions.audio', $question) : null,
            ] : null,
            'values' => [
                'category' => $question?->category->value ?? $defaults['category'] ?? '',
                'curriculum_unit_id' => $question?->curriculum_unit_id ? (string) $question->curriculum_unit_id : ($defaults['curriculum_unit_id'] ?? ''),
                'type' => $question?->type ?? 'pilihan_ganda',
                'prompt' => $question?->prompt ?? '',
                'options' => $options !== [] ? $options : ['', '', '', ''],
                'answer_key' => $question?->answer_key ?? '',
                'accepted_answers' => implode("\n", $question?->accepted_answers ?? []),
                'numeric_tolerance' => $question?->numeric_tolerance !== null ? rtrim(rtrim((string) $question->numeric_tolerance, '0'), '.') : '',
                'answer_unit' => $question?->answer_unit ?? '',
                'explanation' => $question?->explanation ?? '',
                'difficulty' => (string) ($question?->difficulty ?? 1),
                'audio_source' => $question?->audio_source ?? '',
                'audio_script' => $question?->audio_script ?? '',
                'is_sample' => $question?->is_sample ?? false,
            ],
            'options' => [
                'categories' => QuestionCategory::options(),
                'units' => FormOptions::units(),
                'types' => FormOptions::fromMap(self::TYPES),
                'audioSources' => FormOptions::fromMap(self::AUDIO_SOURCES),
                'difficulties' => FormOptions::fromMap([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit']),
            ],
        ]);
    }

    private function save(Request $request, Question $question): void
    {
        $isChoice = $request->input('type') === 'pilihan_ganda';

        // Blank option boxes are dropped and the rest re-lettered A, B, C…;
        // the key the teacher ticked follows its option.
        $optionTexts = [];
        $keyMap = [];

        foreach (array_slice(array_values((array) $request->input('options', [])), 0, count(self::OPTION_KEYS)) as $index => $text) {
            if (trim((string) $text) !== '') {
                $keyMap[self::OPTION_KEYS[$index]] = self::OPTION_KEYS[count($optionTexts)];
                $optionTexts[] = trim((string) $text);
            }
        }

        $data = $request->validate([
            'category' => ['required', Rule::enum(QuestionCategory::class)],
            'curriculum_unit_id' => ['nullable', 'exists:curriculum_units,id'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'prompt' => ['required', 'string', 'max:2000', $this->furiganaRule()],
            'options' => [Rule::requiredIf($isChoice), 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:300', $this->furiganaRule()],
            'answer_key' => ['required', 'string', 'max:100',
                Rule::when($isChoice, [Rule::in(array_keys($keyMap))]),
            ],
            'accepted_answers' => ['nullable', 'string', 'max:500'],
            'numeric_tolerance' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'answer_unit' => ['nullable', 'string', 'max:20'],
            'explanation' => ['nullable', 'string', 'max:2000', $this->furiganaRule()],
            'difficulty' => ['required', 'integer', 'between:1,3'],
            'audio_source' => ['nullable', Rule::in(array_keys(self::AUDIO_SOURCES))],
            'audio_script' => ['nullable', 'required_if:audio_source,tts', 'string', 'max:2000'],
            'audio' => [
                Rule::requiredIf(fn () => $request->input('audio_source') === 'berkas' && $question->prompt_audio_path === null),
                'nullable', 'file', 'max:10240', 'extensions:mp3,m4a,ogg,wav,webm',
            ],
            'image' => ['nullable', 'file', 'max:4096', 'extensions:jpg,jpeg,png,webp'],
        ], [
            'answer_key.in' => 'Kunci jawaban harus salah satu pilihan yang terisi.',
            'options.required' => 'Isi minimal dua pilihan jawaban.',
            'audio.required' => 'Unggah berkas audionya, atau pilih TTS.',
            'audio_script.required_if' => 'Tulis naskah Jepang yang akan dibacakan.',
        ], [
            'category' => 'kategori',
            'curriculum_unit_id' => 'bab',
            'prompt' => 'soal',
            'answer_key' => 'kunci jawaban',
            'accepted_answers' => 'jawaban lain yang diterima',
            'numeric_tolerance' => 'toleransi angka',
            'answer_unit' => 'satuan',
            'explanation' => 'pembahasan',
            'audio_script' => 'naskah audio',
            'image' => 'gambar',
        ]);

        if ($isChoice && count($optionTexts) < 2) {
            throw ValidationException::withMessages(['options' => 'Isi minimal dua pilihan jawaban.']);
        }

        $question->fill([
            'category' => $data['category'],
            'curriculum_unit_id' => $data['curriculum_unit_id'] ?? null,
            'type' => $data['type'],
            'prompt' => trim($data['prompt']),
            'options' => $isChoice
                ? array_map(fn (string $text, int $index) => ['key' => self::OPTION_KEYS[$index], 'text' => $text], $optionTexts, array_keys($optionTexts))
                : null,
            'answer_key' => $isChoice ? $keyMap[strtoupper($data['answer_key'])] : trim($data['answer_key']),
            'accepted_answers' => $isChoice ? null : (preg_split('/[\r\n;]+/', (string) ($data['accepted_answers'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: null),
            'numeric_tolerance' => $isChoice ? null : ($data['numeric_tolerance'] ?? null),
            'answer_unit' => $isChoice ? null : ($data['answer_unit'] ?? null),
            'explanation' => $data['explanation'] ?? null,
            'difficulty' => (int) $data['difficulty'],
            'audio_source' => $data['audio_source'] ?? null,
            'audio_script' => ($data['audio_source'] ?? null) === 'tts' ? trim((string) $data['audio_script']) : $question->audio_script,
            'is_sample' => $request->boolean('is_sample'),
        ]);
        $question->save();

        $this->storeFiles($request, $question);
    }

    private function storeFiles(Request $request, Question $question): void
    {
        $disk = Storage::disk('local');

        if ($request->boolean('remove_image') && $question->image_path) {
            $disk->delete($question->image_path);
            $question->image_path = null;
        }

        if ($request->file('image') instanceof UploadedFile) {
            $question->image_path && $disk->delete($question->image_path);
            $question->image_path = $request->file('image')->storeAs(
                'questions/'.$question->id,
                'gambar.'.strtolower($request->file('image')->getClientOriginalExtension()),
                'local',
            );
        }

        if ($request->file('audio') instanceof UploadedFile) {
            $question->prompt_audio_path && $disk->delete($question->prompt_audio_path);
            $question->prompt_audio_path = $request->file('audio')->storeAs(
                'questions/'.$question->id,
                'audio.'.strtolower($request->file('audio')->getClientOriginalExtension()),
                'local',
            );
        }

        if ($question->audio_source === null && $question->prompt_audio_path) {
            $disk->delete($question->prompt_audio_path);
            $question->prompt_audio_path = null;
        }

        $question->save();
    }

    /**
     * Staff see every file; a student only files of questions in an exam
     * they are taking or took.
     */
    private function file(Request $request, Question $question, ?string $path): BinaryFileResponse
    {
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        $user = $request->user();

        if ($user->hasRole(UserRole::Siswa)) {
            // Students: only for exams of their class that are open or closed (not drafts).
            $student = $user->student;
            $examIds = ExamQuestion::query()->where('question_id', $question->id)->select('exam_id');

            abort_unless($student && Exam::query()->whereIn('id', $examIds)->where('status', '!=', 'draf')->forStudent($student)->exists(), 403);
        } else {
            abort_unless($user->hasRole(UserRole::Pimpinan, UserRole::Admin, UserRole::Guru), 403);
        }

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, max-age=3600']);
    }

    /** `{漢字|かんじ}`: every "{" needs a matching "|" and "}". */
    private function furiganaRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            $stripped = preg_replace('/\{[^{}|]+\|[^{}|]+\}/u', '', $value) ?? $value;

            if (str_contains($stripped, '{') || str_contains($stripped, '}')) {
                $fail('Tulis furigana sebagai {漢字|かんじ}: kurung kurawal, kanji, garis tegak, cara baca.');
            }
        };
    }
}
