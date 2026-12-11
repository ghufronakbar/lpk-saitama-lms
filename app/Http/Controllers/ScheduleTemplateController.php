<?php

namespace App\Http\Controllers;

use App\Enums\SessionType;
use App\Models\ScheduleSlot;
use App\Models\ScheduleTemplate;
use App\Support\FormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Schedule templates and their weekly slots (K-030). Changes apply to
 * sessions generated afterwards; existing sessions keep their time.
 */
class ScheduleTemplateController extends Controller
{
    public function index(): Response
    {
        $templates = ScheduleTemplate::query()
            ->with(['slots', 'program:id,name', 'classrooms' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->map(fn (ScheduleTemplate $template) => [
                'id' => $template->id,
                'name' => $template->name,
                'description' => $template->description,
                'isDefault' => $template->is_default,
                'program' => $template->program?->name,
                'classrooms' => $template->classrooms->pluck('name'),
                'weeklyMinutes' => $template->slots->where('audience', 'kelas')->sum(fn (ScheduleSlot $slot) => $this->minutes($slot)),
                'form' => [
                    'name' => $template->name,
                    'description' => $template->description ?? '',
                    'program_id' => $template->program_id ? (string) $template->program_id : '',
                    'is_default' => $template->is_default,
                ],
                'slots' => $template->slots->map(fn (ScheduleSlot $slot) => [
                    'id' => $slot->id,
                    'day' => $slot->day_of_week,
                    'time' => substr($slot->starts_at, 0, 5).'–'.substr($slot->ends_at, 0, 5),
                    'type' => $slot->session_type->value,
                    'typeLabel' => $slot->session_type->label(),
                    'label' => $slot->label,
                    'audience' => $slot->audience,
                    'isTentative' => $slot->is_tentative,
                    'notes' => $slot->notes,
                    'form' => [
                        'day_of_week' => [(string) $slot->day_of_week],
                        'starts_at' => substr($slot->starts_at, 0, 5),
                        'ends_at' => substr($slot->ends_at, 0, 5),
                        'session_type' => $slot->session_type->value,
                        'label' => $slot->label ?? '',
                        'audience' => $slot->audience,
                        'is_tentative' => $slot->is_tentative,
                        'notes' => $slot->notes ?? '',
                    ],
                ])->values(),
            ]);

        return Inertia::render('schedule/templates', [
            'templates' => $templates,
            'options' => [
                'days' => FormOptions::fromMap(FormOptions::DAYS),
                'sessionTypes' => SessionType::options(),
                'programs' => FormOptions::programs(),
                'audiences' => [
                    ['value' => 'kelas', 'label' => 'Kelas'],
                    ['value' => 'asrama', 'label' => 'Asrama (penghuni)'],
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $template = ScheduleTemplate::query()->create($this->validatedTemplate($request));
        $this->ensureSingleDefault($template);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template "'.$template->name.'" dibuat. Tambahkan slotnya.']);

        return back();
    }

    public function update(Request $request, ScheduleTemplate $template): RedirectResponse
    {
        $template->update($this->validatedTemplate($request));
        $this->ensureSingleDefault($template);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template disimpan.']);

        return back();
    }

    public function duplicate(ScheduleTemplate $template): RedirectResponse
    {
        DB::transaction(function () use ($template) {
            $copy = $template->replicate(['is_default']);
            $copy->name = 'Salinan — '.$template->name;
            $copy->is_default = false;
            $copy->save();

            foreach ($template->slots as $slot) {
                $copy->slots()->create($slot->replicate(['schedule_template_id'])->getAttributes());
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template disalin. Ubah nama dan slotnya, lalu pilih di kelas (mis. kelas siang).']);

        return back();
    }

    public function destroy(ScheduleTemplate $template): RedirectResponse
    {
        if ($template->classrooms()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Template masih dipakai kelas. Ganti template kelasnya dulu.']);

            return back();
        }

        $template->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template dihapus.']);

        return back();
    }

    public function storeSlot(Request $request, ScheduleTemplate $template): RedirectResponse
    {
        $data = $this->validatedSlot($request, $template);
        $order = (int) $template->slots()->max('sort_order');

        foreach ($data['day_of_week'] as $day) {
            $template->slots()->create([...$data, 'day_of_week' => (int) $day, 'sort_order' => ++$order]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => count($data['day_of_week']) > 1 ? 'Slot ditambahkan ke '.count($data['day_of_week']).' hari.' : 'Slot ditambahkan.']);

        return back();
    }

    public function updateSlot(Request $request, ScheduleSlot $slot): RedirectResponse
    {
        $data = $this->validatedSlot($request, $slot->template, $slot);
        $slot->update([...$data, 'day_of_week' => (int) $data['day_of_week'][0]]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Slot disimpan. Berlaku untuk sesi yang dibuat berikutnya.']);

        return back();
    }

    public function destroySlot(ScheduleSlot $slot): RedirectResponse
    {
        $slot->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Slot dihapus. Sesi yang sudah dibuat tetap ada.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTemplate(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'program_id' => ['nullable', 'exists:programs,id'],
        ], [], ['name' => 'nama template']);

        return $data + ['is_default' => $request->boolean('is_default')];
    }

    private function ensureSingleDefault(ScheduleTemplate $template): void
    {
        if ($template->is_default) {
            ScheduleTemplate::query()->whereKeyNot($template->id)->update(['is_default' => false]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedSlot(Request $request, ScheduleTemplate $template, ?ScheduleSlot $slot = null): array
    {
        $validator = validator($request->all(), [
            'day_of_week' => ['required', 'array', 'min:1', $slot ? 'max:1' : 'max:7'],
            'day_of_week.*' => ['integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'session_type' => ['required', Rule::enum(SessionType::class)],
            'label' => ['nullable', 'string', 'max:120'],
            'audience' => ['required', Rule::in(['kelas', 'asrama'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'day_of_week.required' => 'Pilih minimal satu hari.',
        ], [
            'starts_at' => 'jam mulai',
            'ends_at' => 'jam selesai',
            'session_type' => 'jenis sesi',
        ]);

        // Slots for the same audience must not overlap on the same day.
        $validator->after(function (Validator $validator) use ($request, $template, $slot) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $clash = $template->slots()
                ->whereIn('day_of_week', (array) $request->input('day_of_week'))
                ->where('audience', $request->input('audience'))
                ->when($slot, fn ($query) => $query->whereKeyNot($slot->id))
                ->where('starts_at', '<', $request->input('ends_at'))
                ->where('ends_at', '>', $request->input('starts_at'))
                ->first();

            if ($clash) {
                $validator->errors()->add('starts_at', 'Bentrok dengan slot '.(FormOptions::DAYS[$clash->day_of_week] ?? '').' '.substr($clash->starts_at, 0, 5).'–'.substr($clash->ends_at, 0, 5).'.');
            }
        });

        return $validator->validate() + ['is_tentative' => $request->boolean('is_tentative')];
    }

    private function minutes(ScheduleSlot $slot): int
    {
        [$startHour, $startMinute] = array_map('intval', explode(':', $slot->starts_at));
        [$endHour, $endMinute] = array_map('intval', explode(':', $slot->ends_at));

        return ($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute);
    }
}
