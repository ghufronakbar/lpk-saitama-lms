<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Support\Attendance\Roster;
use App\Support\FormOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Document checklist (K-041) and health status overview (K-040).
 * Files are optional and kept on the private "local" disk.
 */
class StudentDocumentController extends Controller
{
    private const DISK = 'local';

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'angkatan' => ['nullable', 'integer'],
            'kurang' => ['nullable', 'boolean'],
        ]);

        $batches = Batch::query()->orderByDesc('number')->get();
        $batchId = $filters['angkatan'] ?? $batches->firstWhere('status', 'berjalan')?->id ?? $batches->first()?->id;
        $types = DocumentType::cases();

        $students = Student::query()
            ->whereHas('enrollments', fn (Builder $query) => $query->where('batch_id', $batchId))
            ->with([
                'documents',
                'medicalChecks' => fn ($query) => $query->orderByDesc('checked_on'),
                'consents' => fn ($query) => $query->where('type', 'persetujuan_wali_minor')->where('granted', true)->whereNull('revoked_at'),
            ])
            ->orderBy('nis')
            ->get()
            ->map(function (Student $student) use ($types) {
                $documents = $student->documents->keyBy(fn (StudentDocument $document) => $document->document_type->value);
                $verified = $documents->where('status', 'terverifikasi')->count();
                $medical = $student->medicalChecks->first();

                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'status' => $student->lifecycle_status->label(),
                    'isStudying' => in_array($student->lifecycle_status->value, Roster::STUDYING, true),
                    'isMinor' => $student->isMinor(),
                    'hasGuardianConsent' => $student->consents->isNotEmpty(),
                    'documents' => collect($types)->mapWithKeys(fn (DocumentType $type) => [
                        $type->value => $documents->get($type->value)?->status ?? 'belum',
                    ]),
                    'verified' => $verified,
                    'medical' => $medical ? [
                        'type' => FormOptions::MEDICAL_TYPES[$medical->type] ?? $medical->type,
                        'result' => $medical->result,
                        'resultLabel' => FormOptions::MEDICAL_RESULTS[$medical->result] ?? $medical->result,
                        'date' => $medical->checked_on->translatedFormat('j M Y'),
                    ] : null,
                ];
            })
            ->when($filters['kurang'] ?? false, fn ($rows) => $rows->filter(fn (array $row) => $row['verified'] < count($types)))
            ->values();

        return Inertia::render('documents/index', [
            'filters' => ['angkatan' => $batchId ? (string) $batchId : '', 'kurang' => (bool) ($filters['kurang'] ?? false)],
            'batches' => $batches->map(fn (Batch $batch) => ['value' => (string) $batch->id, 'label' => $batch->displayName()]),
            'types' => collect($types)->map(fn (DocumentType $type) => ['value' => $type->value, 'label' => $type->label()]),
            'students' => $students,
            'summary' => [
                'students' => $students->count(),
                'complete' => $students->where('verified', count($types))->count(),
                'minorsWithoutConsent' => $students->where('isMinor', true)->where('hasGuardianConsent', false)->count(),
                'medicalFollowUp' => $students->filter(fn (array $row) => in_array($row['medical']['result'] ?? null, ['tindak_lanjut', 'tidak_lolos'], true))->count(),
            ],
        ]);
    }

    public function update(Request $request, Student $student, DocumentType $type): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(FormOptions::DOCUMENT_STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ], [], ['file' => 'berkas', 'notes' => 'catatan']);

        $document = $student->documents()->firstOrNew(['document_type' => $type]);
        $document->status = $data['status'];
        $document->notes = $data['notes'] ?? null;

        if ($data['status'] === 'terverifikasi' && $document->getOriginal('status') !== 'terverifikasi') {
            $document->verified_by = $request->user()->id;
            $document->verified_at = now();
        } elseif ($data['status'] !== 'terverifikasi') {
            $document->verified_by = null;
            $document->verified_at = null;
        }

        if ($request->hasFile('file')) {
            if ($document->file_path) {
                Storage::disk(self::DISK)->delete($document->file_path);
            }

            $document->file_path = $request->file('file')->store('students/'.$student->id.'/documents', self::DISK);

            if ($document->status === 'belum') {
                $document->status = 'ada';
            }
        }

        $document->save();

        AuditLog::record('student.document.updated', $student, ['type' => $type->value, 'status' => $document->status, 'file' => $request->hasFile('file')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $type->label().' disimpan.']);

        return back();
    }

    public function download(Student $student, DocumentType $type): StreamedResponse
    {
        $document = $student->documents()->where('document_type', $type)->firstOrFail();
        abort_if($document->file_path === null || ! Storage::disk(self::DISK)->exists($document->file_path), 404);

        AuditLog::record('student.document.downloaded', $student, ['type' => $type->value]);

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);

        return Storage::disk(self::DISK)->download($document->file_path, $student->nis.'-'.$type->value.'.'.$extension);
    }
}
