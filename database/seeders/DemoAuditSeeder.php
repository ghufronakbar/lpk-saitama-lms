<?php

namespace Database\Seeders;

use App\Enums\LifecycleStatus;
use App\Enums\MilestoneType;
use App\Enums\SelectionStage;
use App\Enums\UserRole;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\User;
use App\Support\Selection\SelectionTracker;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Audit trail for the demo (K-097): the decisions the other demo seeders
 * wrote straight into the tables did not pass through the controllers, so
 * this derives the log entries they would have produced, for the last
 * 60 days only. Plus a few profile views by staff. Never runs in production.
 */
class DemoAuditSeeder extends Seeder
{
    private const DAYS = 60;

    private const AGENT = 'Data demo (dibuat seeder)';

    /** @var list<array<string, mixed>> */
    private array $rows = [];

    public function run(): void
    {
        $since = today()->subDays(self::DAYS);
        $student = (new Student)->getMorphClass();

        foreach (DB::table('discipline_records')->join('discipline_rules', 'discipline_rules.id', '=', 'discipline_records.discipline_rule_id')
            ->where('occurred_on', '>=', $since)->get(['discipline_records.*', 'discipline_rules.name as rule']) as $record) {
            $this->add('discipline.recorded', $record->recorded_by, $student, $record->student_id, $record->occurred_on, $record->id, [
                'rule' => $record->rule, 'points' => $record->points, 'date' => substr($record->occurred_on, 0, 10),
            ]);
        }

        foreach (DB::table('warning_letters')->whereNotNull('decided_at')->where('decided_at', '>=', $since)->get() as $letter) {
            $this->add($letter->status === 'disetujui' ? 'warning.approved' : 'warning.rejected', $letter->approved_by, $student, $letter->student_id, $letter->decided_at, $letter->id, [
                'level' => strtoupper($letter->level),
            ]);
        }

        foreach (DB::table('readiness_reviews')->where('reviewed_at', '>=', $since)->get() as $review) {
            $this->add('readiness.decided', $review->reviewed_by, $student, $review->student_id, $review->reviewed_at, $review->id, [
                'decision' => $review->decision, 'indicator' => $review->indicator,
            ]);
        }

        foreach (DB::table('student_status_logs')->where('changed_at', '>=', $since)->whereNotNull('changed_by')->get() as $log) {
            $this->add('student.status.changed', $log->changed_by, $student, $log->student_id, $log->changed_at, $log->id, [
                'to' => LifecycleStatus::tryFrom($log->to_status)?->label() ?? $log->to_status,
            ]);
        }

        foreach (DB::table('interview_sessions')->where('conducted_on', '>=', $since)->get() as $interview) {
            $this->add('interview.recorded', $interview->interviewer_id, $student, $interview->student_id, $interview->conducted_on, $interview->id, [
                'date' => substr($interview->conducted_on, 0, 10), 'score' => (float) $interview->total_score,
            ]);
        }

        foreach (DB::table('selection_stage_results')
            ->join('selection_participations', 'selection_participations.id', '=', 'selection_stage_results.selection_participation_id')
            ->join('recruitment_rounds', 'recruitment_rounds.id', '=', 'selection_participations.recruitment_round_id')
            ->where('held_on', '>=', $since)
            ->get(['selection_stage_results.*', 'selection_participations.student_id', 'recruitment_rounds.name as round']) as $result) {
            $this->add('selection.stage_recorded', $result->recorded_by, $student, $result->student_id, $result->held_on, $result->id, [
                'round' => $result->round,
                'stage' => SelectionStage::tryFrom($result->stage)?->label() ?? $result->stage,
                'result' => SelectionTracker::RESULTS[$result->result] ?? $result->result,
                'score' => $result->score === null ? null : (float) $result->score,
            ]);
        }

        foreach (DB::table('medical_checks')->where('checked_on', '>=', $since)->get() as $check) {
            $this->add('student.medical.recorded', $check->recorded_by, $student, $check->student_id, $check->checked_on, $check->id, [
                'type' => $check->type, 'result' => $check->result,
            ]);
        }

        foreach (DB::table('journey_milestones')->where('occurred_on', '>=', $since)->get() as $milestone) {
            $this->add('journey.milestone_recorded', $milestone->recorded_by, $student, $milestone->student_id, $milestone->occurred_on, $milestone->id, [
                'type' => MilestoneType::tryFrom($milestone->type)?->label() ?? $milestone->type,
            ]);
        }

        foreach (DB::table('student_documents')->whereNotNull('verified_at')->where('verified_at', '>=', $since)->get() as $document) {
            $this->add('student.document.updated', $document->verified_by, $student, $document->student_id, $document->verified_at, $document->id, [
                'type' => $document->document_type, 'status' => $document->status,
            ]);
        }

        foreach (DB::table('exam_attempts')->join('exams', 'exams.id', '=', 'exam_attempts.exam_id')
            ->where('exam_attempts.mode', 'kertas')->whereNotNull('exam_attempts.entered_by')->where('exam_attempts.submitted_at', '>=', $since)
            ->get(['exam_attempts.*', 'exams.title']) as $attempt) {
            $this->add('exam.paper_scored', $attempt->entered_by, $student, $attempt->student_id, $attempt->submitted_at, $attempt->id, [
                'exam' => $attempt->title, 'score' => (float) $attempt->score_raw.' / '.(float) $attempt->score_max,
            ]);
        }

        $reports = DB::table('report_cards')->whereNotNull('finalized_at')->where('finalized_at', '>=', $since)->get();
        $reportType = (new ReportCard)->getMorphClass();

        foreach ($reports as $report) {
            $this->add('report_card.finalized', $report->finalized_by, $reportType, $report->id, $report->finalized_at, $report->id);

            if ($report->sent_at) {
                $this->add('report_card.sent', $report->finalized_by, $reportType, $report->id, $report->sent_at, $report->id + 1);
            }

            if ($report->viewed_at) {
                $this->add('report_card.guardian_viewed', null, $reportType, $report->id, $report->viewed_at, $report->id + 2, ip: '114.124.'.($report->id % 200).'.'.($report->id * 7 % 250));
            }
        }

        $this->profileViews($student);

        foreach (array_chunk($this->rows, 200) as $chunk) {
            DB::table('audit_logs')->insert($chunk);
        }
    }

