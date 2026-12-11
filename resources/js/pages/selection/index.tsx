import { Head, Link, router } from '@inertiajs/react';
import { CalendarPlus, Users } from 'lucide-react';
import { FormDialog, NativeSelect } from '@/components/lms/form';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { RoundFields, ROUND_TONE } from '@/components/lms/selection';
import type { Round, RoundOptions } from '@/components/lms/selection';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { index as readinessIndex } from '@/routes/readiness';
import {
    index as selectionIndex,
    show as selectionShow,
    store,
} from '@/routes/selection';
import type { Option } from '@/types';

type Step = {
    key: string;
    label: string;
    total: number;
    failed: number;
    pending: number;
    stage: boolean;
};

type Props = {
    rounds: Round[];
    batches: Option<string>[];
    batchId: string | null;
    funnel: {
        batch: string;
        batchId: number;
        cohort: number;
        steps: Step[];
    } | null;
    waiting: number;
    options: RoundOptions;
    canManage: boolean;
};

export default function SelectionIndex({
    rounds,
    batches,
    batchId,
    funnel,
    waiting,
    options,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Pelacak Seleksi" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Pelacak Seleksi"
                    description="Jadwal rekrutmen resmi IM Japan, hasil 8 tahap per siswa, dan corong per angkatan dari rekomendasi sampai berangkat."
                    action={
                        canManage && (
                            <FormDialog
                                trigger={
                                    <Button>
                                        <CalendarPlus aria-hidden />
                                        Tambah jadwal
                                    </Button>
                                }
                                title="Jadwal rekrutmen baru"
                                description="Satu jadwal = satu putaran seleksi resmi di satu lokasi."
                                form={store.form()}
                                wide
                            >
                                {({ errors }) => (
                                    <RoundFields
                                        options={options}
                                        errors={errors}
                                    />
                                )}
                            </FormDialog>
                        )
                    }
                />
                <SampleNotice />

                {funnel && (
                    <SectionCard
                        title={`Corong seleksi ${funnel.batch}`}
                        description="Tiap siswa dihitung sekali per langkah, termasuk bila lolos di putaran seleksi berikutnya."
                        action={
                            <NativeSelect
                                aria-label="Angkatan"
                                className="h-8 w-auto"
                                options={batches}
                                value={batchId ?? ''}
                                onChange={(e) =>
                                    router.get(
                                        selectionIndex.url({
                                            query: {
                                                angkatan: e.target.value,
                                            },
                                        }),
                                        {},
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                            />
                        }
                    >
                        <Funnel cohort={funnel.cohort} steps={funnel.steps} />
                    </SectionCard>
                )}

                {waiting > 0 && (
                    <div className="flex flex-wrap items-center gap-3 rounded-xl border bg-card px-4 py-3 text-sm">
                        <Users
                            className="size-4 text-muted-foreground"
                            aria-hidden
                        />
                        <span className="mr-auto">
                            <strong className="tabular-nums">{waiting}</strong>{' '}
                            siswa sudah direkomendasikan tetapi belum terdaftar
                            di jadwal seleksi mana pun.
                        </span>
                        <Button asChild size="sm" variant="outline">
                            <Link href={readinessIndex()}>Lihat kesiapan</Link>
                        </Button>
                    </div>
                )}

                <SectionCard title="Jadwal rekrutmen" contentClassName="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2 font-medium">
                                        Jadwal
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Tes dimulai
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Rule set
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-3 py-2 text-right font-medium">
                                        Peserta
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {rounds.map((round) => (
                                    <tr
                                        key={round.id}
                                        className="border-b last:border-0 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-2">
                                            <Link
                                                href={selectionShow(round.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {round.name}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {[
                                                    round.location,
                                                    round.organizer,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ') || '—'}
                                            </div>
                                        </td>
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            {round.testStartsOn ?? '—'}
                                            {round.registrationDeadline && (
                                                <div className="text-xs text-muted-foreground">
                                                    daftar s.d.{' '}
                                                    {round.registrationDeadline}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-3 py-2 text-xs">
                                            {round.ruleSet ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Pill
                                                tone={ROUND_TONE[round.status]}
                                            >
                                                {round.statusLabel}
                                            </Pill>
                                        </td>
                                        <td className="px-3 py-2 text-right text-xs whitespace-nowrap tabular-nums">
                                            <span className="text-sm font-medium">
                                                {round.counts.total}
                                            </span>
                                            <div className="text-muted-foreground">
                                                {round.counts.open} berjalan ·{' '}
                                                {round.counts.passed} lolos ·{' '}
                                                {round.counts.failed} gugur
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {rounds.length === 0 && (
                        <EmptyState>Belum ada jadwal rekrutmen.</EmptyState>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

/** "Wawancara IM Japan" → "wawancara IM Japan"; acronyms like "MCU" stay. */
function lowerFirst(label: string): string {
    return /^[A-Z][A-Z]/.test(label)
        ? label
        : label.charAt(0).toLowerCase() + label.slice(1);
}

/**
 * Horizontal bars, one hue: length is the share of the cohort. The eight
 * official stages sit indented between "took part" and "passed".
 */
function Funnel({ cohort, steps }: { cohort: number; steps: Step[] }) {
    const base = Math.max(cohort, 1);

    return (
        <ol className="grid gap-1.5">
            {steps.map((step) => {
                const share = Math.round((step.total / base) * 100);

                return (
                    <li
                        key={step.key}
                        className={cn(
                            'grid grid-cols-[9rem_minmax(0,1fr)_auto] items-center gap-3 text-sm sm:grid-cols-[12rem_minmax(0,1fr)_9rem]',
                            step.stage && 'text-xs',
                        )}
                    >
                        <span
                            className={cn(
                                'truncate',
                                step.stage
                                    ? 'pl-4 text-muted-foreground'
                                    : 'font-medium',
                            )}
                        >
                            {step.stage
                                ? `Lolos ${lowerFirst(step.label)}`
                                : step.label}
                        </span>
                        <span
                            className={cn(
                                'relative rounded-sm bg-muted',
                                step.stage ? 'h-3' : 'h-5',
                            )}
                            aria-hidden
                        >
                            <span
                                className="absolute inset-y-0 left-0 rounded-sm bg-sky-600 dark:bg-sky-500"
                                style={{ width: `${Math.min(share, 100)}%` }}
                            />
                        </span>
                        <span className="text-right tabular-nums">
                            <span className="font-medium">{step.total}</span>
                            <span className="text-muted-foreground">
                                {' '}
                                ({share}%)
                            </span>
                            {(step.failed > 0 || step.pending > 0) && (
                                <span className="block text-[11px] text-muted-foreground">
                                    {[
                                        step.failed > 0 &&
                                            `${step.failed} gugur`,
                                        step.pending > 0 &&
                                            (step.key === 'berangkat'
                                                ? `${step.pending} dalam persiapan`
                                                : `${step.pending} menunggu`),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            )}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}

SelectionIndex.layout = {
    breadcrumbs: [{ title: 'Pelacak Seleksi', href: selectionIndex() }],
};
