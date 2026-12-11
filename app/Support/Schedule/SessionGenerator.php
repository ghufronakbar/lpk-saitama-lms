<?php

namespace App\Support\Schedule;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\ScheduleSlot;
use App\Models\ScheduleTemplate;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Turns a schedule template into dated class sessions (K-030).
 *
 * - Class slots (audience "kelas") become sessions of the classroom, taught
 *   by its homeroom teacher by default.
 * - Dorm slots (audience "asrama", e.g. jisshujikan) become one shared
 *   session per date with no classroom.
 * - Existing sessions are never touched: running it twice, or after a day
 *   was cancelled, does not create duplicates or bring cancelled days back.
 * - Dates outside the batch period are skipped.
 */
final class SessionGenerator
{
    public const MAX_DAYS = 120;

    private int $created = 0;

    private int $dorm = 0;

    private int $skipped = 0;

    /**
     * @param  iterable<Classroom>  $classrooms
     * @return array{created: int, dorm: int, skipped: int}
     */
    public function generate(iterable $classrooms, CarbonInterface $from, CarbonInterface $until): array
    {
        $this->created = 0;
        $this->dorm = 0;
        $this->skipped = 0;
        $dormTemplates = collect();

        foreach ($classrooms as $classroom) {
            $classroom->loadMissing(['batch', 'scheduleTemplate.slots']);
            $template = $classroom->scheduleTemplate;

            if ($template === null) {
                continue;
            }

            [$start, $end] = $this->clampToBatch($classroom, $from, $until);
            $this->forClassroom($classroom, $template->slots->where('audience', 'kelas'), $start, $end);
            $dormTemplates->put($template->id, $template);
        }

        foreach ($dormTemplates as $template) {
            $this->forDormitory($template, $from, $until);
        }

        return ['created' => $this->created, 'dorm' => $this->dorm, 'skipped' => $this->skipped];
    }

    /**
     * "30 sesi kelas dibuat (+4 sesi asrama), 6 sudah ada (dilewati)".
     *
     * @param  array{created: int, dorm: int, skipped: int}  $result
     */
    public static function describe(array $result): string
    {
        $text = $result['created'].' sesi kelas dibuat';

        if ($result['dorm'] > 0) {
            $text .= ' (+'.$result['dorm'].' sesi asrama)';
        }

        if ($result['skipped'] > 0) {
            $text .= ', '.$result['skipped'].' sudah ada (dilewati)';
        }

        return $text;
    }

    /**
     * @param  Collection<int, ScheduleSlot>  $slots
     */
    private function forClassroom(Classroom $classroom, Collection $slots, CarbonInterface $from, CarbonInterface $until): void
    {
        $existing = ClassSession::query()
            ->where('classroom_id', $classroom->id)
            ->onDates($from, $until)
            ->get(['session_date', 'schedule_slot_id', 'starts_at']);

        // A slot is taken when the same slot, or any session at the same
        // start time (added by hand), already exists on that date.
        $taken = [];

        foreach ($existing as $session) {
            $date = $session->session_date->toDateString();
            $taken[$date.'|slot'.$session->schedule_slot_id] = true;
            $taken[$date.'|'.substr($session->starts_at, 0, 5)] = true;
        }

        for ($date = $from; $date->lte($until); $date = $date->addDay()) {
            $day = $date->toDateString();

            foreach ($slots->where('day_of_week', $date->dayOfWeekIso) as $slot) {
                if (isset($taken[$day.'|slot'.$slot->id]) || isset($taken[$day.'|'.substr($slot->starts_at, 0, 5)])) {
                    $this->skipped++;

                    continue;
                }

                $this->create($slot, $date, $classroom->id, $classroom->homeroom_teacher_id);
            }
        }
    }

    private function forDormitory(ScheduleTemplate $template, CarbonInterface $from, CarbonInterface $until): void
    {
        $slots = $template->slots->where('audience', 'asrama');

        if ($slots->isEmpty()) {
            return;
        }

        $existing = ClassSession::query()
            ->whereNull('classroom_id')
            ->whereIn('schedule_slot_id', $slots->pluck('id'))
            ->onDates($from, $until)
            ->get(['session_date', 'schedule_slot_id'])
            ->map(fn (ClassSession $session) => $session->session_date->toDateString().'|'.$session->schedule_slot_id)
            ->flip();

        for ($date = $from; $date->lte($until); $date = $date->addDay()) {
            foreach ($slots->where('day_of_week', $date->dayOfWeekIso) as $slot) {
                if ($existing->has($date->toDateString().'|'.$slot->id)) {
                    $this->skipped++;

                    continue;
                }

                $this->create($slot, $date, null, null);
            }
        }
    }

    private function create(ScheduleSlot $slot, CarbonInterface $date, ?int $classroomId, ?int $teacherId): void
    {
        ClassSession::query()->create([
            'classroom_id' => $classroomId,
            'schedule_slot_id' => $slot->id,
            'session_date' => $date->toDateString(),
            'starts_at' => $slot->starts_at,
            'ends_at' => $slot->ends_at,
            'session_type' => $slot->session_type,
            'audience' => $slot->audience,
            'teacher_id' => $teacherId,
            'topic' => $slot->label,
            'status' => 'terjadwal',
            'notes' => $slot->is_tentative ? ($slot->notes ?: 'Jam belum fix') : $slot->notes,
        ]);

        if ($classroomId === null) {
            $this->dorm++;
        } else {
            $this->created++;
        }
    }

    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function clampToBatch(Classroom $classroom, CarbonInterface $from, CarbonInterface $until): array
    {
        $batch = $classroom->batch;
        $start = $batch->starts_on->greaterThan($from) ? $batch->starts_on : $from;
        $end = $batch->planned_end_on !== null && $batch->planned_end_on->lessThan($until) ? $batch->planned_end_on : $until;

        return [$start->startOfDay(), $end->startOfDay()];
    }
}
