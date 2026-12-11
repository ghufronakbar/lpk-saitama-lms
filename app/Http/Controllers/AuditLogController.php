<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\DisciplineRule;
use App\Models\RecruitmentRound;
use App\Models\ReportCard;
use App\Models\RuleSet;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit\AuditCatalog;
use App\Support\Reports\MonthlyReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The audit log for the data protection officer (K-043, K-095): who opened
 * sensitive student data, who decided what about a student, and who changed
 * student data. Read only.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'kategori' => ['nullable', Rule::in(array_keys(AuditCatalog::CATEGORIES))],
            'pengguna' => ['nullable', 'integer'],
            'siswa' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $students = filled($filters['siswa'] ?? null) ? $this->matchStudents($filters['siswa']) : null;

        $base = AuditLog::query()
            ->when($filters['pengguna'] ?? null, fn (Builder $query, int $id) => $query->where('user_id', $id))
            ->when($filters['dari'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', CarbonImmutable::parse($date)->startOfDay()))
            ->when($filters['sampai'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', CarbonImmutable::parse($date)->endOfDay()))
            ->when($students !== null, fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->where('subject_type', (new Student)->getMorphClass())->whereIn('subject_id', $students->pluck('id')))
                ->orWhereHasMorph('subject', [ReportCard::class], fn (Builder $q) => $q->whereIn('student_id', $students->pluck('id')))));

        $counts = (clone $base)->toBase()
            ->selectRaw('action, count(*) as total')
            ->groupBy('action')
            ->pluck('total', 'action')
            ->groupBy(fn (int|string $total, string $action) => AuditCatalog::category($action), preserveKeys: true)
            ->map(fn ($totals) => (int) $totals->sum());

        $logs = (clone $base)
            ->when($filters['kategori'] ?? null, fn (Builder $query, string $category) => $query->whereIn('action', AuditCatalog::actionsIn($category)))
            ->with(['user:id,name,role', 'subject' => fn (MorphTo $morph) => $morph->morphWith([ReportCard::class => ['student']])])
            ->latest('created_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'at' => $log->created_at->translatedFormat('j M Y H:i'),
                'user' => $log->user?->name ?? ($log->action === 'report_card.guardian_viewed' ? 'Wali (tanpa akun)' : 'Sistem'),
                'role' => $log->user?->role->label(),
                'action' => $log->action,
                'label' => AuditCatalog::label($log->action),
                'category' => AuditCatalog::category($log->action),
                'subject' => $this->subject($log->subject),
                'details' => AuditCatalog::describe($log->properties),
                'ip' => $log->ip_address,
                'agent' => $log->user_agent,
            ]);

        return Inertia::render('audit-logs/index', [
            'logs' => $logs,
            'filters' => [
                'kategori' => $filters['kategori'] ?? null,
                'pengguna' => isset($filters['pengguna']) ? (string) $filters['pengguna'] : null,
                'siswa' => $filters['siswa'] ?? null,
                'dari' => $filters['dari'] ?? null,
                'sampai' => $filters['sampai'] ?? null,
            ],
            'matchedStudents' => $students?->map(fn (Student $student) => "{$student->full_name} ({$student->nis})")->take(5)->values(),
            'categories' => collect(AuditCatalog::CATEGORIES)->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'total' => (int) ($counts[$value] ?? 0),
            ])->values(),
            'users' => User::query()
                ->whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->select('user_id'))
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
                ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => "{$user->name} · {$user->role->label()}"]),
        ]);
    }

    /**
     * Students whose NIS or name matches the search.
     *
     * @return Collection<int, Student>
     */
    private function matchStudents(string $search)
    {
        return Student::query()
            ->where(fn (Builder $query) => $query->where('nis', $search)->orWhere('full_name', 'like', '%'.$search.'%'))
            ->orderBy('full_name')
            ->limit(100)
            ->get(['id', 'nis', 'full_name']);
    }

    /**
     * @return array{label: string, detail: string|null, href: string|null}|null
     */
    private function subject(?Model $subject): ?array
    {
        return match (true) {
            $subject === null => null,
            $subject instanceof Student => ['label' => $subject->full_name, 'detail' => "NIS {$subject->nis}", 'href' => route('students.show', $subject)],
            $subject instanceof ReportCard => [
                'label' => 'Rapor '.MonthlyReport::label($subject->period),
                'detail' => $subject->student ? "{$subject->student->full_name} · NIS {$subject->student->nis}" : null,
                'href' => route('report-cards.show', $subject),
            ],
            $subject instanceof RecruitmentRound => ['label' => $subject->name, 'detail' => 'Jadwal rekrutmen', 'href' => route('selection.show', $subject)],
            $subject instanceof Classroom => ['label' => "Kelas {$subject->name}", 'detail' => null, 'href' => null],
            $subject instanceof User => ['label' => $subject->name, 'detail' => $subject->role->label().' · '.$subject->username, 'href' => route('users.index', ['cari' => $subject->username])],
            $subject instanceof RuleSet => ['label' => $subject->name, 'detail' => 'Rule set', 'href' => route('rule-sets.edit', $subject)],
            $subject instanceof DisciplineRule => ['label' => $subject->name, 'detail' => 'Katalog poin', 'href' => route('discipline-rules.index')],
            $subject instanceof Batch => ['label' => $subject->displayName(), 'detail' => null, 'href' => route('batches.show', $subject)],
            default => ['label' => class_basename($subject).' #'.$subject->getKey(), 'detail' => null, 'href' => null],
        };
    }
}
