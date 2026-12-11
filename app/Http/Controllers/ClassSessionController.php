<?php

namespace App\Http\Controllers;

use App\Enums\SessionType;
use App\Models\Classroom;
use App\Models\ClassSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Single sessions: add one outside the template (tryout, extra class),
 * change teacher/time/topic, cancel a session or a whole day.
 */
class ClassSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target' => ['required', 'string'],
            ...$this->rules(),
        ], [], $this->attributes());

        $isDorm = $data['target'] === ScheduleController::DORM;
        $classroom = $isDorm ? null : Classroom::query()->findOrFail((int) $data['target']);
        unset($data['target']);

        $session = new ClassSession([
            ...$data,
            'classroom_id' => $classroom?->id,
            'audience' => $isDorm ? 'asrama' : 'kelas',
            'status' => 'terjadwal',
        ]);

        abort_unless($session->canBeManagedBy($request->user()), 403);

        $session->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesi ditambahkan.']);

        return back();
    }

    public function update(Request $request, ClassSession $session): RedirectResponse
    {
        abort_unless($session->canBeManagedBy($request->user()), 403);

        $data = $request->validate([
            ...$this->rules(),
            'status' => ['required', Rule::in(['terjadwal', 'selesai', 'batal'])],
        ], [], $this->attributes());

        if ($data['status'] === 'batal' && $session->attendances()->exists()) {
            return back()->withErrors(['status' => 'Sesi sudah punya absensi dan tidak bisa dibatalkan.']);
        }

        $session->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesi disimpan.']);

        return back();
    }

    public function destroy(Request $request, ClassSession $session): RedirectResponse
    {
        abort_unless($session->canBeManagedBy($request->user()), 403);

        if ($session->attendances()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Sesi sudah punya absensi dan tidak bisa dihapus.']);

            return back();
        }

        $session->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesi dihapus.']);

        return back();
    }

    /**
     * Cancel (holiday) or restore every session of one class, or the dorm,
     * on one date. Sessions that already have attendance are left alone.
     */
    public function cancelDay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target' => ['required', 'string'],
            'date' => ['required', 'date'],
            'cancel' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        $isDorm = $data['target'] === ScheduleController::DORM;

        $sessions = ClassSession::query()
            ->whereDate('session_date', $data['date'])
            ->when($isDorm,
                fn ($query) => $query->whereNull('classroom_id')->where('audience', 'asrama'),
                fn ($query) => $query->where('classroom_id', (int) $data['target']))
            ->whereDoesntHave('attendances')
            ->get();

        foreach ($sessions as $session) {
            $session->update($data['cancel']
                ? ['status' => 'batal', 'notes' => $data['reason'] ?: 'Libur']
                : ['status' => 'terjadwal', 'notes' => null]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['cancel'] ? $sessions->count().' sesi diliburkan.' : $sessions->count().' sesi dijadwalkan lagi.',
        ]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'session_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'session_type' => ['required', Rule::enum(SessionType::class)],
            'teacher_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['guru', 'pembimbing_asrama', 'admin', 'pimpinan'])],
            'curriculum_unit_id' => ['nullable', 'exists:curriculum_units,id'],
            'topic' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'session_date' => 'tanggal',
            'starts_at' => 'jam mulai',
            'ends_at' => 'jam selesai',
            'session_type' => 'jenis sesi',
            'teacher_id' => 'pengajar',
            'curriculum_unit_id' => 'bab',
        ];
    }
}
