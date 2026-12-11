<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\CurriculumUnit;
use App\Models\UnitItem;
use App\Support\FormOptions;
use App\Support\ProgramContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Curriculum units and their content (vocabulary, sentence patterns), plus
 * chapter progress per class. Progress comes from the chapter a teacher
 * marks when taking attendance (K-011, K-012).
 */
class CurriculumController extends Controller
{
    public const ITEM_TYPES = [
        'kosakata' => 'Kosakata',
        'pola_kalimat' => 'Pola kalimat',
    ];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $program = ProgramContext::program();
        $showProgress = ! $user->hasRole(UserRole::Siswa);

        $classrooms = $showProgress ? $this->progressByClassroom() : collect();
        $selected = $request->filled('kelas') ? $classrooms->firstWhere('id', $request->integer('kelas')) : null;

        $units = CurriculumUnit::query()
            ->where('program_id', $program?->id)
            ->with(['items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withCount('items')
            ->orderBy('sequence')
            ->get()
            ->map(fn (CurriculumUnit $unit) => [
                'id' => $unit->id,
                'code' => $unit->code,
                'level' => $unit->level,
                'title' => $unit->title,
                'titleJa' => $unit->title_ja,
                'summary' => $unit->summary,
                'canDo' => $unit->can_do,
                'targetCefr' => $unit->target_cefr,
                'isSelectionCritical' => $unit->is_selection_critical,
                'isSample' => $unit->is_sample,
                'estimatedSessions' => $unit->estimated_sessions,
                'itemsCount' => $unit->items_count,
                'taughtOn' => $selected['taught'][$unit->id] ?? null,
                'form' => [
                    'title' => $unit->title,
                    'title_ja' => $unit->title_ja ?? '',
                    'summary' => $unit->summary ?? '',
                    'can_do' => $unit->can_do ?? '',
                    'target_cefr' => $unit->target_cefr ?? '',
                    'estimated_sessions' => $unit->estimated_sessions,
                    'is_selection_critical' => $unit->is_selection_critical,
                ],
                'items' => $unit->items->map(fn (UnitItem $item) => [
                    ...$item->only(['id', 'type', 'term_ja', 'reading', 'romaji', 'meaning_id', 'example_ja', 'example_id']),
                ]),
            ]);

        return Inertia::render('curriculum/index', [
            'program' => $program?->name,
            'units' => $units,
            'levels' => [
                0 => 'Bab 0 — Huruf kana',
                1 => 'Tingkat 1 — Pemula (bab 1–13)',
                2 => 'Tingkat 2 — Menengah (bab 14–25)',
                3 => 'Tingkat 3 — Lanjut (bab 26–35)',
            ],
            'progress' => $classrooms->map(fn (array $row) => collect($row)->except('taught'))->values(),
            'selectedClassroom' => $selected['id'] ?? null,
            'canEdit' => $user->isManagement(),
            'itemTypes' => FormOptions::fromMap(self::ITEM_TYPES),
        ]);
    }

    public function update(Request $request, CurriculumUnit $unit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'title_ja' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'can_do' => ['nullable', 'string', 'max:500'],
            'target_cefr' => ['nullable', Rule::in(['A1', 'A2', 'B1'])],
            'estimated_sessions' => ['required', 'integer', 'min:1', 'max:60'],
        ], [], [
            'title' => 'judul bab',
            'title_ja' => 'judul Jepang',
            'can_do' => 'target bisa',
            'estimated_sessions' => 'perkiraan sesi',
        ]);

        $unit->update($data + ['is_selection_critical' => $request->boolean('is_selection_critical')]);

        return $this->done('Bab disimpan.');
    }

    public function storeItem(Request $request, CurriculumUnit $unit): RedirectResponse
    {
        $unit->items()->create([
            ...$this->validatedItem($request),
            'sort_order' => (int) $unit->items()->max('sort_order') + 1,
        ]);

        return $this->done('Materi ditambahkan.');
    }

    public function updateItem(Request $request, UnitItem $item): RedirectResponse
    {
        $item->update($this->validatedItem($request));

        return $this->done('Materi disimpan.');
    }

    public function destroyItem(UnitItem $item): RedirectResponse
    {
        $item->delete();

        return $this->done('Materi dihapus.');
    }

    /**
     * Chapters taught per running class, from sessions marked with a unit.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function progressByClassroom(): Collection
    {
        $classrooms = Classroom::query()
            ->with(['batch', 'homeroomTeacher:id,name'])
            ->where('is_active', true)
            ->whereHas('batch', fn ($query) => $query->where('status', 'berjalan'))
            ->orderBy('name')
            ->get();

        $units = CurriculumUnit::query()->orderBy('sequence')->get(['id', 'title', 'sequence', 'is_selection_critical']);
        $critical = $units->where('is_selection_critical', true)->pluck('id');

        $taught = ClassSession::query()
            ->whereIn('classroom_id', $classrooms->pluck('id'))
            ->whereNotNull('curriculum_unit_id')
            ->where('status', 'selesai')
            ->selectRaw('classroom_id, curriculum_unit_id, min(session_date) as first_date')
            ->groupBy('classroom_id', 'curriculum_unit_id')
            ->get()
            ->groupBy('classroom_id');

        return $classrooms->map(function (Classroom $classroom) use ($taught, $units, $critical) {
            $rows = $taught->get($classroom->id, collect());
            $taughtIds = $rows->pluck('curriculum_unit_id');
            $last = $units->whereIn('id', $taughtIds)->sortByDesc('sequence')->first();
            $next = $last ? $units->first(fn ($unit) => $unit->sequence > $last->sequence) : $units->first();

            return [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'batch' => $classroom->batch->displayName(),
                'teacher' => $classroom->homeroomTeacher?->name,
                'taughtCount' => $taughtIds->count(),
                'totalUnits' => $units->count(),
                'criticalTaught' => $critical->intersect($taughtIds)->count(),
                'criticalTotal' => $critical->count(),
                'lastUnit' => $last?->title,
                'nextUnit' => $next?->title,
                'taught' => $rows->mapWithKeys(fn ($row) => [
                    $row->curriculum_unit_id => CarbonImmutable::parse($row->first_date)->translatedFormat('j M'),
                ])->all(),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedItem(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(self::ITEM_TYPES))],
            'term_ja' => ['required', 'string', 'max:255'],
            'reading' => ['nullable', 'string', 'max:255'],
            'romaji' => ['nullable', 'string', 'max:255'],
            'meaning_id' => ['required', 'string', 'max:255'],
            'example_ja' => ['nullable', 'string', 'max:255'],
            'example_id' => ['nullable', 'string', 'max:255'],
        ], [], [
            'term_ja' => 'teks Jepang',
            'reading' => 'cara baca',
            'meaning_id' => 'arti',
            'example_ja' => 'contoh kalimat',
            'example_id' => 'arti contoh',
        ]);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
