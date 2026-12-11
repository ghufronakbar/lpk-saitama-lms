<?php

namespace App\Support\Selection;

use App\Enums\LifecycleStatus;
use App\Enums\MilestoneType;
use App\Enums\SelectionStage;
use App\Models\Batch;
use App\Models\JourneyMilestone;
use App\Models\ReadinessReview;
use App\Models\SelectionParticipation;
use App\Models\SelectionStageResult;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;

/**
 * The selection funnel of one batch (K-092): cohort → recommended → took
 * part → passed each of the eight stages → passed → departed. A student is
 * counted once per step, whichever round they passed it in. "Pending" is
 * still waiting on a stage result, or, on the last step, passed and still
 * preparing to depart.
 */
final class SelectionFunnel
{
    /**
     * @return array{batch: string, batchId: int, cohort: int, steps: list<array{key: string, label: string, total: int, failed: int, pending: int, stage: bool}>}
     */
    public static function forBatch(Batch $batch): array
    {
        $ids = $batch->enrollments()->pluck('student_id')->unique()->values();
        $distinct = fn (Builder $query) => $query->distinct()->count('student_id');

        $stageCounts = SelectionStageResult::query()
            ->join('selection_participations', 'selection_participations.id', '=', 'selection_stage_results.selection_participation_id')
            ->whereIn('selection_participations.student_id', $ids)
            ->selectRaw('selection_stage_results.stage, selection_stage_results.result, count(distinct selection_participations.student_id) as total')
            ->groupBy('selection_stage_results.stage', 'selection_stage_results.result')
            ->get()
            ->groupBy('stage')
            ->map(fn ($rows) => $rows->pluck('total', 'result'));

        $steps = [
            self::step('angkatan', 'Siswa angkatan', $ids->count()),
            self::step('direkomendasikan', 'Direkomendasikan', $distinct(ReadinessReview::query()->whereIn('student_id', $ids)->where('decision', 'direkomendasikan'))),
            self::step('ikut', 'Ikut seleksi resmi', $distinct(SelectionParticipation::query()->whereIn('student_id', $ids))),
        ];

        foreach (SelectionStage::cases() as $stage) {
            $counts = $stageCounts[$stage->value] ?? collect();
            $steps[] = self::step(
                'tahap_'.$stage->value,
                $stage->label(),
                (int) ($counts['lolos'] ?? 0),
                (int) ($counts['gugur'] ?? 0),
                (int) ($counts['menunggu'] ?? 0),
                true,
            );
        }

        $steps[] = self::step('lolos', 'Lolos seleksi', $distinct(SelectionParticipation::query()->whereIn('student_id', $ids)->where('status', 'lolos')));
        // Passed but not yet flown: still in the government training before departure.
        $preparing = Student::query()->whereIn('id', $ids)
            ->whereIn('lifecycle_status', [LifecycleStatus::LolosSeleksi->value, LifecycleStatus::PelatihanPemerintah->value])
            ->count();
        $steps[] = self::step('berangkat', 'Berangkat ke Jepang', $distinct(JourneyMilestone::query()->whereIn('student_id', $ids)->where('type', MilestoneType::Berangkat->value)), pending: $preparing);

        return [
            'batch' => $batch->displayName(),
            'batchId' => $batch->id,
            'cohort' => $ids->count(),
            'steps' => $steps,
        ];
    }

    /**
     * The short version for the dashboard: without the eight stages.
     *
     * @return array{batch: string, batchId: int, cohort: int, steps: list<array<string, mixed>>}
     */
    public static function summary(Batch $batch): array
    {
        $funnel = self::forBatch($batch);
        $funnel['steps'] = array_values(array_filter($funnel['steps'], fn (array $step) => ! $step['stage']));

        return $funnel;
    }

    /**
     * @return array{key: string, label: string, total: int, failed: int, pending: int, stage: bool}
     */
    private static function step(string $key, string $label, int $total, int $failed = 0, int $pending = 0, bool $stage = false): array
    {
        return compact('key', 'label', 'total', 'failed', 'pending', 'stage');
    }
}
