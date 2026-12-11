<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RecruitmentRound;
use App\Models\RuleSet;
use App\Support\Rules\RuleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dated selection thresholds per program (K-023), edited through a labelled
 * form (K-101). One active version per program.
 */
class RuleSetController extends Controller
{
    public function edit(RuleSet $ruleSet): Response
    {
        $ruleSet->load('program');

        return Inertia::render('settings-institution/rule-set', [
            'ruleSet' => [
                ...self::summary($ruleSet),
                'program' => $ruleSet->program->name,
                'notes' => $ruleSet->notes,
                'effectiveFromValue' => $ruleSet->effective_from?->toDateString(),
                'extraKeys' => $this->extraKeys($ruleSet->rules ?? []),
            ],
            'groups' => RuleCatalog::form($ruleSet->rules ?? []),
            'documents' => RuleCatalog::documentOptions(),
        ]);
    }

    public function update(Request $request, RuleSet $ruleSet): RedirectResponse
    {
        $this->readDurations($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'source' => ['nullable', 'string', 'max:255'],
            'effective_from' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rules' => ['present', 'array'],
            ...RuleCatalog::validation(),
        ], [], ['name' => 'nama', 'source' => 'sumber', 'effective_from' => 'berlaku mulai', 'notes' => 'catatan', ...RuleCatalog::attributes()]);

        $before = $ruleSet->rules ?? [];
        $rules = RuleCatalog::merge($before, $data['rules']);
        $this->checkOrder($rules);

        $ruleSet->fill([
            'name' => $data['name'],
            'source' => $data['source'] ?? null,
            'effective_from' => $data['effective_from'],
            'notes' => $data['notes'] ?? null,
            'rules' => $rules,
        ]);
        $fields = array_values(array_diff(array_keys($ruleSet->getDirty()), ['rules']));
        $changes = RuleCatalog::diff($before, $rules);
        $ruleSet->save();

