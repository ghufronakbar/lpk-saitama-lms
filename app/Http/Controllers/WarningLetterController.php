<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\DisciplineRecord;
use App\Models\Setting;
use App\Models\WarningLetter;
use App\Support\Discipline\DisciplineLedger;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Warning letters (SP): the head of the LPK approves or rejects a proposal
 * (K-084), and an approved letter can be printed (K-085).
 */
class WarningLetterController extends Controller
{
    public function decide(Request $request, WarningLetter $letter): RedirectResponse
    {
        abort_unless($letter->status === 'diajukan', 409, 'SP ini sudah diputuskan.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['setuju', 'tolak'])],
            'note' => ['nullable', 'string', 'max:500', 'required_if:decision,tolak'],
        ], ['note.required_if' => 'Tulis alasan penolakan.'], ['note' => 'catatan']);

        $approved = $data['decision'] === 'setuju';

        $letter->update([
            'status' => $approved ? 'disetujui' : 'ditolak',
            'approved_by' => $request->user()->id,
            'decided_at' => now(),
            'issued_on' => $approved ? now()->toDateString() : null,
            'decision_note' => $data['note'] ?? null,
        ]);

        AuditLog::record($approved ? 'warning.approved' : 'warning.rejected', $letter->student, [
            'letter' => $letter->id,
            'level' => $letter->level,
            'points' => $letter->points_at_issue,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $approved
                ? "{$letter->level} untuk {$letter->student->full_name} disetujui dan siap dicetak."
                : "Usulan {$letter->level} untuk {$letter->student->full_name} ditolak.",
        ]);

        return back();
    }

    public function print(Request $request, WarningLetter $letter): Response
    {
        abort_unless($letter->status === 'disetujui', 404);
        abort_if($request->user()->hasRole(UserRole::PembimbingAsrama) && ! $letter->student->lives_in_dorm, 403);

        $letter->load(['student.currentEnrollment.classroom', 'student.currentEnrollment.batch', 'approver:id,name']);
        $student = $letter->student;
        $issued = $letter->issued_on ?? $letter->decided_at ?? now();

        $violations = $student->disciplineRecords()
            ->with('rule:id,name')
            ->where('points', '<', 0)
            ->whereDate('occurred_on', '<=', $issued->toDateString())
            ->reorder('occurred_on')
            ->orderBy('id')
            ->get()
            ->map(fn (DisciplineRecord $record) => [
                'date' => $record->occurred_on->translatedFormat('j M Y'),
                'rule' => $record->rule->name,
                'points' => $record->points,
                'note' => $record->note,
            ]);

        $thresholds = DisciplineLedger::thresholds();
        $levels = array_keys($thresholds);
        $next = $levels[array_search($letter->level, $levels, true) + 1] ?? null;

        return Inertia::render('discipline/warning-print', [
            'institution' => [
                'name' => (string) Setting::get('institution.name', 'LPK Saitama'),
                'legalName' => Setting::get('institution.legal_name'),
                'address' => Setting::get('institution.address'),
                'license' => Setting::get('institution.license'),
            ],
            'letter' => [
                'number' => $this->number($letter, $issued),
                'level' => $letter->level,
                'points' => $letter->points_at_issue,
                'start' => DisciplineLedger::startPoints(),
                'threshold' => $thresholds[$letter->level] ?? null,
                'nextLevel' => $next,
                'nextThreshold' => $next ? $thresholds[$next] : null,
                'reason' => $letter->reason,
                'issuedOn' => $issued->translatedFormat('j F Y'),
                'approver' => $letter->approver?->name,
            ],
            'student' => [
                'name' => $student->full_name,
                'nis' => $student->nis,
                'birth' => trim(($student->birth_place ? $student->birth_place.', ' : '').($student->birth_date?->translatedFormat('j F Y') ?? '')),
                'batch' => $student->currentEnrollment?->batch->displayName(),
                'classroom' => $student->currentEnrollment?->classroom?->name,
                'livesInDorm' => $student->lives_in_dorm,
            ],
            'violations' => $violations->values(),
        ]);
    }

    /** e.g. 007/SP1/LPK-SAITAMA/XII/2026 */
    private function number(WarningLetter $letter, CarbonInterface $issued): string
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][(int) $issued->format('n') - 1];
        $code = Str::upper(Str::slug((string) Setting::get('institution.name', 'LPK Saitama')));

        return sprintf('%03d/%s/%s/%s/%s', $letter->id, $letter->level, $code, $roman, $issued->format('Y'));
    }
}
