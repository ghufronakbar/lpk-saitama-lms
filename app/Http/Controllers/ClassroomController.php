<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Classroom;
use App\Support\FormOptions;
use App\Support\Schedule\SessionGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Classrooms of a batch. The class's schedule template decides which slots
 * it follows; "shift" is a label (K-031, K-035).
 */
class ClassroomController extends Controller
{
    public function store(Request $request, Batch $batch, SessionGenerator $generator): RedirectResponse
    {
        $data = $this->validated($request, $batch);
        $generate = $request->boolean('generate_sessions');

        $classroom = $batch->classrooms()->create($data);

        $message = 'Kelas '.$classroom->name.' ditambahkan.';

        if ($generate && $classroom->schedule_template_id) {
            // A batch that starts later gets its first two weeks, not nothing.
            $from = max(now()->startOfDay(), $batch->starts_on->startOfDay());
            $result = $generator->generate([$classroom], $from, $from->addDays(13));
            $message .= ' '.SessionGenerator::describe($result).' untuk 14 hari mulai '.$from->translatedFormat('j M').'.';
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($this->validated($request, $classroom->batch, $classroom));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas '.$classroom->name.' disimpan.']);

        return back();
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        $hasStudents = $classroom->enrollments()->exists();
        $hasAttendance = $classroom->sessions()->whereHas('attendances')->exists();

        if ($hasStudents || $hasAttendance) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Kelas sudah punya siswa atau absensi. Nonaktifkan saja kelasnya.']);

            return back();
        }

        $classroom->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas dihapus beserta sesi yang belum terisi.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Batch $batch, ?Classroom $classroom = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('classrooms')->where('batch_id', $batch->id)->ignore($classroom?->id)],
            'shift' => ['required', Rule::in(array_keys(FormOptions::SHIFTS))],
            'homeroom_teacher_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'guru')],
            'schedule_template_id' => ['nullable', 'exists:schedule_templates,id'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
        ], [], [
            'name' => 'nama kelas',
            'homeroom_teacher_id' => 'wali kelas',
            'schedule_template_id' => 'template jadwal',
            'capacity' => 'kapasitas',
        ]);

        return $data + ['is_active' => $classroom === null ? true : $request->boolean('is_active')];
    }
}
