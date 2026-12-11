import { Head, Link, router, useForm } from '@inertiajs/react';
import { ClipboardCheck, Pencil, Trash2, UserPlus } from 'lucide-react';
import { useState } from 'react';
import {
    CheckField,
    Field,
    FormDialog,
    NativeSelect,
} from '@/components/lms/form';
import {
    EmptyState,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import {
    PARTICIPATION_TONE,
    RoundFields,
    ROUND_TONE,
    STAGE_SHORT,
    StageCell,
} from '@/components/lms/selection';
import type { Round, RoundOptions } from '@/components/lms/selection';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { show as journeyShow } from '@/routes/journey';
import {
    index as selectionIndex,
    register,
    show as selectionShow,
    stage as stageRoute,
    update,
} from '@/routes/selection';
import { destroy as destroyParticipation } from '@/routes/selection/participations';
import type { Option } from '@/types';

type StageResult = {
    result: string;
    score: number | null;
    heldOn: string | null;
    notes: string | null;
};

type Participant = {
    id: number;
    studentId: number;
    name: string;
    nis: string;
    batch: string | null;
    status: string;
    statusLabel: string;
    failedStage: string | null;
    registeredOn: string | null;
    results: Record<string, StageResult>;
    openStages: string[];
    removable: boolean;
};

type Props = {
    round: Round;
    participants: Participant[];
    candidates: {
        id: number;
        name: string;
        nis: string;
        batch: string | null;
        recommendedOn: string | null;
    }[];
    stages: Option<string>[];
    results: Option<string>[];
    mathMin: number | null;
    today: string;
    options: RoundOptions;
    canManage: boolean;
};

export default function SelectionShow({
    round,
    participants,
    candidates,
    stages,
    results,
    mathMin,
    today,
    options,
    canManage,
}: Props) {
    const open = round.status !== 'selesai';

    return (
        <>
            <Head title={round.name} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {round.name}
                        </h1>
                        <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <Pill tone={ROUND_TONE[round.status]}>
                                {round.statusLabel}
                            </Pill>
                            {[
                                round.location,
                                round.organizer,
                                round.testStartsOn &&
                                    `tes mulai ${round.testStartsOn}`,
                                round.ruleSet && `rule set ${round.ruleSet}`,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        {round.notes && (
                            <p className="text-sm">{round.notes}</p>
                        )}
                    </div>
                    {canManage && (
                        <div className="flex flex-wrap gap-2">
                            {open && (
                                <RegisterDialog
                                    roundId={round.id}
                                    candidates={candidates}
                                />
                            )}
                            {participants.length > 0 && (
                                <StageDialog
                                    roundId={round.id}
                                    participants={participants}
                                    stages={stages}
                                    results={results}
                                    mathMin={mathMin}
                                    today={today}
                                />
                            )}
                            <FormDialog
                                trigger={
                                    <Button variant="outline">
                                        <Pencil aria-hidden />
                                        Ubah jadwal
                                    </Button>
                                }
                                title="Ubah jadwal rekrutmen"
                                form={update.form(round.id)}
                                wide
                            >
                                {({ errors }) => (
                                    <RoundFields
                                        values={round.form}
                                        options={options}
                                        errors={errors}
                                    />
                                )}
                            </FormDialog>
                        </div>
                    )}
                </div>
                <SampleNotice />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Peserta" value={round.counts.total} />
                    <StatCard
                        label="Masih berjalan"
                        value={round.counts.open}
                        hint="Terdaftar atau sedang tes"
                    />
                    <StatCard
                        label="Lolos 8 tahap"
                        value={round.counts.passed}
                    />
                    <StatCard label="Gugur" value={round.counts.failed} />
                </div>

                <SectionCard
                    title="Hasil per tahap"
                    description="Urutan resmi: administrasi, matematika, pemeriksaan fisik, ketahanan fisik, wawancara, MCU, bahasa Jepang, paspor. Gugur di satu tahap menghentikan tahap berikutnya."
                    contentClassName="p-0"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2 font-medium">
                                        Siswa
                                    </th>
                                    {stages.map((stage) => (
                                        <th
                                            key={stage.value}
                                            className="px-1.5 py-2 text-center font-medium"
                                            title={stage.label}
                                        >
                                            {STAGE_SHORT[stage.value] ??
                                                stage.label}
                                        </th>
                                    ))}
                                    <th className="px-3 py-2 font-medium">
                                        Status
                                    </th>
                                    {canManage && (
                                        <th className="px-3 py-2">
                                            <span className="sr-only">
                                                Aksi
                                            </span>
                                        </th>
                                    )}
                                </tr>
                            </thead>
                            <tbody>
                                {participants.map((participant) => (
                                    <tr
                                        key={participant.id}
                                        className="border-b last:border-0 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-2">
                                            <Link
                                                href={journeyShow(
                                                    participant.studentId,
                                                )}
                                                className="font-medium hover:underline"
                                            >
                                                {participant.name}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                <span className="font-mono">
                                                    {participant.nis}
                                                </span>
                                                {participant.batch &&
                                                    ` · ${participant.batch}`}
                                            </div>
                                        </td>
                                        {stages.map((stage) => (
                                            <td
                                                key={stage.value}
                                                className="px-1.5 py-2 text-center"
                                            >
                                                <StageCell
                                                    stage={stage.label}
                                                    result={
                                                        participant.results[
                                                            stage.value
                                                        ]
                                                    }
                                                />
                                            </td>
                                        ))}
                                        <td className="px-3 py-2">
                                            <Pill
                                                tone={
                                                    PARTICIPATION_TONE[
                                                        participant.status
                                                    ]
                                                }
                                            >
                                                {participant.statusLabel}
                                            </Pill>
                                            {participant.failedStage && (
                                                <div className="mt-0.5 text-xs text-muted-foreground">
                                                    di {participant.failedStage}
                                                </div>
                                            )}
                                        </td>
                                        {canManage && (
                                            <td className="px-3 py-2 text-right">
                                                {participant.removable && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Keluarkan ${participant.name} dari daftar peserta`}
                                                        onClick={() =>
                                                            window.confirm(
                                                                `Keluarkan ${participant.name} dari daftar peserta?`,
                                                            ) &&
                                                            router.delete(
                                                                destroyParticipation.url(
                                                                    participant.id,
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <Trash2 aria-hidden />
                                                    </Button>
                                                )}
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {participants.length === 0 && (
                        <EmptyState>
                            Belum ada peserta. Daftarkan siswa yang sudah
                            direkomendasikan.
                        </EmptyState>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

function RegisterDialog({
    roundId,
    candidates,
}: {
    roundId: number;
    candidates: Props['candidates'];
}) {
    return (
        <FormDialog
            trigger={
                <Button variant="outline">
                    <UserPlus aria-hidden />
                    Daftarkan peserta
                </Button>
            }
            title="Daftarkan peserta"
            description="Hanya siswa yang sudah direkomendasikan dan belum ikut seleksi lain."
            form={register.form(roundId)}
            submitLabel="Daftarkan"
        >
            {({ errors }) =>
                candidates.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Tidak ada siswa direkomendasikan yang menunggu.
                        Rekomendasi diputuskan di halaman Kesiapan Seleksi.
                    </p>
                ) : (
                    <div className="grid gap-2">
                        {candidates.map((candidate) => (
                            <CheckField
                                key={candidate.id}
                                name="student_ids[]"
                                value={String(candidate.id)}
                                label={candidate.name}
                                description={[
                                    candidate.nis,
                                    candidate.batch,
                                    candidate.recommendedOn &&
                                        `direkomendasikan ${candidate.recommendedOn}`,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            />
                        ))}
                        {(errors.student_ids || errors['student_ids.0']) && (
                            <p className="text-xs text-destructive">
                                {errors.student_ids ?? errors['student_ids.0']}
                            </p>
                        )}
                    </div>
                )
            }
        </FormDialog>
    );
}

type ResultRow = {
    participation_id: number;
    result: string;
    score: string;
    notes: string;
};

/**
 * Results of one stage for everyone still in the running; the score box is
 * shown for the math test, where the rule-set threshold suggests the result.
 */
function StageDialog({
    roundId,
    participants,
    stages,
    results,
    mathMin,
    today,
}: {
    roundId: number;
    participants: Participant[];
    stages: Option<string>[];
    results: Option<string>[];
    mathMin: number | null;
    today: string;
}) {
    const [open, setOpen] = useState(false);
    // The first stage someone still has no final result for ("menunggu" counts as open).
    const firstOpen = (stage: string) =>
        participants.some(
            (p) =>
                p.openStages.includes(stage) &&
                !['lolos', 'gugur'].includes(p.results[stage]?.result ?? ''),
        );
    const [stage, setStage] = useState(
        () => stages.find((s) => firstOpen(s.value))?.value ?? stages[0].value,
    );

    const rowsFor = (value: string): ResultRow[] =>
        participants
            .filter((p) => p.openStages.includes(value))
            .map((p) => ({
                participation_id: p.id,
                result: p.results[value]?.result ?? '',
                score:
                    p.results[value]?.score === null ||
                    p.results[value]?.score === undefined
                        ? ''
                        : String(p.results[value].score),
                notes: p.results[value]?.notes ?? '',
            }));

    const form = useForm({ held_on: today, results: rowsFor(stage) });
    const byId = new Map(participants.map((p) => [p.id, p]));
    const isMath = stage === 'matematika';

    const pick = (value: string) => {
        setStage(value);
        form.setData('results', rowsFor(value));
        form.clearErrors();
    };

    // Functional updates so quick clicks across rows never overwrite each other.
    const setRow = (index: number, patch: Partial<ResultRow>) =>
        form.setData((data) => ({
            ...data,
            results: data.results.map((row, i) =>
                i === index ? { ...row, ...patch } : row,
            ),
        }));

    const stageLabel = stages.find((s) => s.value === stage)?.label ?? stage;

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    pick(stage);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button>
                    <ClipboardCheck aria-hidden />
                    Input hasil tahap
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Input hasil tahap</DialogTitle>
                    <DialogDescription>
                        Peserta yang sudah gugur di tahap sebelumnya tidak
                        ditampilkan. Pilih “—” untuk mengosongkan hasil.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(stageRoute.url({ round: roundId, stage }), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field label="Tahap" htmlFor="stage">
                            <NativeSelect
                                id="stage"
                                options={stages}
                                value={stage}
                                onChange={(e) => pick(e.target.value)}
                            />
                        </Field>
                        <Field
                            label="Tanggal tes"
                            htmlFor="held_on"
                            error={form.errors.held_on}
                        >
                            <Input
                                id="held_on"
                                type="date"
                                max={today}
                                value={form.data.held_on}
                                onChange={(e) =>
                                    form.setData('held_on', e.target.value)
                                }
                            />
                        </Field>
                    </div>

                    <div className="flex items-center justify-between gap-2 text-sm">
                        <span className="text-muted-foreground">
                            {form.data.results.length} peserta di tahap{' '}
                            {stageLabel.toLowerCase()}
                            {isMath &&
                                mathMin !== null &&
                                ` · ambang ${mathMin} benar`}
                        </span>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() =>
                                form.setData((data) => ({
                                    ...data,
                                    results: data.results.map((row) => ({
                                        ...row,
                                        result: row.result || 'lolos',
                                    })),
                                }))
                            }
                        >
                            Isi yang kosong: lolos
                        </Button>
                    </div>

                    <ul className="divide-y rounded-md border">
                        {form.data.results.map((row, index) => {
                            const participant = byId.get(row.participation_id);

                            return (
                                <li
                                    key={row.participation_id}
                                    className="grid grid-cols-1 gap-2 px-3 py-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"
                                >
                                    <div className="min-w-0">
                                        <div className="truncate font-medium">
                                            {participant?.name}
                                        </div>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {participant?.nis}
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        {isMath && (
                                            <Input
                                                aria-label={`Nilai matematika ${participant?.name}`}
                                                inputMode="decimal"
                                                className="h-8 w-20"
                                                placeholder="Benar"
                                                value={row.score}
                                                onChange={(e) => {
                                                    const score =
                                                        e.target.value;
                                                    const value = Number(
                                                        score.replace(',', '.'),
                                                    );
                                                    setRow(index, {
                                                        score,
                                                        result:
                                                            mathMin !== null &&
                                                            score !== '' &&
                                                            !Number.isNaN(value)
                                                                ? value >=
                                                                  mathMin
                                                                    ? 'lolos'
                                                                    : 'gugur'
                                                                : row.result,
                                                    });
                                                }}
                                            />
                                        )}
                                        <div
                                            className="flex rounded-md border p-0.5"
                                            role="radiogroup"
                                            aria-label={`Hasil ${participant?.name}`}
                                        >
                                            {[
                                                { value: '', label: '—' },
                                                ...results,
                                            ].map((option) => (
                                                <button
                                                    key={option.value}
                                                    type="button"
                                                    role="radio"
                                                    aria-checked={
                                                        row.result ===
                                                        option.value
                                                    }
                                                    onClick={() =>
                                                        setRow(index, {
                                                            result: option.value,
                                                        })
                                                    }
                                                    className={cn(
                                                        'rounded px-2 py-1 text-xs',
                                                        row.result ===
                                                            option.value
                                                            ? option.value ===
                                                              'gugur'
                                                                ? 'bg-rose-600 text-white'
                                                                : option.value ===
                                                                    'lolos'
                                                                  ? 'bg-emerald-600 text-white'
                                                                  : 'bg-primary text-primary-foreground'
                                                            : 'hover:bg-muted',
                                                    )}
                                                >
                                                    {option.label}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                    {form.errors[
                                        `results.${index}.score` as keyof typeof form.errors
                                    ] && (
                                        <p className="text-xs text-destructive sm:col-span-2">
                                            {
                                                form.errors[
                                                    `results.${index}.score` as keyof typeof form.errors
                                                ]
                                            }
                                        </p>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                    {form.data.results.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Tidak ada peserta yang masih ikut di tahap ini.
                        </p>
                    )}

                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                Batal
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            disabled={
                                form.processing ||
                                form.data.results.length === 0
                            }
                        >
                            Simpan hasil {stageLabel.toLowerCase()}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

SelectionShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Pelacak Seleksi', href: selectionIndex() },
        { title: props.round.name, href: selectionShow(props.round.id) },
    ],
});
