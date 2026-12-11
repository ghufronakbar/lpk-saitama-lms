<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Support\FormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Programs (IM Japan, Caregiver, Tokutei Ginou, ...) — K-003.
 * Rule sets are edited separately (Fase 2 settings page).
 */
class ProgramController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Program::query()->create([
            ...$data,
            'code' => $this->uniqueCode($data['name']),
            'sort_order' => (int) Program::query()->max('sort_order') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Program ditambahkan.']);

        return back();
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $program->update($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Program disimpan.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['aktif', 'draf'])],
            'duration_weeks' => ['nullable', 'integer', 'min:1', 'max:104'],
            'target_levels' => ['nullable', 'array'],
            'target_levels.*' => [Rule::in(array_keys(FormOptions::TARGET_LEVELS))],
        ], [], [
            'name' => 'nama program',
            'duration_weeks' => 'durasi',
            'target_levels' => 'target level',
        ]) + ['target_levels' => []];
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::upper(Str::limit(Str::slug($name, '_'), 40, ''));
        $code = $base;
        $suffix = 2;

        while (Program::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix++;
        }

        return $code;
    }
}
