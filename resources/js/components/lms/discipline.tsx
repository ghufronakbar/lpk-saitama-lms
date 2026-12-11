import { useForm } from '@inertiajs/react';
import { Check, Printer, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Field, NativeSelect, Textarea } from '@/components/lms/form';
import { Pill } from '@/components/lms/status-badge';
import type { Tone } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { store as storeRecord } from '@/routes/discipline';
import {
    decide as decideWarning,
    print as printWarning,
} from '@/routes/warnings';
import type { Option } from '@/types';

export type Standing = {
    level: string | null;
    tone: Tone;
    label: string;
    toNext: number | null;
    nextLevel: string | null;
};

export type Letter = {
    id: number;
    studentId: number;
    student: string;
    nis: string;
    classroom: string | null;
    level: string;
    points: number;
    reason: string;
    status: 'diajukan' | 'disetujui' | 'ditolak';
    statusLabel: string;
    proposedBy: string;
    proposedAt: string | null;
    decidedBy: string | null;
    decidedAt: string | null;
    decisionNote: string | null;
    issuedOn: string | null;
};

export type RuleOption = Option<string> & {
    type: 'pelanggaran' | 'prestasi';
    points: number;
    appliesTo: string;
    severity: string | null;
};

export type StudentOption = Option<string> & {
    nis: string;
    points: number;
    classroomId: number | null;
    classroom: string | null;
    livesInDorm: boolean;
};

export function signed(points: number): string {
    return points > 0
        ? `+${points}`
        : points < 0
          ? `−${Math.abs(points)}`
          : '0';
}

export function StandingPill({ standing }: { standing: Standing }) {
    return <Pill tone={standing.tone}>{standing.label}</Pill>;
}

export const letterTone: Record<Letter['status'], Tone> = {
    diajukan: 'warning',
    disetujui: 'critical',
    ditolak: 'neutral',
};

/**
 * Record one catalog entry for one or more students. Shows each student's
 * balance after the entry and warns when it reaches an SP threshold, which
 * makes the server propose a letter (K-084).
 */