    /**
     * Staff opening student profiles on school days, so the "akses data"
     * filter is not empty in the demo.
     */
    private function profileViews(string $student): void
    {
        $staff = User::query()->whereIn('role', [UserRole::Pimpinan, UserRole::Admin, UserRole::Guru, UserRole::PembimbingAsrama])->pluck('id')->all();
        $students = Student::query()->whereIn('lifecycle_status', [LifecycleStatus::Aktif, LifecycleStatus::Direkomendasikan, LifecycleStatus::Seleksi])->pluck('id')->all();

        if ($staff === [] || $students === []) {
            return;
        }

        for ($day = 1; $day <= 21; $day++) {
            $date = today()->subDays($day);

            if ($date->isWeekend()) {
                continue;
            }

            for ($i = 0; $i < 3; $i++) {
                $seed = $day * 7 + $i * 13;
                $this->add('student.viewed', $staff[$seed % count($staff)], $student, $students[($seed * 5) % count($students)], $date, $seed);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function add(string $action, ?int $userId, string $type, int $subjectId, CarbonInterface|string $at, int $salt, array $properties = [], ?string $ip = null): void
    {
        if ($userId === null && $action !== 'report_card.guardian_viewed') {
            return;
        }

        $at = CarbonImmutable::parse($at);

        if ($at->format('H:i') === '00:00') {
            $at = $at->setTime(7, 0)->addMinutes(($salt * 37 + strlen($action) * 11) % 600);
        }

        if ($at->isFuture()) {
            $at = now()->subMinutes(($salt % 50) + 5)->toImmutable();
        }

        $this->rows[] = [
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $subjectId,
            'properties' => $properties === [] ? null : json_encode(array_filter($properties, fn ($value) => $value !== null)),
            'ip_address' => $ip ?? '192.168.10.'.(10 + ($userId ?? 0)),
            'user_agent' => self::AGENT,
            'created_at' => $at,
        ];
    }
}
