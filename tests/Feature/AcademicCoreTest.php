<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\CurriculumUnit;
use App\Models\Program;
use App\Models\ScheduleTemplate;
use App\Models\Student;
use App\Models\User;
use App\Support\Students\SpreadsheetReader;
use Carbon\CarbonImmutable;
use Database\Seeders\CurriculumSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ZipArchive;

/**
 * Fase 1A on a clean install (reference data + staff + curriculum, no demo
 * students): the admin sets up a batch from scratch, teachers take
 * attendance, students are added by form and by import.
 */
class AcademicCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([ReferenceDataSeeder::class, StaffSeeder::class, CurriculumSeeder::class]);
        // A Wednesday, so a two-week range has a predictable set of class days.
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:00'));
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function createBatchWithClass(bool $generate = true): Classroom
    {
        $admin = $this->user('admin');
        $program = Program::query()->where('code', 'IM_JAPAN')->firstOrFail();

        $this->actingAs($admin)->post(route('batches.store'), [
            'program_id' => $program->id,
            'number' => 150,
            'starts_on' => '2026-12-08',
            'status' => 'berjalan',
        ])->assertRedirect();

        $batch = Batch::query()->where('number', 150)->firstOrFail();

        $this->actingAs($admin)->post(route('classrooms.store', $batch), [
            'name' => '150-A',
            'shift' => 'penuh',
            'homeroom_teacher_id' => $this->user('guru1')->id,
            'schedule_template_id' => ScheduleTemplate::query()->where('is_default', true)->value('id'),
            'capacity' => 25,
            'generate_sessions' => $generate ? '1' : null,
        ])->assertRedirect();

        return Classroom::query()->where('name', '150-A')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function studentPayload(Batch $batch, ?Classroom $classroom, array $overrides = []): array
    {
        return [
            'full_name' => 'Rudi Hartono',
            'gender' => 'L',
            'birth_place' => 'Magelang',
            'birth_date' => '2005-04-01',
            'education_level' => 'SMK_TEKNIS',
            'target_level' => 'JFT_A1',
            'batch_id' => $batch->id,
            'classroom_id' => $classroom?->id,
            'guardian_name' => 'Hartono',
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '081234567890',
            'lives_in_dorm' => '1',
            ...$overrides,
        ];
    }

    public function test_admin_creates_batch_and_class_and_two_weeks_of_sessions_appear(): void
    {
        $classroom = $this->createBatchWithClass();
        $batch = $classroom->batch;

        // End date defaults to start + 17 weeks - 1 day (program duration).
        $this->assertSame('2027-04-05', $batch->planned_end_on->toDateString());

        // 9–22 Dec: class days Tue/Wed/Thu/Sat (3 slots) + Friday FMD (3 slots).
        $sessions = ClassSession::query()->where('classroom_id', $classroom->id)->get();
        $classDays = $sessions->pluck('session_date')->map->toDateString()->unique();

        $this->assertSame(8 * 3 + 2 * 3, $sessions->count());
        $this->assertSame(10, $classDays->count());
        $this->assertTrue($sessions->every(fn (ClassSession $session) => $session->teacher_id === $this->user('guru1')->id));
        $this->assertFalse($classDays->contains('2026-12-14'), 'Monday is a day off');

        // Dorm study (jisshujikan) is shared: one session per class day, no classroom.
        $this->assertSame(8, ClassSession::query()->whereNull('classroom_id')->where('audience', 'asrama')->count());

        // Generating again creates nothing new.
        $this->actingAs($this->user('admin'))->post(route('schedule.generate'), [
            'classroom_ids' => [$classroom->id],
            'from' => '2026-12-09',
            'until' => '2026-12-22',
        ])->assertRedirect();

        $this->assertSame(30, ClassSession::query()->where('classroom_id', $classroom->id)->count());

        $this->actingAs($this->user('guru1'))
            ->get(route('batches.show', $batch))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('batches/show')
                ->where('classrooms.0.sessionsUpcoming', 30)
                ->where('canManage', false));
    }

    public function test_sessions_never_fall_outside_the_batch_period(): void
    {
        $classroom = $this->createBatchWithClass(generate: false);

        $this->actingAs($this->user('admin'))->post(route('schedule.generate'), [
            'classroom_ids' => [$classroom->id],
            'from' => '2026-12-01',
            'until' => '2026-12-12',
        ])->assertRedirect();

        $first = ClassSession::query()->where('classroom_id', $classroom->id)->min('session_date');
        $this->assertSame('2026-12-08', substr((string) $first, 0, 10));
    }

    public function test_cancelled_day_stays_cancelled_after_regenerating(): void
    {
        $classroom = $this->createBatchWithClass();
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('sessions.cancel-day'), [
            'target' => (string) $classroom->id,
            'date' => '2026-12-10',
            'cancel' => '1',
            'reason' => 'Libur lokal',
        ])->assertRedirect();

        $this->assertSame(3, ClassSession::query()->where('classroom_id', $classroom->id)->whereDate('session_date', '2026-12-10')->where('status', 'batal')->count());

        $this->actingAs($admin)->post(route('schedule.generate'), [
            'classroom_ids' => [$classroom->id],
            'from' => '2026-12-09',
            'until' => '2026-12-22',
        ]);

        $this->assertSame(3, ClassSession::query()->where('classroom_id', $classroom->id)->whereDate('session_date', '2026-12-10')->count());
    }

    public function test_template_slots_cannot_overlap_and_templates_can_be_copied(): void
    {
        $admin = $this->user('admin');
        $template = ScheduleTemplate::query()->where('is_default', true)->firstOrFail();

        $this->actingAs($admin)->post(route('schedule-slots.store', $template), [
            'day_of_week' => ['2'],
            'starts_at' => '09:00',
            'ends_at' => '09:30',
            'session_type' => 'bahasa',
            'audience' => 'kelas',
        ])->assertSessionHasErrors('starts_at');

        $this->actingAs($admin)->post(route('schedule-slots.store', $template), [
            'day_of_week' => ['1', '7'],
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'session_type' => 'tryout',
            'audience' => 'kelas',
            'is_tentative' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $template->slots()->where('session_type', 'tryout')->where('is_tentative', true)->count());

        $this->actingAs($admin)->post(route('schedule-templates.duplicate', $template))->assertRedirect();

        $copy = ScheduleTemplate::query()->where('name', 'like', 'Salinan%')->firstOrFail();
        $this->assertFalse($copy->is_default);
        $this->assertSame($template->slots()->count(), $copy->slots()->count());

        $this->actingAs($admin)->get(route('schedule-templates.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('schedule/templates')->has('templates', 2));

        $this->actingAs($this->user('guru1'))->get(route('schedule-templates.index'))->assertForbidden();
    }

    public function test_teacher_marks_a_class_and_the_chapter_taught(): void
    {
        $classroom = $this->createBatchWithClass();
        $batch = $classroom->batch;

        foreach (['Ani', 'Budi', 'Citra'] as $index => $name) {
            $this->actingAs($this->user('admin'))->post(route('students.store'), $this->studentPayload($batch, $classroom, [
                'full_name' => $name.' Contoh',
                'birth_date' => '2004-01-0'.($index + 1),
            ]))->assertRedirect();
        }

        $session = ClassSession::query()->where('classroom_id', $classroom->id)->whereDate('session_date', '2026-12-09')->orderBy('starts_at')->firstOrFail();
        $students = Student::query()->orderBy('full_name')->get();
        $unit = CurriculumUnit::query()->where('code', 'BAB-01')->firstOrFail();
        $guru = $this->user('guru1');

        $this->actingAs($guru)->get(route('attendance.edit', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('attendance/edit')->has('students', 3));

        $this->actingAs($guru)->put(route('attendance.update', $session), [
            'attendance' => [
                $students[0]->id => 'hadir',
                $students[1]->id => 'terlambat',
                $students[2]->id => 'sakit',
            ],
            'notes' => [$students[2]->id => 'Demam'],
            'curriculum_unit_id' => $unit->id,
            'topic' => 'Perkenalan diri',
        ])->assertRedirect(route('attendance.index', ['tanggal' => '2026-12-09']));

        $session->refresh();
        $this->assertSame('selesai', $session->status);
        $this->assertSame($unit->id, $session->curriculum_unit_id);
        $this->assertSame('Demam', Attendance::query()->where('student_id', $students[2]->id)->value('note'));

        // Somebody outside the class cannot be marked on this session.
        $outsider = Student::query()->create(['nis' => '9990001', 'full_name' => 'Luar', 'gender' => 'L', 'education_level' => 'SMA', 'lifecycle_status' => 'aktif']);
        $this->actingAs($guru)->put(route('attendance.update', $session), [
            'attendance' => [$outsider->id => 'hadir'],
        ])->assertStatus(422);

        // Recap: 2 of 3 present, 2 hours of study for each present student.
        $this->actingAs($guru)->get(route('attendance.recap', ['kelas' => $classroom->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('attendance/recap')
                ->where('stats.held', 1)
                ->where('rows.0.name', 'Ani Contoh')
                ->where('rows.0.hours', 2)
                ->where('rows.2.sakit', 1));

        $csv = $this->actingAs($guru)->get(route('attendance.recap', ['kelas' => $classroom->id, 'format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('Ani Contoh', $csv->streamedContent());

        // Chapter progress shows up on the curriculum page.
        $this->actingAs($guru)->get(route('curriculum.index', ['kelas' => $classroom->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('progress.0.taughtCount', 1)
                ->where('progress.0.lastUnit', $unit->title)
                ->where('canEdit', false));

        // Teachers do not take dorm attendance; dorm supervisors do.
        $dorm = ClassSession::query()->whereNull('classroom_id')->firstOrFail();
        $this->actingAs($guru)->get(route('attendance.edit', $dorm))->assertForbidden();
        $this->actingAs($this->user('asrama'))->get(route('attendance.edit', $dorm))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('students', 3));
    }

    public function test_student_form_creates_account_and_minor_waits_for_guardian_consent(): void
    {
        $classroom = $this->createBatchWithClass(generate: false);
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('students.store'), $this->studentPayload($classroom->batch, $classroom))
            ->assertRedirect()
            ->assertSessionHas('inertia.flash_data.credentials');

        $adult = Student::query()->where('full_name', 'Rudi Hartono')->firstOrFail();
        $this->assertSame('1500001', $adult->nis);
        $this->assertTrue($adult->user->is_active);
        $this->assertSame('1500001', $adult->user->username);
        $this->assertSame(11, $adult->documents()->count());
        $this->assertSame($classroom->id, $adult->currentEnrollment->classroom_id);
        $this->assertSame('ayah', $adult->guardians()->value('relationship'));

        $this->actingAs($admin)->post(route('students.store'), $this->studentPayload($classroom->batch, $classroom, [
            'full_name' => 'Sari Muda',
            'gender' => 'P',
            'birth_date' => '2009-06-01',
        ]))->assertRedirect();

        $minor = Student::query()->where('full_name', 'Sari Muda')->firstOrFail();
        $this->assertSame('1500002', $minor->nis);
        $this->assertFalse($minor->user->is_active, 'Under 18: inactive until guardian consent (K-042)');

        $this->actingAs($admin)->post(route('consents.store', $minor), [
            'type' => 'persetujuan_wali_minor',
            'granted_by_name' => 'Hartono',
            'granted_by_relationship' => 'ayah',
            'granted_at' => '2026-12-09',
        ])->assertRedirect();

        $this->assertTrue($minor->user->fresh()->is_active);

        $consent = $minor->consents()->firstOrFail();
        $this->actingAs($admin)->post(route('consents.revoke', $consent))->assertRedirect();
        $this->assertFalse($minor->user->fresh()->is_active);

        // Teachers can view but not create students.
        $this->actingAs($this->user('guru1'))->get(route('students.create'))->assertForbidden();
        $this->actingAs($this->user('guru1'))->post(route('students.store'), $this->studentPayload($classroom->batch, $classroom))->assertForbidden();
    }

    public function test_status_change_is_logged_and_leaving_closes_the_enrollment(): void
    {
        $classroom = $this->createBatchWithClass(generate: false);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('students.store'), $this->studentPayload($classroom->batch, $classroom));
        $student = Student::query()->firstOrFail();

        $this->actingAs($admin)->post(route('students.status', $student), [
            'to_status' => 'berhenti',
            'reason' => 'Mengundurkan diri, bekerja',
            'changed_at' => '2026-12-09',
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame('berhenti', $student->lifecycle_status->value);
        $this->assertSame('berhenti', $student->enrollments()->value('status'));
        $this->assertSame(2, $student->statusLogs()->count());
        $this->assertTrue(AuditLog::query()->where('action', 'student.status.changed')->exists());
    }

    public function test_documents_are_uploaded_privately_and_downloads_are_audited(): void
    {
        Storage::fake('local');
        $classroom = $this->createBatchWithClass(generate: false);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('students.store'), $this->studentPayload($classroom->batch, $classroom));
        $student = Student::query()->firstOrFail();

        $this->actingAs($admin)->post(route('documents.update', ['student' => $student, 'type' => 'ktp']), [
            'status' => 'terverifikasi',
            'file' => UploadedFile::fake()->create('ktp.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $document = $student->documents()->where('document_type', 'ktp')->firstOrFail();
        $this->assertSame('terverifikasi', $document->status);
        $this->assertSame($admin->id, $document->verified_by);
        Storage::disk('local')->assertExists($document->file_path);

        $this->actingAs($admin)->get(route('documents.download', ['student' => $student, 'type' => 'ktp']))->assertOk();
        $this->assertTrue(AuditLog::query()->where('action', 'student.document.downloaded')->exists());

        $this->actingAs($admin)->post(route('medical.store', $student), [
            'type' => 'pra_mcu',
            'checked_on' => '2026-12-09',
            'result' => 'tindak_lanjut',
            'summary' => 'Periksa gigi ulang',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('documents.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/index')
                ->where('students.0.documents.ktp', 'terverifikasi')
                ->where('summary.medicalFollowUp', 1));

        $this->actingAs($this->user('guru1'))->get(route('documents.download', ['student' => $student, 'type' => 'ktp']))->assertForbidden();
    }

    public function test_csv_import_previews_errors_then_creates_students(): void
    {
        $classroom = $this->createBatchWithClass(generate: false);
        $admin = $this->user('admin');

        $csv = implode("\n", [
            'Nama lengkap*;Jenis kelamin (L/P)*;Tanggal lahir*;Pendidikan*;Nama wali*;Hubungan wali;HP wali;Asrama',
            'Agus Salim;L;14/03/2006;SMK teknik;Salim;ayah;81234567890;ya',
            'Dewi Lestari;Perempuan;2009-08-15;SMA;Sumiyati;ibu;;tidak',
            'Tanpa Tanggal;L;kemarin;SMA;Wali;ayah;;',
            'Joko;L;2005-01-01;SMK;Wali;ayah;;',
            'Agus Salim;L;14/03/2006;SMK teknik;Salim;ayah;;',
        ]);

        $response = $this->actingAs($admin)->post(route('students.import.preview'), [
            'batch_id' => $classroom->batch_id,
            'classroom_id' => $classroom->id,
            'file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv),
        ]);

        $response->assertRedirect();
        $token = str($response->headers->get('Location'))->after('token=')->toString();

        $this->actingAs($admin)->get(route('students.import', ['token' => $token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('students/import')
                ->has('preview.rows', 2)
                ->has('preview.errors', 3)
                ->where('preview.rows.1.isMinor', true));

        $this->actingAs($admin)->post(route('students.import.store', $token))
            ->assertRedirect(route('students.import'))
            ->assertSessionHas('inertia.flash_data.imported');

        $this->assertSame(2, Student::query()->count());
        $agus = Student::query()->where('full_name', 'Agus Salim')->firstOrFail();
        $this->assertSame('2006-03-14', $agus->birth_date->toDateString());
        $this->assertTrue($agus->lives_in_dorm);
        $this->assertSame('081234567890', $agus->guardians()->value('phone'));
        $this->assertFalse(Student::query()->where('full_name', 'Dewi Lestari')->firstOrFail()->user->is_active);

        // The token is single-use.
        $this->actingAs($admin)->post(route('students.import.store', $token))->assertRedirect(route('students.import'));
        $this->assertSame(2, Student::query()->count());
    }

    public function test_xlsx_reader_reads_shared_strings_and_excel_dates(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Siswa" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Nama lengkap</t></si><si><t>Tanggal lahir</t></si><si><r><t>Agus </t></r><r><t>Salim</t></r></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row><row r="2"><c r="A2" t="s"><v>2</v></c><c r="C2"><v>38790</v></c></row></sheetData></worksheet>');
        $zip->close();

        $rows = SpreadsheetReader::read($path, 'xlsx');
        unlink($path);

        $this->assertSame(['Nama lengkap', 'Tanggal lahir'], $rows[0]);
        $this->assertSame(['Agus Salim', '', '38790'], $rows[1]);
        $this->assertSame('2006-03-14', SpreadsheetReader::excelDate(38790));
    }

    public function test_only_management_edits_curriculum_content(): void
    {
        $unit = CurriculumUnit::query()->where('code', 'BAB-01')->firstOrFail();

        $this->actingAs($this->user('admin'))->put(route('curriculum.update', $unit), [
            'title' => 'Bab 1 — Salam & perkenalan',
            'estimated_sessions' => 3,
            'is_selection_critical' => '1',
        ])->assertRedirect();

        $this->actingAs($this->user('admin'))->post(route('curriculum.items.store', $unit), [
            'type' => 'kosakata',
            'term_ja' => '名前',
            'reading' => 'なまえ',
            'meaning_id' => 'nama',
        ])->assertRedirect();

        $this->assertSame('Bab 1 — Salam & perkenalan', $unit->fresh()->title);
        $this->assertTrue($unit->items()->where('term_ja', '名前')->exists());

        $this->actingAs($this->user('guru1'))->put(route('curriculum.update', $unit), ['title' => 'X', 'estimated_sessions' => 1])->assertForbidden();
    }

    public function test_teachers_cannot_manage_batches(): void
    {
        $guru = $this->user('guru1');

        $this->actingAs($guru)->post(route('batches.store'), [])->assertForbidden();
        $this->actingAs($guru)->post(route('schedule.generate'), [])->assertForbidden();
        $this->actingAs($guru)->get(route('batches.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canManage', false));
    }

    public function test_class_of_a_planned_batch_gets_sessions_from_its_start_date(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('batches.store'), [
            'program_id' => Program::query()->where('code', 'IM_JAPAN')->value('id'),
            'number' => 151,
            'starts_on' => '2027-01-05',
            'status' => 'direncanakan',
        ]);

        $batch = Batch::query()->where('number', 151)->firstOrFail();

        $this->actingAs($admin)->post(route('classrooms.store', $batch), [
            'name' => '151-A',
            'shift' => 'penuh',
            'schedule_template_id' => ScheduleTemplate::query()->where('is_default', true)->value('id'),
            'generate_sessions' => '1',
        ])->assertSessionHas('inertia.flash_data.toast.message', fn (string $message) => str_contains($message, '30 sesi kelas dibuat'));

        $dates = ClassSession::query()->whereHas('classroom', fn ($query) => $query->where('name', '151-A'))->pluck('session_date');
        $this->assertSame('2027-01-05', $dates->min()->toDateString());
        $this->assertSame('2027-01-16', $dates->max()->toDateString());
    }

    public function test_temporary_password_hash_is_upgraded_at_first_login(): void
    {
        $classroom = $this->createBatchWithClass(generate: false);
        $this->actingAs($this->user('admin'))->post(route('students.store'), $this->studentPayload($classroom->batch, $classroom));
        auth()->logout();

        $user = User::query()->where('username', '1500001')->firstOrFail();
        // Simulate a hash made with a different cost than the configured one.
        DB::table('users')->where('id', $user->id)->update(['password' => password_hash('rahasia1', PASSWORD_BCRYPT, ['cost' => 5])]);

        $this->post(route('login.store'), ['username' => '1500001', 'password' => 'rahasia1'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertSame((int) config('hashing.bcrypt.rounds'), password_get_info($user->fresh()->password)['options']['cost']);
    }
}
