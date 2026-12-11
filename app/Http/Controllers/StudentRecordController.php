<?php

namespace App\Http\Controllers;

use App\Enums\LifecycleStatus;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Guardian;
use App\Models\MedicalCheck;
use App\Models\Setting;
use App\Models\Student;
use App\Support\FormOptions;
use App\Support\Students\StudentRegistrar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Records on a student's profile that management edits: guardians,
 * consents (K-042), lifecycle status (K-004) and health status (K-040).
 */
class StudentRecordController extends Controller
{
    // --- Guardians -------------------------------------------------------

    public function storeGuardian(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validatedGuardian($request);

        DB::transaction(function () use ($student, $data) {
            if ($data['is_primary'] || ! $student->guardians()->exists()) {
                $student->guardians()->update(['is_primary' => false]);
                $data['is_primary'] = true;
            }

            $student->guardians()->create($data);
        });

        AuditLog::record('student.guardian.created', $student);

        return $this->done('Wali ditambahkan.');
    }

    public function updateGuardian(Request $request, Guardian $guardian): RedirectResponse
    {
        $data = $this->validatedGuardian($request);

        DB::transaction(function () use ($guardian, $data) {
            if ($data['is_primary']) {
                Guardian::query()->where('student_id', $guardian->student_id)->whereKeyNot($guardian->id)->update(['is_primary' => false]);
            }

            $guardian->update($data);
        });

        AuditLog::record('student.guardian.updated', $guardian->student);

        return $this->done('Data wali disimpan.');
    }

    public function destroyGuardian(Guardian $guardian): RedirectResponse
    {
        $student = $guardian->student;
        $guardian->delete();

        if ($guardian->is_primary) {
            $student->guardians()->oldest()->first()?->update(['is_primary' => true]);
        }

        AuditLog::record('student.guardian.deleted', $student);

        return $this->done('Wali dihapus.');
    }

    // --- Consents (K-042) ------------------------------------------------

    public function storeConsent(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(FormOptions::CONSENT_TYPES))],
            'granted_by_name' => ['required', 'string', 'max:120'],
            'granted_by_relationship' => ['required', Rule::in([...array_keys(FormOptions::RELATIONSHIPS), 'diri_sendiri'])],
            'granted_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'type' => 'jenis persetujuan',
            'granted_by_name' => 'nama pemberi',
            'granted_by_relationship' => 'hubungan',
            'granted_at' => 'tanggal',
        ]);

        $student->consents()->create([
            ...$data,
            'version' => (string) Setting::get('privacy.consent_version', '2026-12-v1'),
            'granted' => ! $request->boolean('refused'),
            'recorded_by' => $request->user()->id,
        ]);

        $wasActive = (bool) $student->user?->is_active;
        StudentRegistrar::syncAccountActivation($student);
        AuditLog::record('student.consent.recorded', $student, ['type' => $data['type']]);

        $activated = ! $wasActive && $student->user?->fresh()->is_active;

        return $this->done('Persetujuan dicatat.'.($activated ? ' Akun siswa sekarang aktif.' : ''));
    }

    public function revokeConsent(Consent $consent): RedirectResponse
    {
        $consent->update(['revoked_at' => now()]);
        StudentRegistrar::syncAccountActivation($consent->student);
        AuditLog::record('student.consent.revoked', $consent->student, ['type' => $consent->type]);

        return $this->done('Persetujuan dicabut.');
    }

    // --- Lifecycle status (K-004) ----------------------------------------

    public function changeStatus(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'to_status' => ['required', Rule::enum(LifecycleStatus::class), Rule::notIn([$student->lifecycle_status->value])],
            'reason' => ['required', 'string', 'max:255'],
            'changed_at' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'to_status.not_in' => 'Status sama dengan status sekarang.',
        ], [
            'to_status' => 'status baru',
            'reason' => 'alasan',
            'changed_at' => 'tanggal',
        ]);

        $to = LifecycleStatus::from($data['to_status']);

        DB::transaction(function () use ($student, $to, $data, $request) {
            $student->statusLogs()->create([
                'from_status' => $student->lifecycle_status,
                'to_status' => $to,
                'reason' => $data['reason'],
                'changed_by' => $request->user()->id,
                'changed_at' => $data['changed_at'],
            ]);

            $student->update(['lifecycle_status' => $to]);

            // Leaving the program ends the current enrollment.
            if ($to === LifecycleStatus::Berhenti) {
                $student->enrollments()->where('status', 'aktif')->update([
                    'status' => 'berhenti',
                    'ended_on' => $data['changed_at'],
                    'end_reason' => $data['reason'],
                ]);
            }
        });

        AuditLog::record('student.status.changed', $student, ['to' => $to->value]);

        return $this->done('Status diubah menjadi "'.$to->label().'".');
    }

    // --- Health status (K-040: status only, no lab results) --------------

    public function storeMedical(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(FormOptions::MEDICAL_TYPES))],
            'checked_on' => ['required', 'date', 'before_or_equal:today'],
            'result' => ['required', Rule::in(array_keys(FormOptions::MEDICAL_RESULTS))],
            'summary' => ['nullable', 'string', 'max:160'],
        ], [], [
            'type' => 'jenis pemeriksaan',
            'checked_on' => 'tanggal',
            'result' => 'hasil',
            'summary' => 'ringkasan',
        ]);

        $student->medicalChecks()->create([...$data, 'recorded_by' => $request->user()->id]);
        AuditLog::record('student.medical.recorded', $student, ['type' => $data['type'], 'result' => $data['result']]);

        return $this->done('Status kesehatan dicatat.');
    }

    public function destroyMedical(MedicalCheck $check): RedirectResponse
    {
        $student = $check->student;
        $check->delete();
        AuditLog::record('student.medical.deleted', $student, ['type' => $check->type]);

        return $this->done('Catatan kesehatan dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedGuardian(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'relationship' => ['required', Rule::in(array_keys(FormOptions::RELATIONSHIPS))],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [], [
            'name' => 'nama wali',
            'relationship' => 'hubungan',
            'phone' => 'nomor HP',
            'address' => 'alamat',
        ]);

        return $data + ['is_primary' => $request->boolean('is_primary')];
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
