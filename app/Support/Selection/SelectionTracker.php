<?php

namespace App\Support\Selection;

use App\Enums\LifecycleStatus;
use App\Enums\SelectionStage;
use App\Models\SelectionParticipation;
use App\Models\SelectionStageResult;
use App\Models\Student;
use App\Models\User;
use App\Support\Students\Lifecycle;
use Illuminate\Database\Eloquent\Builder;

/**
 * Official selection (K-004, K-091): one participation per student per
 * recruitment round, a result per stage, and the participation's status
 * derived from those results.
 */
final class SelectionTracker
{
    public const OPEN = ['terdaftar', 'berjalan'];

    public const STATUSES = [
        'terdaftar' => 'Terdaftar',
        'berjalan' => 'Berjalan',
        'lolos' => 'Lolos',
        'gugur' => 'Gugur',
        'mundur' => 'Mundur',
    ];

    public const RESULTS = [
        'menunggu' => 'Menunggu',
        'lolos' => 'Lolos',
        'gugur' => 'Gugur',
    ];

    public const ROUND_STATUSES = [
        'dibuka' => 'Pendaftaran dibuka',
        'berjalan' => 'Tes berjalan',
        'selesai' => 'Selesai',
    ];

    /**
     * Derive the participation status from its stage results and move the
     * student along: failing sends them back to class, passing all eight
     * stages marks them "lolos seleksi".
     */
    public static function settle(SelectionParticipation $participation, ?User $by = null): void
    {
        $participation->load('stageResults', 'student', 'round');
        $results = $participation->stageResults->keyBy(fn (SelectionStageResult $result) => $result->stage->value);
        $student = $participation->student;

        $failed = collect(SelectionStage::cases())->first(fn (SelectionStage $stage) => ($results[$stage->value]->result ?? null) === 'gugur');
        $passedAll = collect(SelectionStage::cases())->every(fn (SelectionStage $stage) => ($results[$stage->value]->result ?? null) === 'lolos');

        if ($failed) {
            $participation->update([
                'status' => 'gugur',
                'failed_stage' => $failed,
                'finished_on' => $results[$failed->value]->held_on,
            ]);

            if ($student->lifecycle_status === LifecycleStatus::Seleksi) {
                Lifecycle::move($student, LifecycleStatus::Aktif, "Gugur di tahap {$failed->label()} ({$participation->round->name}); kembali belajar", by: $by);
            }

            return;
        }

        if ($passedAll) {
            $participation->update([
                'status' => 'lolos',
                'failed_stage' => null,
                'finished_on' => $participation->stageResults->max('held_on'),
            ]);

            Lifecycle::forward($student, LifecycleStatus::LolosSeleksi, "Lolos 8 tahap seleksi ({$participation->round->name})", by: $by);

            return;
        }

        $participation->update([
            'status' => $results->isEmpty() ? 'terdaftar' : 'berjalan',
            'failed_stage' => null,
            'finished_on' => null,
        ]);

        Lifecycle::forward($student, LifecycleStatus::Seleksi, "Mengikuti {$participation->round->name}", by: $by);
    }

    /**
     * Stages the participant is still in: none after a failed stage.
     *
     * @return list<SelectionStage>
     */
    public static function openStages(SelectionParticipation $participation): array
    {
        if ($participation->status === 'mundur') {
            return [];
        }

        $open = [];

        foreach (SelectionStage::cases() as $stage) {
            $open[] = $stage;

            if ($participation->stageResults->firstWhere('stage', $stage)?->result === 'gugur') {
                break;
            }
        }

        return $open;
    }

    /**
     * Recommended students who are not in any running selection.
     *
     * @return Builder<Student>
     */
    public static function candidates(): Builder
    {
        return Student::query()
            ->where('lifecycle_status', LifecycleStatus::Direkomendasikan->value)
            ->whereDoesntHave('selectionParticipations', fn (Builder $query) => $query->whereIn('status', self::OPEN));
    }
}
