<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\RecruitmentRound;
use App\Models\RuleSet;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Institution profile, data protection officer and the rule sets per
 * program (K-007, K-043, K-100, K-101).
 */
class InstitutionController extends Controller
{
    /** Setting key => [label, hint]. */
    public const PROFILE = [
        'institution.name' => ['Nama lembaga', 'Tampil di kop rapor dan surat SP.'],
        'institution.legal_name' => ['Nama badan hukum', 'Mis. PT/Yayasan pengelola LPK.'],
        'institution.address' => ['Alamat', null],
        'institution.license' => ['Nomor izin', 'Tampil di kop rapor dan surat SP.'],
        'institution.nib' => ['NIB', 'Diisi setelah fix (K-007).'],
        'institution.accreditation' => ['Akreditasi', null],
        'institution.vin' => ['VIN', 'Nomor induk lembaga di Kemnaker, bila ada.'],
    ];

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $picId = Setting::get('privacy.pic_user_id');
        $pic = $picId ? User::query()->find($picId) : null;
        $usedRuleSets = RecruitmentRound::query()->whereNotNull('rule_set_id')->distinct()->pluck('rule_set_id')->all();

        return Inertia::render('settings-institution/index', [
            'profile' => collect(self::PROFILE)->map(fn (array $meta, string $key) => [
                'key' => $key,
                'field' => str_replace('institution.', '', $key),
                'label' => $meta[0],
                'hint' => $meta[1],
                'value' => Setting::get($key),
            ])->values(),
            'privacy' => [
                'picId' => $pic?->id ? (string) $pic->id : null,
                'picName' => $pic ? "{$pic->name} · {$pic->role->label()}" : null,
                'consentVersion' => (string) Setting::get('privacy.consent_version', ''),
                'canEdit' => $user->hasRole(UserRole::Pimpinan),
                'candidates' => User::query()
                    ->whereIn('role', [UserRole::Pimpinan->value, UserRole::Admin->value])
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'role'])
                    ->map(fn (User $candidate) => ['value' => (string) $candidate->id, 'label' => "{$candidate->name} · {$candidate->role->label()}"]),
            ],
            'programs' => Program::query()
                ->with(['ruleSets' => fn ($query) => $query->orderByDesc('is_active')->orderByDesc('effective_from')])
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Program $program) => [
                    'id' => $program->id,
                    'name' => $program->name,
                    'status' => $program->status,
                    'ruleSets' => $program->ruleSets->map(fn (RuleSet $ruleSet) => [
                        ...RuleSetController::summary($ruleSet),
                        'canDelete' => ! $ruleSet->is_active && ! in_array($ruleSet->id, $usedRuleSets, true),
                    ]),
                ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (self::PROFILE as $key => $meta) {
            $rules[str_replace('institution.', '', $key)] = [$key === 'institution.name' ? 'required' : 'nullable', 'string', $key === 'institution.address' ? 'max:500' : 'max:190'];
        }

        $data = $request->validate($rules, [], collect(self::PROFILE)->mapWithKeys(fn (array $meta, string $key) => [str_replace('institution.', '', $key) => strtolower($meta[0])])->all());
        $changed = [];

        foreach (self::PROFILE as $key => $meta) {
            $value = filled($data[str_replace('institution.', '', $key)] ?? null) ? trim($data[str_replace('institution.', '', $key)]) : null;

            if (Setting::get($key) !== $value) {
                Setting::put($key, $value);
                $changed[] = $meta[0];
            }
        }

        if ($changed !== []) {
            AuditLog::record('settings.saved', null, ['fields' => $changed]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $changed === [] ? 'Tidak ada perubahan.' : 'Profil lembaga disimpan. Kop rapor dan surat SP ikut berubah.']);

        return back();
    }

    /**
     * Data protection officer and consent text version: head only (K-100).
     */
    public function privacy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pic_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')
                ->whereIn('role', [UserRole::Pimpinan->value, UserRole::Admin->value])
                ->where('is_active', true)],
            'consent_version' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
        ], [
            'pic_user_id.exists' => 'Pilih akun pimpinan atau admin yang aktif.',
            'consent_version.regex' => 'Versi hanya boleh huruf, angka, titik, garis bawah, atau strip. Contoh 2026-12-v1.',
        ], ['pic_user_id' => 'penanggung jawab', 'consent_version' => 'versi persetujuan']);

        $pic = $data['pic_user_id'] ?? null;
        $before = [Setting::get('privacy.pic_user_id'), Setting::get('privacy.consent_version')];

        Setting::put('privacy.pic_user_id', $pic ? (int) $pic : null);
        Setting::put('privacy.consent_version', $data['consent_version']);

        if ($before !== [$pic ? (int) $pic : null, $data['consent_version']]) {
            AuditLog::record('settings.privacy_saved', null, [
                'pic' => $pic ? User::query()->whereKey($pic)->value('name') : 'Pimpinan (bawaan)',
                'version' => $data['consent_version'],
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan perlindungan data disimpan.']);

        return back();
    }
}
