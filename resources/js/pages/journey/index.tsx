import { Head, Link, router } from '@inertiajs/react';
import { NativeSelect } from '@/components/lms/form';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { LifecycleBadge, Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { index as journeyIndex, show as journeyShow } from '@/routes/journey';
import type { Option } from '@/types';

type Row = {
    id: number;
    nis: string;
    name: string;
    batch: string | null;
    status: string;
    statusLabel: string;
    latest: { label: string; date: string | null } | null;
    placement: { label: string; value: string }[] | null;
    departedOn: string | null;
    certificates: string[];
    next: string | null;
};

type Props = {
    tab: 'perjalanan' | 'alumni';
    rows: Row[];
    counts: { status: string; label: string; total: number }[];
    batches: Option<string>[];
    batchId: string | null;
};

const TABS = [
    { value: 'perjalanan', label: 'Pasca-seleksi' },
    { value: 'alumni', label: 'Alumni' },
] as const;

export default function JourneyIndex({
    tab,
    rows,
    counts,
    batches,
    batchId,
}: Props) {
    const go = (query: Record<string, string | null>) =>
        router.get(
            journeyIndex.url({
                query: { tab, angkatan: batchId, ...query },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );

    return (
        <>
            <Head title="Perjalanan & Alumni" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Perjalanan & Alumni"
                    description="Siswa yang lolos seleksi dilacak sampai pulang: pendalaman materi, pelatihan Tahap I dan II, CoE, berangkat, di Jepang, lalu alumni."
                />
                <SampleNotice />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    {counts.map((count) => (
                        <StatCard
                            key={count.status}
                            label={count.label}
                            value={count.total}
                        />
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <div
                        className="inline-flex rounded-lg border p-0.5"
                        role="tablist"
                    >
                        {TABS.map((item) => (
                            <button
                                key={item.value}
                                type="button"
                                role="tab"
                                aria-selected={tab === item.value}
                                onClick={() => go({ tab: item.value })}
                                className={
                                    tab === item.value
                                        ? 'rounded-md bg-primary px-3 py-1 text-sm text-primary-foreground'
                                        : 'rounded-md px-3 py-1 text-sm hover:bg-muted'
                                }
                            >
                                {item.label}
                            </button>
                        ))}
                    </div>
                    <NativeSelect
                        aria-label="Angkatan"
                        className="w-auto"
                        options={batches}
                        placeholder="Semua angkatan"
                        value={batchId ?? ''}
                        onChange={(e) =>
                            go({ angkatan: e.target.value || null })
                        }
                    />
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="px-4 py-2 font-medium">Siswa</th>
                                <th className="px-3 py-2 font-medium">
                                    Status
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Tonggak terakhir
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Penempatan
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Sertifikat
                                </th>
                                {tab === 'perjalanan' && (
                                    <th className="px-3 py-2 font-medium">
                                        Berikutnya
                                    </th>
                                )}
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
                                            href={journeyShow(row.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {row.name}
                                        </Link>
                                        <div className="text-xs text-muted-foreground">
                                            <span className="font-mono">
                                                {row.nis}
                                            </span>
                                            {row.batch && ` · ${row.batch}`}
                                        </div>
                                    </td>
                                    <td className="px-3 py-2">
                                        <LifecycleBadge
                                            status={row.status}
                                            label={row.statusLabel}
                                        />
                                    </td>
                                    <td className="px-3 py-2">
                                        {row.latest ? (
                                            <>
                                                {row.latest.label}
                                                <div className="text-xs text-muted-foreground">
                                                    {row.latest.date}
                                                </div>
                                            </>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2 text-xs">
                                        {row.placement &&
                                        row.placement.length > 0 ? (
                                            row.placement
                                                .map((item) => item.value)
                                                .join(' · ')
                                        ) : (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        )}
                                        {row.departedOn && (
                                            <div className="text-muted-foreground">
                                                berangkat {row.departedOn}
                                            </div>
                                        )}
                                    </td>
                                    <td className="px-3 py-2">
                                        <div className="flex flex-wrap gap-1">
                                            {row.certificates.map(
                                                (certificate) => (
                                                    <Pill
                                                        key={certificate}
                                                        tone="info"
                                                    >
                                                        {certificate}
                                                    </Pill>
                                                ),
                                            )}
                                            {row.certificates.length === 0 && (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </div>
                                    </td>
                                    {tab === 'perjalanan' && (
                                        <td className="px-3 py-2 text-xs">
                                            {row.next ?? '—'}
                                        </td>
                                    )}
                                    <td className="px-3 py-2 text-right">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="ghost"
                                        >
                                            <Link href={journeyShow(row.id)}>
                                                Buka
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {rows.length === 0 && (
                        <EmptyState>
                            {tab === 'alumni'
                                ? 'Belum ada alumni.'
                                : 'Belum ada siswa yang lolos seleksi.'}
                        </EmptyState>
                    )}
                </div>
            </div>
        </>
    );
}

JourneyIndex.layout = {
    breadcrumbs: [{ title: 'Perjalanan & Alumni', href: journeyIndex() }],
};