export function RecordDialog({
    trigger,
    rules,
    students,
    classrooms,
    thresholds,
    today,
    preselect = [],
}: {
    trigger: React.ReactNode;
    rules: RuleOption[];
    students: StudentOption[];
    classrooms: Option<string>[];
    thresholds: Record<string, number>;
    today: string;
    preselect?: string[];
}) {
    const [open, setOpen] = useState(false);
    const [scope, setScope] = useState('');
    const [search, setSearch] = useState('');
    const form = useForm({
        discipline_rule_id: '',
        student_ids: preselect,
        occurred_on: today,
        note: '',
    });
    const errors = form.errors as Record<string, string | undefined>;
    const rule = rules.find((r) => r.value === form.data.discipline_rule_id);

    const visible = useMemo(
        () =>
            students.filter(
                (s) =>
                    (scope === '' ||
                        (scope === 'asrama'
                            ? s.livesInDorm
                            : String(s.classroomId) === scope)) &&
                    (search === '' ||
                        `${s.label} ${s.nis}`
                            .toLowerCase()
                            .includes(search.toLowerCase())),
            ),
        [students, scope, search],
    );

    const selected = students.filter((s) =>
        form.data.student_ids.includes(s.value),
    );

    const crossing = (points: number) => {
        if (!rule || rule.points >= 0) {
            return null;
        }

        const after = points + rule.points;
        const reached = Object.entries(thresholds).filter(
            ([, at]) => after <= at && points > at,
        );

        return reached.length ? reached[reached.length - 1][0] : null;
    };

    const toggle = (id: string) =>
        form.setData(
            'student_ids',
            form.data.student_ids.includes(id)
                ? form.data.student_ids.filter((v) => v !== id)
                : [...form.data.student_ids, id],
        );

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    form.reset();
                    form.setData('student_ids', preselect);
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Catat poin disiplin</DialogTitle>
                    <DialogDescription>
                        Pilih jenis catatan dari katalog, lalu satu atau
                        beberapa siswa. Poin diambil dari katalog.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(storeRecord.url(), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                        <Field
                            label="Jenis catatan"
                            htmlFor="discipline_rule_id"
                            error={errors.discipline_rule_id}
                        >
                            <NativeSelect
                                id="discipline_rule_id"
                                placeholder="Pilih dari katalog"
                                value={form.data.discipline_rule_id}
                                onChange={(e) =>
                                    form.setData(
                                        'discipline_rule_id',
                                        e.target.value,
                                    )
                                }
                                options={rules.map((r) => ({
                                    value: r.value,
                                    label: `${r.label} (${signed(r.points)})`,
                                    group:
                                        r.type === 'pelanggaran'
                                            ? 'Pelanggaran'
                                            : 'Prestasi',
                                }))}
                            />
                        </Field>
                        <Field
                            label="Tanggal"
                            htmlFor="occurred_on"
                            error={errors.occurred_on}
                        >
                            <Input
                                id="occurred_on"
                                type="date"
                                max={today}
                                value={form.data.occurred_on}
                                onChange={(e) =>
                                    form.setData('occurred_on', e.target.value)
                                }
                            />
                        </Field>
                    </div>

                    <Field
                        label={`Siswa (${form.data.student_ids.length} dipilih)`}
                        error={
                            errors.student_ids ??
                            Object.entries(errors).find(([key]) =>
                                key.startsWith('student_ids.'),
                            )?.[1]
                        }
                    >
                        <div
                            className={cn(
                                'flex flex-wrap gap-2',
                                students.length <= 1 && 'hidden',
                            )}
                        >
                            <NativeSelect
                                aria-label="Saring kelas"
                                className="w-auto"
                                value={scope}
                                onChange={(e) => setScope(e.target.value)}
                                placeholder="Semua kelas"
                                options={[
                                    ...classrooms,
                                    {
                                        value: 'asrama',
                                        label: 'Penghuni asrama',
                                    },
                                ]}
                            />
                            <Input
                                aria-label="Cari siswa"
                                placeholder="Cari nama atau NIS"
                                className="h-9 w-48"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                        </div>
                        <ul className="max-h-60 overflow-y-auto rounded-md border">
                            {visible.map((student) => {
                                const checked = form.data.student_ids.includes(
                                    student.value,
                                );
                                const level = checked
                                    ? crossing(student.points)
                                    : null;

                                return (
                                    <li
                                        key={student.value}
                                        className="border-b last:border-0"
                                    >
                                        <label className="flex cursor-pointer items-center gap-2.5 px-3 py-1.5 text-sm hover:bg-muted/50">
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                onChange={() =>
                                                    toggle(student.value)
                                                }
                                                aria-label={`${student.label} (${student.nis})`}
                                                className="size-4 accent-primary"
                                            />
                                            <span className="flex-1">
                                                {student.label}
                                                <span className="ml-1.5 text-xs text-muted-foreground">
                                                    {student.classroom ?? '—'}
                                                </span>
                                            </span>
                                            <span className="text-xs text-muted-foreground tabular-nums">
                                                {student.points}
                                                {checked && rule && (
                                                    <>
                                                        {' → '}
                                                        <span className="font-semibold text-foreground">
                                                            {student.points +
                                                                rule.points}
                                                        </span>
                                                    </>
                                                )}
                                            </span>
                                            {level && (
                                                <Pill tone="warning">
                                                    usul {level}
                                                </Pill>
                                            )}
                                        </label>
                                    </li>
                                );
                            })}
                            {visible.length === 0 && (
                                <li className="px-3 py-4 text-center text-sm text-muted-foreground">
                                    Tidak ada siswa.
                                </li>
                            )}
                        </ul>
                    </Field>

                    {selected.some((s) => crossing(s.points)) && (
                        <p className="rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                            Catatan ini membuat poin mencapai ambang SP. Usulan
                            SP akan dibuat otomatis dan menunggu persetujuan
                            pimpinan.
                        </p>
                    )}

                    <Field
                        label="Catatan (opsional)"
                        htmlFor="note"
                        error={errors.note}
                    >
                        <Textarea
                            id="note"
                            rows={2}
                            value={form.data.note}
                            onChange={(e) =>
                                form.setData('note', e.target.value)
                            }
                        />
                    </Field>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Simpan catatan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** One warning letter: proposal, decision, and printing (K-084, K-085). */
export function LetterCard({
    letter,
    canDecide,
    canPrint,
    showStudent = true,
}: {
    letter: Letter;
    canDecide: boolean;
    canPrint: boolean;
    showStudent?: boolean;
}) {
    return (
        <article
            className={cn(
                'space-y-2 rounded-xl border bg-card p-4',
                letter.status === 'diajukan' &&
                    'border-amber-300 dark:border-amber-800',
            )}
        >
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="space-y-0.5">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-base font-semibold">
                            {letter.level}
                        </span>
                        <Pill tone={letterTone[letter.status]}>
                            {letter.statusLabel}
                        </Pill>
                    </div>
                    {showStudent && (
                        <div className="text-sm">
                            {letter.student}{' '}
                            <span className="font-mono text-xs text-muted-foreground">
                                {letter.nis}
                            </span>
                            {letter.classroom && (
                                <span className="text-xs text-muted-foreground">
                                    {' '}
                                    · {letter.classroom}
                                </span>
                            )}
                        </div>
                    )}
                </div>
                <div className="text-right text-sm">
                    <div className="font-semibold tabular-nums">
                        {letter.points} poin
                    </div>
                    <div className="text-xs text-muted-foreground">
                        saat diusulkan
                    </div>
                </div>
            </div>
            <p className="text-sm text-muted-foreground">{letter.reason}</p>
            <p className="text-xs text-muted-foreground">
                Diusulkan {letter.proposedBy}, {letter.proposedAt}
                {letter.decidedBy &&
                    ` · ${letter.status === 'disetujui' ? 'disetujui' : 'ditolak'} ${letter.decidedBy}, ${letter.decidedAt}`}
            </p>
            {letter.decisionNote && (
                <p className="rounded-md bg-muted/60 px-2.5 py-1.5 text-xs">
                    Catatan pimpinan: {letter.decisionNote}
                </p>
            )}
            {(canDecide && letter.status === 'diajukan') ||
            (canPrint && letter.status === 'disetujui') ? (
                <div className="flex flex-wrap gap-2 pt-1">
                    {canDecide && letter.status === 'diajukan' && (
                        <>
                            <DecideDialog letter={letter} approve />
                            <DecideDialog letter={letter} approve={false} />
                        </>
                    )}
                    {canPrint && letter.status === 'disetujui' && (
                        <Button asChild size="sm" variant="outline">
                            <a
                                href={printWarning.url(letter.id)}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Printer aria-hidden />
                                Cetak SP
                            </a>
                        </Button>
                    )}
                </div>
            ) : null}
        </article>
    );
}

function DecideDialog({
    letter,
    approve,
}: {
    letter: Letter;
    approve: boolean;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ decision: approve ? 'setuju' : 'tolak', note: '' });

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm" variant={approve ? 'default' : 'outline'}>
                    {approve ? <Check aria-hidden /> : <X aria-hidden />}
                    {approve ? 'Setujui' : 'Tolak'}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {approve ? 'Setujui' : 'Tolak'} {letter.level} untuk{' '}
                        {letter.student}?
                    </DialogTitle>
                    <DialogDescription>
                        {approve
                            ? 'SP tercatat dengan tanggal hari ini dan bisa dicetak.'
                            : 'Usulan ditutup. SP diusulkan lagi hanya bila poin turun lebih jauh.'}
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(decideWarning.url(letter.id), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <Field
                        label={
                            approve ? 'Catatan (opsional)' : 'Alasan penolakan'
                        }
                        htmlFor={`note-${letter.id}-${approve}`}
                        error={form.errors.note}
                    >
                        <Textarea
                            id={`note-${letter.id}-${approve}`}
                            rows={2}
                            value={form.data.note}
                            onChange={(e) =>
                                form.setData('note', e.target.value)
                            }
                        />
                    </Field>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={form.processing}
                            variant={approve ? 'default' : 'destructive'}
                        >
                            {approve ? 'Setujui SP' : 'Tolak usulan'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Balance as a bar from 0 to the starting points, with ticks at the SP
 * thresholds; the number is always printed beside it.
 */
export function PointsBar({
    points,
    start,
    thresholds,
}: {
    points: number;
    start: number;
    thresholds: Record<string, number>;
}) {
    const max = Math.max(start, points);
    const width = Math.max(0, Math.min(100, (points / max) * 100));

    return (
        <div className="flex items-center gap-2">
            <div
                className="relative h-2 flex-1 rounded-full bg-muted"
                role="meter"
                aria-valuenow={points}
                aria-valuemin={0}
                aria-valuemax={max}
                aria-label="Saldo poin"
            >
                <div
                    className="h-full rounded-full bg-sky-600 dark:bg-sky-400"
                    style={{ width: `${width}%` }}
                />
                {Object.entries(thresholds).map(([level, at]) => (
                    <span
                        key={level}
                        title={`${level} ≤ ${at}`}
                        className="absolute -top-0.5 h-3 w-0.5 rounded-full bg-foreground/50"
                        style={{ left: `${(at / max) * 100}%` }}
                    />
                ))}
            </div>
            <span className="w-7 text-right font-semibold tabular-nums">
                {points}
            </span>
        </div>
    );
}

export function PointsDelta({ points }: { points: number }) {
    return (
        <span
            className={
                points < 0
                    ? 'text-amber-700 dark:text-amber-400'
                    : 'text-emerald-700 dark:text-emerald-400'
            }
        >
            {signed(points)}
        </span>
    );
}
