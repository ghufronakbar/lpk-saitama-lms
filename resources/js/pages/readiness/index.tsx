import { Head, Link, router } from '@inertiajs/react';
import { NativeSelect } from '@/components/lms/form';
import {
    IndicatorPill,
    INDICATOR_LABEL,
    ItemIcon,
} from '@/components/lms/readiness';
import type { Indicator, ItemStatus } from '@/components/lms/readiness';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { LifecycleBadge, Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    index as readinessIndex,
    show as readinessShow,
} from '@/routes/readiness';
import type { Option } from '@/types';

type Row = {
    id: number;
    nis: string;
    name: string;
    status: string;
    statusLabel: string;
    overall: Indicator;
    items: { key: string; label: string; status: ItemStatus; value: string }[];
    review: {
        decision: string;
        decisionLabel: string;
        by: string | null;
        at: string;
    } | null;
};

type Props = {
    classrooms: Option<string>[];
    classroomId: string | null;
    indicator: Indicator | null;
    items: Record<string, string>;
    rows: Row[];
    counts: {
        total: number;
        hijau: number;
        kuning: number;
        merah: number;
        recommended: number;
        undecided: number;
    };
    ruleSet: string | null;
};

const SHORT: Record<string, string> = {
    simulasi_matematika: 'Matematika',
    kebugaran: 'Fisik',
    tryout_bahasa: 'Bahasa',
    wawancara: 'Wawancara',
    kehadiran: 'Hadir',
    poin_disiplin: 'Poin',
    dokumen: 'Dokumen',
    pra_mcu: 'Pra-MCU',
};

export default function ReadinessIndex({
    classrooms,
    classroomId,
    indicator,
    items,
    rows,
    counts,
    ruleSet,
}: Props) {
    const go = (query: Record<string, string | null>) =>
        router.get(
            readinessIndex.url({
                query: { kelas: classroomId, indikator: indicator, ...query },
            }),
            {},
            { preserveState: false, preserveScroll: true },
        );

    const filters: { value: Indicator | null; label: string; total: number }[] =
        [
            { value: null, label: 'Semua', total: counts.total },
            ...(['hijau', 'kuning', 'merah'] as Indicator[]).map((value) => ({
                value,
                label: INDICATOR_LABEL[value],
                total: counts[value],
            })),
        ];

    return (
        <>
            <Head title="Kesiapan Seleksi" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Kesiapan Seleksi"
                    description={
                        <>
                            Indikator dihitung otomatis dari rule set
                            {ruleSet ? ` “${ruleSet}”` : ''}. Sistem hanya
                            memberi tanda; guru atau pimpinan yang memutuskan
                            rekomendasi, dengan alasan yang tercatat.
                        </>
                    }
                />
                <SampleNotice />

                <div className="flex flex-wrap items-center gap-3">
                    <NativeSelect
                        aria-label="Kelas"
                        className="w-auto"
                        options={classrooms}
                        value={classroomId ?? ''}
                        onChange={(e) =>
                            go({ kelas: e.target.value, indikator: null })
                        }
                    />
                    <div
                        className="flex flex-wrap gap-1.5"
                        role="group"
                        aria-label="Saring indikator"
                    >
                        {filters.map((filter) => (
                            <Button
                                key={filter.label}
                                size="sm"
                                variant={
                                    indicator === filter.value
                                        ? 'default'
                                        : 'outline'
                                }
                                aria-pressed={indicator === filter.value}
                                onClick={() => go({ indikator: filter.value })}
                            >
                                {filter.label}
                                <span className="tabular-nums opacity-70">
                                    {filter.total}
                                </span>
                            </Button>
                        ))}
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Indikator hijau"
                        value={`${counts.hijau}/${counts.total}`}
                        hint="Semua butir terpenuhi"
                    />
                    <StatCard
                        label="Kuning atau merah"
                        value={`${counts.kuning} / ${counts.merah}`}
                        hint="Perlu perhatian / belum memenuhi"
                    />
                    <StatCard
                        label="Direkomendasikan"
                        value={counts.recommended}
                        hint="Keputusan terakhir guru/pimpinan"
                    />
                    <StatCard
                        label="Belum diputuskan"
                        value={counts.undecided}
                        hint="Belum pernah ditinjau"
                    />
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="px-4 py-2 font-medium">Siswa</th>
                                <th className="px-3 py-2 font-medium">
                                    Indikator
                                </th>
                                {Object.entries(items).map(([key, label]) => (
                                    <th
                                        key={key}
                                        className="px-1.5 py-2 text-center font-medium"
                                        title={label}
                                    >
                                        {SHORT[key] ?? label}
                                    </th>
                                ))}
                                <th className="px-3 py-2 font-medium">
                                    Keputusan
                                </th>
                                <th className="px-3 py-2">
                                    <span className="sr-only">Aksi</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr
                                    key={row.id}
                                    className="border-b last:border-0 hover:bg-muted/40"
                                >
                                    <td className="px-4 py-2">
                                        <Link
                                            href={readinessShow(row.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {row.name}
                                        </Link>
                                        <div className="flex items-center gap-2 font-mono text-xs text-muted-foreground">
                                            {row.nis}
                                            {row.status !== 'aktif' && (
                                                <LifecycleBadge
                                                    status={row.status}
                                                    label={row.statusLabel}
                                                />
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-3 py-2">
                                        <IndicatorPill
                                            indicator={row.overall}
                                        />
                                    </td>
                                    {row.items.map((item) => (
                                        <td
                                            key={item.key}
                                            className="px-1.5 py-2"
                                        >
                                            <ItemIcon
                                                item={item}
                                                className="mx-auto"
                                            />
                                        </td>
                                    ))}
                                    <td className="px-3 py-2 text-xs">
                                        {row.review ? (
                                            <>
                                                <Pill
                                                    tone={
                                                        row.review.decision ===
                                                        'direkomendasikan'
                                                            ? 'good'
                                                            : 'warning'
                                                    }
                                                >
                                                    {row.review.decisionLabel}
                                                </Pill>
                                                <span className="mt-0.5 block text-muted-foreground">
                                                    {row.review.by} ·{' '}
                                                    {row.review.at}
                                                </span>
                                            </>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                Belum diputuskan
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2 text-right">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="ghost"
                                        >
                                            <Link href={readinessShow(row.id)}>
                                                Tinjau
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {rows.length === 0 && (
                        <EmptyState>
                            {counts.total === 0
                                ? 'Belum ada siswa aktif di kelas ini.'
                                : 'Tidak ada siswa dengan indikator ini.'}
                        </EmptyState>
                    )}
                </div>
                <Legend />
            </div>
        </>
    );
}

function Legend() {
    const entries: [ItemStatus, string][] = [
        ['good', 'memenuhi'],
        ['warning', 'perlu perhatian'],
        ['bad', 'belum memenuhi'],
        ['none', 'tidak dinilai (tidak ada ambang di rule set)'],
    ];

    return (
        <p
            className={cn(
                'flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground',
            )}
        >
            {entries.map(([status, text]) => (
                <span key={status} className="inline-flex items-center gap-1">
                    <ItemIcon item={{ label: text, status, value: '' }} />
                    {text}
                </span>
            ))}
            <span>
                Merah bila ada butir yang belum memenuhi, kuning bila ada yang
                perlu perhatian.
            </span>
        </p>
    );
}

ReadinessIndex.layout = {
    breadcrumbs: [{ title: 'Kesiapan Seleksi', href: readinessIndex() }],
};
