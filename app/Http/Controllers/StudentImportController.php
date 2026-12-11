<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Classroom;
use App\Support\FormOptions;
use App\Support\Students\SpreadsheetReader;
use App\Support\Students\StudentImport;
use App\Support\Students\StudentRegistrar;
use App\Support\Students\StudentRules;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

/**
 * Import students from Excel (.xlsx) or CSV in two steps: upload and
 * preview (errors per row), then confirm. Parsed rows wait in the cache
 * for 30 minutes.
 */
class StudentImportController extends Controller
{
    private const TTL_MINUTES = 30;

    public function create(Request $request): Response
    {
        $token = $request->string('token')->toString();
        $preview = $token !== '' ? Cache::get($this->key($token)) : null;

        if ($preview !== null && $preview['user_id'] !== $request->user()->id) {
            $preview = null;
        }

        return Inertia::render('students/import', [
            'defaults' => [
                'batch_id' => $request->filled('angkatan') ? (string) $request->integer('angkatan') : '',
            ],
            'options' => [
                'batches' => Batch::query()->whereIn('status', ['berjalan', 'direncanakan'])->orderByDesc('number')->get()
                    ->map(fn (Batch $batch) => ['value' => (string) $batch->id, 'label' => $batch->displayName()]),
                'classrooms' => FormOptions::openClassrooms(),
            ],
            'columns' => collect(StudentImport::COLUMNS)->map(fn (array $column) => ['label' => $column[0], 'required' => $column[2]])->values(),
            'preview' => $preview ? [
                'token' => $token,
                'fileName' => $preview['file_name'],
                'batch' => $preview['batch_name'],
                'classroom' => $preview['classroom_name'],
                'rows' => collect($preview['rows'])->map(fn (array $row) => [
                    'line' => $row['line'],
                    'name' => $row['full_name'],
                    'gender' => $row['gender'],
                    'birthDate' => $row['birth_date'],
                    'education' => FormOptions::EDUCATION_LEVELS[$row['education_level']] ?? $row['education_level'],
                    'dorm' => $row['lives_in_dorm'],
                    'guardian' => $row['guardian_name'],
                    'isMinor' => CarbonImmutable::parse($row['birth_date'])->age < 18,
                ]),
                'errors' => $preview['errors'],
            ] : null,
            'maxRows' => StudentImport::MAX_ROWS,
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:2048', 'extensions:xlsx,csv,txt'],
            'batch_id' => ['required', 'exists:batches,id'],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
        ], [
            'file.extensions' => 'Pakai berkas .xlsx atau .csv.',
        ], [
            'file' => 'berkas',
            'batch_id' => 'angkatan',
            'classroom_id' => 'kelas',
        ]);

        $batch = Batch::query()->findOrFail($data['batch_id']);
        $classroom = isset($data['classroom_id']) ? Classroom::query()->find($data['classroom_id']) : null;

        if ($classroom && $classroom->batch_id !== $batch->id) {
            throw ValidationException::withMessages(['classroom_id' => 'Kelas tidak termasuk angkatan yang dipilih.']);
        }

        $file = $request->file('file');

        try {
            $rows = SpreadsheetReader::read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (Throwable $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage() ?: 'Berkas tidak bisa dibaca.']);
        }

        $result = StudentImport::parse($rows);

        if ($result['missingColumns'] !== []) {
            throw ValidationException::withMessages(['file' => 'Kolom wajib tidak ditemukan: '.implode(', ', $result['missingColumns']).'. Pakai templat.']);
        }

        if ($result['rows'] === [] && $result['errors'] === []) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak berisi data siswa.']);
        }

        $token = (string) Str::uuid();

        Cache::put($this->key($token), [
            'user_id' => $request->user()->id,
            'file_name' => $file->getClientOriginalName(),
            'batch_id' => $batch->id,
            'batch_name' => $batch->displayName(),
            'classroom_id' => $classroom?->id,
            'classroom_name' => $classroom?->name,
            'rows' => $result['rows'],
            'errors' => $result['errors'],
        ], now()->addMinutes(self::TTL_MINUTES));

        return to_route('students.import', ['token' => $token]);
    }

    public function store(Request $request, string $token, StudentRegistrar $registrar): RedirectResponse
    {
        $preview = Cache::pull($this->key($token));

        if ($preview === null || $preview['user_id'] !== $request->user()->id) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Pratinjau sudah kedaluwarsa. Unggah ulang berkasnya.']);

            return to_route('students.import');
        }

        // Up to 300 accounts in one request; shared hosting often stops at 30 s.
        if (function_exists('set_time_limit')) {
            set_time_limit(180);
        }

        $batch = Batch::query()->findOrFail($preview['batch_id']);
        $classroom = $preview['classroom_id'] ? Classroom::query()->find($preview['classroom_id']) : null;
        $profileKeys = [...array_keys(StudentRules::profile()), 'lives_in_dorm'];
        $credentials = [];

        foreach ($preview['rows'] as $row) {
            ['student' => $student, 'password' => $password] = $registrar->register(
                collect($row)->only($profileKeys)->all(),
                $batch,
                $classroom,
                ['name' => $row['guardian_name'], 'relationship' => $row['guardian_relationship'], 'phone' => $row['guardian_phone'] ?? null],
                $request->user(),
            );

            $credentials[] = [
                'nis' => $student->nis,
                'name' => $student->full_name,
                'password' => $password,
                'inactive' => $student->isMinor(),
            ];
        }

        AuditLog::record('student.imported', $batch, ['count' => count($credentials), 'file' => $preview['file_name']]);

        Inertia::flash('imported', [
            'batch' => $batch->displayName(),
            'classroom' => $classroom?->name,
            'credentials' => $credentials,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => count($credentials).' siswa diimpor ke '.$batch->displayName().'.']);

        return to_route('students.import');
    }

    public function template(): HttpResponse
    {
        return response(StudentImport::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-impor-siswa.csv"',
        ]);
    }

    private function key(string $token): string
    {
        return 'student-import:'.$token;
    }
}
