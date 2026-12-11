<?php

namespace Tests\Feature;

use App\Enums\LifecycleStatus;
use App\Enums\SelectionStage;
use App\Http\Controllers\ReportCardController;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\DisciplineRule;
use App\Models\JourneyMilestone;
use App\Models\LanguageCertificate;
use App\Models\ReadinessReview;
use App\Models\RecruitmentRound;
use App\Models\ReportCard;
use App\Models\SelectionParticipation;
use App\Models\Student;
use App\Models\User;
use App\Support\ProgramContext;
use App\Support\Readiness\ReadinessIndicator;
use App\Support\Students\Lifecycle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Fase 1D over the demo data: monthly report cards from draft to the
 * guardian's link, readiness decisions, the eight selection stages with the
 * batch funnel, and the journey after selection.
 */
class ReportSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function classroom(string $name): Classroom
    {
        return Classroom::query()->where('name', $name)->firstOrFail();
    }

    private function lastMonth(): string
    {
        return CarbonImmutable::today()->subMonthNoOverflow()->format('Y-m');
    }

    /**
     * @return array<string, mixed>
     */
    private function props(TestResponse $response): array
    {
        return $response->viewData('page')['props'];
    }

    public function test_a_class_report_is_finalized_and_opened_by_the_guardian_without_login(): void
    {
        $classroom = $this->classroom('140-A');
        $period = $this->lastMonth();
        $teacher = $this->user('guru2');

        // Drafts for everyone enrolled that month.
        $this->actingAs($teacher)
            ->post(route('report-cards.generate'), ['classroom_id' => $classroom->id, 'period' => $period])
            ->assertRedirect(route('report-cards.index', ['kelas' => $classroom->id, 'bulan' => $period]));

        $cards = ReportCard::query()->where('classroom_id', $classroom->id)->get();
        $this->assertCount($classroom->enrollments()->count(), $cards);
        $this->assertTrue($cards->every(fn (ReportCard $card) => $card->status === 'draf' && $card->data === null));

        // Running it again creates nothing new.
        $this->post(route('report-cards.generate'), ['classroom_id' => $classroom->id, 'period' => $period]);
        $this->assertSame($cards->count(), ReportCard::query()->where('classroom_id', $classroom->id)->count());

        // The draft is built live from the data of that month.
        $card = $cards->sortBy('id')->first();
        $this->get(route('report-cards.show', $card))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('report-cards/show')
                ->where('report.periodLabel', CarbonImmutable::createFromFormat('!Y-m', $period)->translatedFormat('F Y'))
                ->where('report.student.classroom', '140-A')
                ->where('report.attendance.target', 85)
                ->has('report.fitness', 5)
                ->where('can.write', true)
                ->where('can.finalize', false)
                ->where('share', null));

        // Teachers write the note and the target for every student but one.
        foreach ($cards->slice(1) as $other) {
            $this->put(route('report-cards.update', $other), [
                'teacher_note' => 'Rajin dan teliti.',
                'next_target' => 'Lari pagi tiga kali seminggu.',
            ])->assertRedirect(route('report-cards.show', $other));
        }

        // Only the head finalizes.
        $this->post(route('report-cards.finalize-class'), ['classroom_id' => $classroom->id, 'period' => $period])->assertForbidden();

        $head = $this->user('pimpinan');
        $this->actingAs($head)
            ->post(route('report-cards.finalize-class'), ['classroom_id' => $classroom->id, 'period' => $period])
            ->assertInertiaFlash('toast.type', 'warning');

        $this->assertSame($cards->count() - 1, ReportCard::query()->where('classroom_id', $classroom->id)->where('status', 'final')->count());
        $this->assertSame('draf', $card->fresh()->status);

        // A single card can't be finalized without the note.
        $this->post(route('report-cards.finalize', $card))->assertSessionHasErrors('teacher_note');

        // The content is frozen: a record added afterwards doesn't change it.
        $final = $cards->slice(1)->first()->fresh();
        $this->assertSame($head->id, $final->finalized_by);
        $frozenEnd = $final->data['discipline']['end'];
        $final->student->disciplineRecords()->create([
            'discipline_rule_id' => DisciplineRule::query()->where('points', '<', 0)->value('id'),
            'points' => -5,
            'occurred_on' => CarbonImmutable::createFromFormat('!Y-m', $period)->addDays(10)->toDateString(),
            'recorded_by' => $teacher->id,
        ]);

        $response = $this->get(route('report-cards.show', $final))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.discipline.end', $frozenEnd)
                ->where('can.reopen', true)
                ->where('share.phone', fn ($phone) => $phone !== null));

        $share = $this->props($response)['share'];
        $this->assertStringStartsWith('https://wa.me/62', $share['whatsapp']);
        $this->assertStringContainsString(rawurlencode($share['url']), $share['whatsapp']);

        // Opening WhatsApp marks it as sent.
        $this->post(route('report-cards.sent', $final))->assertRedirect();
        $this->assertSame('terkirim', $final->fresh()->status);
        $this->assertNotNull($final->fresh()->sent_at);

        // The guardian opens the signed link without logging in.
        $this->app['auth']->forgetGuards();
        $this->get($share['url'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('report-cards/print')
                ->where('guardian', true)
                ->where('report.student.nis', $final->student->nis)
                ->where('report.discipline.end', $frozenEnd));

        $this->assertNotNull($final->fresh()->viewed_at);
        $this->assertTrue(AuditLog::query()->where('action', 'report_card.guardian_viewed')->where('subject_id', $final->id)->exists());

        // A tampered or an unsigned link is refused; so is an expired one.
        $this->get(str_replace("rapor-wali/{$final->id}", "rapor-wali/{$card->id}", $share['url']))->assertForbidden();
        $this->get(route('report-cards.guardian', $final))->assertForbidden();
        $this->travel((int) config('lms.report_link_days') + 1)->days();
        $this->get($share['url'])->assertForbidden();
    }

    public function test_reopened_report_hides_from_the_guardian_until_finalized_again(): void
    {
        $card = ReportCard::query()->where('status', 'terkirim')->firstOrFail();
        $head = $this->user('pimpinan');

        $response = $this->actingAs($head)->get(route('report-cards.show', $card));
        $url = $this->props($response)['share']['url'];

        $this->post(route('report-cards.reopen', $card))->assertRedirect();
        $this->assertSame('draf', $card->fresh()->status);
        $this->assertNull($card->fresh()->data);

        $this->app['auth']->forgetGuards();
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('report', null));
    }

    public function test_students_see_only_their_own_final_reports(): void
    {
        $final = ReportCard::query()->where('status', '!=', 'draf')->with('student.user')->firstOrFail();
        $draft = ReportCard::query()->where('status', 'draf')->with('student.user')->firstOrFail();

        $this->actingAs($final->student->user)
            ->get(route('report-cards.index'))
            ->assertInertia(fn (Assert $page) => $page->component('report-cards/student')->has('reports', 1));
        $this->get(route('report-cards.show', $final))->assertOk()->assertInertia(fn (Assert $page) => $page->where('nav', null)->where('can.write', false));
        $this->get(route('report-cards.show', $draft))->assertForbidden();
        $this->put(route('report-cards.update', $final), ['teacher_note' => 'x'])->assertForbidden();

        $this->actingAs($draft->student->user)->get(route('report-cards.show', $draft))->assertForbidden();
    }

    public function test_readiness_indicator_follows_the_rule_set_and_the_decision_is_kept(): void
    {
        $student = Student::query()->where('nis', '1380001')->firstOrFail();
        $readiness = ReadinessIndicator::forStudent($student);
        $this->assertCount(8, $readiness['items']);
        $this->assertContains($readiness['overall'], ['hijau', 'kuning', 'merah']);

        // Thresholds come from the rule set (K-023): no threshold, no verdict.
        $ruleSet = ProgramContext::ruleSet();
        $rules = $ruleSet->rules;
        unset($rules['math']['min_correct'], $rules['readiness']['required_documents']);
        $ruleSet->update(['rules' => $rules]);
        Once::flush();

        $items = collect(ReadinessIndicator::forStudent($student)['items'])->keyBy('key');
        $this->assertSame('none', $items['simulasi_matematika']['status']);
        $this->assertSame('none', $items['dokumen']['status']);

        $candidate = Student::query()->where('lifecycle_status', LifecycleStatus::Aktif->value)
            ->whereHas('enrollments', fn ($query) => $query->whereHas('classroom', fn ($q) => $q->where('name', '139-A'))->where('status', 'aktif'))
            ->firstOrFail();

        // Admin may look but not decide; a reason is required.
        $this->actingAs($this->user('admin'))->get(route('readiness.show', $candidate))->assertOk()->assertInertia(fn (Assert $page) => $page->where('can.decide', false));
        $this->post(route('readiness.store', $candidate), ['decision' => 'direkomendasikan', 'reason' => 'Siap.'])->assertForbidden();

        $teacher = $this->user('guru2');
        $this->actingAs($teacher)->post(route('readiness.store', $candidate), ['decision' => 'direkomendasikan'])->assertSessionHasErrors('reason');

        $this->post(route('readiness.store', $candidate), ['decision' => 'direkomendasikan', 'reason' => 'Tryout dan simulasi stabil.'])
            ->assertRedirect(route('readiness.show', $candidate));

        $review = ReadinessReview::query()->where('student_id', $candidate->id)->latest('id')->firstOrFail();
        $this->assertSame($teacher->id, $review->reviewed_by);
        $this->assertCount(8, $review->indicator_snapshot);
        $this->assertArrayHasKey('status', $review->indicator_snapshot['kehadiran']);
        $this->assertSame(LifecycleStatus::Direkomendasikan, $candidate->fresh()->lifecycle_status);
        $this->assertTrue($candidate->statusLogs()->where('to_status', 'direkomendasikan')->where('changed_by', $teacher->id)->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'readiness.decided')->where('subject_id', $candidate->id)->exists());

        // Withdrawing the recommendation sends the student back to class.
        $this->post(route('readiness.store', $candidate), ['decision' => 'belum_siap', 'reason' => 'Lari turun dua minggu terakhir.']);
        $this->assertSame(LifecycleStatus::Aktif, $candidate->fresh()->lifecycle_status);

        $this->get(route('readiness.index', ['kelas' => $this->classroom('139-A')->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('readiness/index')
                ->where('counts.total', fn ($total) => $total > 0)
                ->has('rows.0.items', 8));
    }

    public function test_student_sees_own_readiness_only(): void
    {
        $student = Student::query()->where('nis', '1390001')->with('user')->firstOrFail();
        $other = Student::query()->where('nis', '1390002')->firstOrFail();

        $this->actingAs($student->user)->get(route('readiness.index'))->assertRedirect(route('readiness.show', $student));
        $this->get(route('readiness.show', $student))->assertOk()->assertInertia(fn (Assert $page) => $page->where('can.decide', false));
        $this->get(route('readiness.show', $other))->assertForbidden();
        $this->post(route('readiness.store', $student), ['decision' => 'direkomendasikan', 'reason' => 'Saya siap.'])->assertForbidden();
    }

    public function test_selection_stages_move_students_and_the_funnel_counts_them(): void
    {
        $admin = $this->user('admin');
        $candidates = Student::query()
            ->where('lifecycle_status', LifecycleStatus::Direkomendasikan->value)
            ->whereDoesntHave('selectionParticipations', fn ($query) => $query->whereIn('status', ['terdaftar', 'berjalan']))
            ->orderBy('id')
            ->take(2)
            ->get();
        $this->assertCount(2, $candidates);
        [$failing, $passing] = $candidates->all();

        // Teachers only look.
        $this->actingAs($this->user('guru1'))->post(route('selection.store'), ['name' => 'X', 'status' => 'dibuka'])->assertForbidden();

        $this->actingAs($admin)->post(route('selection.store'), [
            'name' => 'Seleksi IM Japan — Uji',
            'location' => 'Kendal',
            'test_starts_on' => now()->toDateString(),
            'rule_set_id' => ProgramContext::ruleSet()->id,
            'status' => 'berjalan',
        ]);
        $round = RecruitmentRound::query()->where('name', 'Seleksi IM Japan — Uji')->firstOrFail();

        // Only recommended students can be registered.
        $notReady = Student::query()->where('lifecycle_status', LifecycleStatus::Aktif->value)->value('id');
        $this->post(route('selection.register', $round), ['student_ids' => [$notReady]])->assertSessionHasErrors('student_ids.0');

        $this->post(route('selection.register', $round), ['student_ids' => $candidates->pluck('id')->all()])->assertRedirect();
        $this->assertSame(LifecycleStatus::Seleksi, $failing->fresh()->lifecycle_status);

        $participations = SelectionParticipation::query()->where('recruitment_round_id', $round->id)->get()->keyBy('student_id');
        $results = fn (array $byStudent) => collect($byStudent)->map(fn (array $row, int $studentId) => [
            'participation_id' => $participations[$studentId]->id,
            ...$row,
        ])->values()->all();

        $this->put(route('selection.stage', [$round, SelectionStage::Administrasi]), [
            'held_on' => now()->toDateString(),
            'results' => $results([$failing->id => ['result' => 'lolos'], $passing->id => ['result' => 'lolos']]),
        ])->assertInertiaFlash('toast.message', 'Hasil Administrasi: 2 lolos, 0 gugur, 0 menunggu.');
        $this->assertSame('berjalan', $participations[$failing->id]->fresh()->status);

        // Failing math ends the selection and sends the student back to class.
        $this->put(route('selection.stage', [$round, SelectionStage::Matematika]), [
            'held_on' => now()->toDateString(),
            'results' => $results([$failing->id => ['result' => 'gugur', 'score' => 31], $passing->id => ['result' => 'lolos', 'score' => 42]]),
        ]);

        $failed = $participations[$failing->id]->fresh();
        $this->assertSame('gugur', $failed->status);
        $this->assertSame(SelectionStage::Matematika, $failed->failed_stage);
        $this->assertSame(LifecycleStatus::Aktif, $failing->fresh()->lifecycle_status);

        // A failed participant is skipped in later stages.
        $this->put(route('selection.stage', [$round, SelectionStage::PemeriksaanFisik]), [
            'held_on' => now()->toDateString(),
            'results' => $results([$failing->id => ['result' => 'lolos'], $passing->id => ['result' => 'lolos']]),
        ]);
        $this->assertSame(2, $failed->stageResults()->count());

        foreach (array_slice(SelectionStage::cases(), 3) as $stage) {
            $this->put(route('selection.stage', [$round, $stage]), [
                'held_on' => now()->toDateString(),
                'results' => $results([$passing->id => ['result' => 'lolos']]),
            ]);
        }

        $this->assertSame('lolos', $participations[$passing->id]->fresh()->status);
        $this->assertSame(LifecycleStatus::LolosSeleksi, $passing->fresh()->lifecycle_status);

        $this->get(route('selection.show', $round))
            ->assertInertia(fn (Assert $page) => $page
                ->component('selection/show')
                ->where('round.counts.passed', 1)
                ->where('round.counts.failed', 1)
                ->has('participants', 2));
    }

    public function test_head_sees_the_funnel_of_batch_137_on_one_page(): void
    {
        $batch = Batch::query()->where('number', 137)->firstOrFail();
        $ids = $batch->enrollments()->pluck('student_id')->unique();

        $response = $this->actingAs($this->user('pimpinan'))
            ->get(route('selection.index', ['angkatan' => $batch->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('selection/index')
                ->where('funnel.batch', 'Angkatan 137')
                ->has('funnel.steps', 13));

        $steps = collect($this->props($response)['funnel']['steps'])->keyBy('key');

        $this->assertSame($ids->count(), $steps['angkatan']['total']);
        $this->assertSame(
            ReadinessReview::query()->whereIn('student_id', $ids)->where('decision', 'direkomendasikan')->distinct()->count('student_id'),
            $steps['direkomendasikan']['total'],
        );
        $this->assertSame(
            SelectionParticipation::query()->whereIn('student_id', $ids)->where('status', 'lolos')->distinct()->count('student_id'),
            $steps['lolos']['total'],
        );
        $this->assertGreaterThan(0, $steps['lolos']['total']);
        $this->assertSame(
            JourneyMilestone::query()->whereIn('student_id', $ids)->where('type', 'berangkat')->distinct()->count('student_id'),
            $steps['berangkat']['total'],
        );

        // Eight stages, each with passed and failed counts.
        foreach (SelectionStage::cases() as $stage) {
            $this->assertArrayHasKey('tahap_'.$stage->value, $steps->all());
        }

        $this->assertSame(1, $steps['tahap_matematika']['failed']);
        $this->assertGreaterThanOrEqual($steps['tahap_paspor']['total'], $steps['tahap_administrasi']['total']);
    }

    public function test_journey_milestones_move_the_student_forward(): void
    {
        $student = Student::query()->where('lifecycle_status', LifecycleStatus::PelatihanPemerintah->value)->firstOrFail();
        $admin = $this->user('admin');

        $this->actingAs($this->user('guru1'))->get(route('journey.show', $student))->assertOk()->assertInertia(fn (Assert $page) => $page->where('options', null));
        $this->post(route('journey.milestones.store', $student), ['type' => 'berangkat', 'occurred_on' => now()->toDateString()])->assertForbidden();

        $this->actingAs($admin)->post(route('journey.milestones.store', $student), [
            'type' => 'berangkat',
            'occurred_on' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame(LifecycleStatus::Berangkat, $student->fresh()->lifecycle_status);

        // Milestones are things that happened: no dates ahead.
        $this->post(route('journey.milestones.store', $student), [
            'type' => 'tiba_di_jepang',
            'occurred_on' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('occurred_on');
        $this->assertSame(LifecycleStatus::Berangkat, $student->fresh()->lifecycle_status);

        $this->post(route('journey.milestones.store', $student), [
            'type' => 'tiba_di_jepang',
            'occurred_on' => now()->toDateString(),
            'perusahaan' => 'Perusahaan contoh',
            'prefektur' => 'Aichi',
            'sektor' => 'Manufaktur',
        ]);
        $this->assertSame(LifecycleStatus::DiJepang, $student->fresh()->lifecycle_status);

        // An older milestone recorded late never moves the student back.
        $this->post(route('journey.milestones.store', $student), ['type' => 'tahap_2', 'occurred_on' => now()->subMonths(2)->toDateString()]);
        $this->assertSame(LifecycleStatus::DiJepang, $student->fresh()->lifecycle_status);

        $this->post(route('journey.certificates.store', $student), ['test' => 'jft_basic', 'level' => 'A2', 'score' => 210, 'test_date' => now()->toDateString()])
            ->assertInertiaFlash('toast.message', 'Sertifikat JFT-Basic A2 ditambahkan.');

        $this->get(route('journey.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('journey/index')
                ->where('rows', fn ($rows) => collect($rows)->contains(fn ($row) => $row['id'] === $student->id
                    && $row['placement'][1]['value'] === 'Aichi'
                    && in_array('JFT-Basic A2', $row['certificates'], true))));

        $this->get(route('journey.index', ['tab' => 'alumni']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows', Student::query()->where('lifecycle_status', LifecycleStatus::Alumni->value)->count())
                ->where('rows.0.status', 'alumni'));
    }

    public function test_dashboard_funnel_uses_the_same_counts(): void
    {
        $this->actingAs($this->user('pimpinan'))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('funnel.batch', 'Angkatan 137')
                ->has('funnel.steps', 5)
                ->where('funnel.steps.4.key', 'berangkat'));
    }

    public function test_demo_journey_has_no_dates_ahead_of_today(): void
    {
        $this->assertSame(0, JourneyMilestone::query()->whereDate('occurred_on', '>', today())->count());
        $this->assertSame(0, LanguageCertificate::query()->whereDate('test_date', '>', today())->count());
    }

    public function test_phone_numbers_become_whatsapp_numbers(): void
    {
        $this->assertSame('6281234567890', ReportCardController::waNumber('0812-3456-7890'));
        $this->assertSame('6281234567890', ReportCardController::waNumber('+62 812 3456 7890'));
        $this->assertSame('6281234567890', ReportCardController::waNumber('81234567890'));
        $this->assertNull(ReportCardController::waNumber(null));
    }

    public function test_lifecycle_only_moves_forward(): void
    {
        $student = Student::query()->where('lifecycle_status', LifecycleStatus::DiJepang->value)->firstOrFail();

        $this->assertFalse(Lifecycle::forward($student, LifecycleStatus::Berangkat, 'mundur'));
        $this->assertTrue(Lifecycle::forward($student, LifecycleStatus::Alumni, 'pulang'));
        $this->assertSame(LifecycleStatus::Alumni, $student->fresh()->lifecycle_status);
    }
}
