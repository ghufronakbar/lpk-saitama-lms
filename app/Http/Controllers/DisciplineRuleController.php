<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DisciplineRule;
use App\Support\ProgramContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The catalog of violations and achievements with their points (K-082).
 * Management edits it; an entry that is already used is deactivated
 * instead of deleted, so old records keep their meaning.
 */
class DisciplineRuleController extends Controller
{
    public const TYPES = ['pelanggaran' => 'Pelanggaran', 'prestasi' => 'Prestasi'];

    public const SEVERITIES = ['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat'];

    public const SCOPES = ['kelas' => 'Kelas', 'asrama' => 'Asrama', 'umum' => 'Umum'];

    public function index(): Response
    {
        $rules = DisciplineRule::query()
            ->withCount('records')
            ->orderBy('type')
            ->orderByDesc('is_active')
            ->orderBy('points')
            ->get();

        return Inertia::render('discipline/rules', [
            'rules' => $rules->map(fn (DisciplineRule $rule) => [
                'id' => $rule->id,
                'code' => $rule->code,
                'name' => $rule->name,
                'type' => $rule->type,
                'points' => $rule->points,
                'severity' => $rule->severity,
                'appliesTo' => $rule->applies_to,
                'isActive' => $rule->is_active,
                'used' => $rule->records_count,
            ])->values(),
            'options' => [
                'types' => $this->options(self::TYPES),
                'severities' => $this->options(self::SEVERITIES),
                'scopes' => $this->options(self::SCOPES),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = $this->uniqueCode($data['name']);

        $rule = DisciplineRule::query()->create([...$data, 'program_id' => ProgramContext::program()?->id]);
        AuditLog::record('discipline_rule.saved', $rule, ['name' => $rule->name, 'points' => $rule->points]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$data['name']}\" ditambahkan ke katalog."]);

        return back();
    }

    public function update(Request $request, DisciplineRule $rule): RedirectResponse
    {
        $rule->update($this->validated($request));
        AuditLog::record('discipline_rule.saved', $rule, ['name' => $rule->name, 'points' => $rule->points]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$rule->name}\" diperbarui. Catatan lama tetap memakai poin saat dicatat."]);

        return back();
    }

    public function destroy(DisciplineRule $rule): RedirectResponse
    {
        if ($rule->records()->exists()) {
            $rule->update(['is_active' => false]);
            AuditLog::record('discipline_rule.saved', $rule, ['name' => $rule->name, 'status' => 'nonaktif']);
            $message = "\"{$rule->name}\" sudah dipakai, jadi dinonaktifkan.";
        } else {
            $rule->delete();
            AuditLog::record('discipline_rule.saved', null, ['name' => $rule->name, 'status' => 'dihapus']);
            $message = "\"{$rule->name}\" dihapus dari katalog.";
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * Points are typed as a positive number; violations are stored negative.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'points' => ['required', 'integer', 'between:1,30'],
            'severity' => ['nullable', Rule::in(array_keys(self::SEVERITIES))],
            'applies_to' => ['required', Rule::in(array_keys(self::SCOPES))],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nama', 'type' => 'jenis', 'points' => 'poin', 'severity' => 'tingkat', 'applies_to' => 'berlaku di']);

        $isViolation = $data['type'] === 'pelanggaran';

        return [
            'name' => trim($data['name']),
            'type' => $data['type'],
            'points' => $isViolation ? -abs((int) $data['points']) : abs((int) $data['points']),
            'severity' => $isViolation ? ($data['severity'] ?? 'ringan') : null,
            'applies_to' => $data['applies_to'],
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::upper(Str::slug($name, '_')), 24, '');
        $code = $base;
        $n = 2;

        while (DisciplineRule::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$n++;
        }

        return $code;
    }

    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    private function options(array $map): array
    {
        return collect($map)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all();
    }
}