        if ($changes !== [] || $fields !== []) {
            AuditLog::record('rule_set.saved', $ruleSet, array_filter(['changes' => $changes, 'fields' => $fields]));
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $changes === []
                ? 'Rule set disimpan.'
                : 'Rule set disimpan: '.count($changes).' ambang berubah'.($ruleSet->is_active ? ' dan langsung berlaku.' : '. Aktifkan versi ini agar berlaku.'),
        ]);

        return to_route('institution.edit');
    }

    /**
     * Start a new version from this one (inactive until activated).
     */
    public function copy(RuleSet $ruleSet): RedirectResponse
    {
        $copy = $ruleSet->replicate(['is_active', 'effective_until']);
        $copy->fill([
            'name' => $ruleSet->name.' (versi baru)',
            'is_active' => false,
            'effective_from' => today()->toDateString(),
            'effective_until' => null,
        ]);
        $copy->save();

        AuditLog::record('rule_set.saved', $copy, ['fields' => ['salinan dari '.$ruleSet->name]]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Versi baru dibuat (belum aktif). Ubah ambangnya, lalu aktifkan.']);

        return to_route('rule-sets.edit', $copy);
    }

    /**
     * Make this version the one in force for its program from today (K-101).
     */
    public function activate(RuleSet $ruleSet): RedirectResponse
    {
        abort_if($ruleSet->is_active, 422, 'Versi ini sudah aktif.');

        DB::transaction(function () use ($ruleSet) {
            RuleSet::query()
                ->where('program_id', $ruleSet->program_id)
                ->where('is_active', true)
                ->get()
                ->each(fn (RuleSet $previous) => $previous->update([
                    'is_active' => false,
                    'effective_until' => today()->subDay()->max($previous->effective_from)->toDateString(),
                ]));

            $ruleSet->update([
                'is_active' => true,
                'effective_from' => $ruleSet->effective_from?->isFuture() ? today()->toDateString() : $ruleSet->effective_from,
                'effective_until' => null,
            ]);
        });

        AuditLog::record('rule_set.activated', $ruleSet, ['name' => $ruleSet->name]);
        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$ruleSet->name}\" sekarang berlaku."]);

        return back();
    }

    public function destroy(RuleSet $ruleSet): RedirectResponse
    {
        if ($ruleSet->is_active) {
            throw ValidationException::withMessages(['rule_set' => 'Versi yang sedang berlaku tidak bisa dihapus. Aktifkan versi lain dulu.']);
        }

        if (RecruitmentRound::query()->where('rule_set_id', $ruleSet->id)->exists()) {
            throw ValidationException::withMessages(['rule_set' => 'Versi ini dipakai jadwal rekrutmen, jadi disimpan sebagai riwayat.']);
        }

        $ruleSet->delete();
        AuditLog::record('rule_set.deleted', null, ['name' => $ruleSet->name]);
        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$ruleSet->name}\" dihapus."]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    public static function summary(RuleSet $ruleSet): array
    {
        $rules = $ruleSet->rules ?? [];
        $run = data_get($rules, 'fitness.run_max_seconds');

        return [
            'id' => $ruleSet->id,
            'name' => $ruleSet->name,
            'source' => $ruleSet->source,
            'isActive' => $ruleSet->is_active,
            'startsLater' => (bool) $ruleSet->effective_from?->isFuture(),
            'effectiveFrom' => $ruleSet->effective_from?->translatedFormat('j M Y'),
            'effectiveUntil' => $ruleSet->effective_until?->translatedFormat('j M Y'),
            'highlights' => array_values(array_filter([
                data_get($rules, 'math.min_correct') !== null ? 'Matematika ≥ '.data_get($rules, 'math.min_correct').'/'.data_get($rules, 'math.questions', '?') : null,
                $run !== null ? 'Lari '.number_format((int) data_get($rules, 'fitness.run_distance_m', 0) / 1000, 1, ',', '').' km ≤ '.intdiv((int) $run, 60).':'.str_pad((string) ((int) $run % 60), 2, '0', STR_PAD_LEFT) : null,
                data_get($rules, 'fitness.push_up_min') !== null ? 'Push-up ≥ '.data_get($rules, 'fitness.push_up_min') : null,
                data_get($rules, 'language_test.pass_percent') !== null ? 'Tes bahasa ≥ '.data_get($rules, 'language_test.pass_percent').'%' : null,
                data_get($rules, 'discipline.sp1_at') !== null ? 'SP1 di '.data_get($rules, 'discipline.sp1_at').' poin' : null,
                data_get($rules, 'attendance.min_percent') !== null ? 'Hadir ≥ '.data_get($rules, 'attendance.min_percent').'%' : null,
            ])),
        ];
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    private function checkOrder(array $rules): void
    {
        $errors = [];
        $get = fn (string $key) => data_get($rules, $key);
        $param = fn (string $key) => 'rules.'.RuleCatalog::param($key);

        if ($get('math.min_correct') !== null && $get('math.questions') !== null && $get('math.min_correct') > $get('math.questions')) {
            $errors[$param('math.min_correct')] = 'Benar minimal tidak boleh lebih dari jumlah soal.';
        }

        $ladder = ['discipline.start_points', 'discipline.sp1_at', 'discipline.sp2_at', 'discipline.sp3_at'];

        for ($i = 1; $i < count($ladder); $i++) {
            $upper = $get($ladder[$i - 1]);
            $lower = $get($ladder[$i]);

            if ($upper !== null && $lower !== null && $lower >= $upper) {
                $errors[$param($ladder[$i])] = 'Harus lebih kecil dari ambang di atasnya.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Run times are typed as m:ss and stored as seconds.
     */
    private function readDurations(Request $request): void
    {
        $submitted = (array) $request->input('rules', []);

        foreach (RuleCatalog::fields() as $key => $field) {
            if ($field['type'] !== 'duration') {
                continue;
            }

            $param = RuleCatalog::param($key);
            $value = trim((string) ($submitted[$param] ?? ''));

            if ($value === '') {
                continue;
            }

            if (! preg_match('/^(\d{1,3}):([0-5]\d)$/', $value, $match)) {
                throw ValidationException::withMessages(["rules.{$param}" => 'Isi dengan format menit:detik, contoh 12:00.']);
            }

            $submitted[$param] = (int) $match[1] * 60 + (int) $match[2];
        }

        $request->merge(['rules' => $submitted]);
    }

    /**
     * Stored keys the form does not show (kept as they are).
     *
     * @param  array<string, mixed>  $rules
     * @return list<string>
     */
    private function extraKeys(array $rules): array
    {
        $known = array_keys(RuleCatalog::fields());

        return array_values(array_filter(
            array_keys(Arr::dot($rules)),
            fn (string $key) => ! in_array($key, $known, true) && ! collect($known)->contains(fn ($k) => str_starts_with($key, $k.'.')),
        ));
    }
}
