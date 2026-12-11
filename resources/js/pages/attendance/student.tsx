import { Head } from '@inertiajs/react';
import { attendanceTone } from '@/components/lms/attendance';
import { percent } from '@/components/lms/format';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { index as attendanceIndex } from '@/routes/attendance';
import type { Option } from '@/types';

type Props = {
    summary: {
        rate30: number | null;
        rateAll: number | null;
        hours: number;
        counts: Record<string, number>;
        minPercent: number;
    };
    records: {
        id: number;
        date: string;
        time: string;
        type: string;
        unit: string | null;
        place: string;
        status: string;
        statusLabel: string;
        note: string | null;
    }[];
    statuses: Option<string>[];
};

export default function StudentAttendance({
    summary,
    records,
    statuses,
}: Props) {
    return (
        <>
            <Head title="Absensi saya" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Absensi saya"
                    description={`Kehadiran minimal ${summary.minPercent}% untuk bisa direkomendasikan ke seleksi.`}
                />
                <SampleNotice />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Kehadiran 30 hari"
                        value={
                            summary.rate30 === null
                                ? '—'
                                : percent(summary.rate30)
                        }
                        hint={
                            summary.rate30 !== null &&
                            summary.rate30 < summary.minPercent
                                ? 'Di bawah batas minimal'
                                : 'Pertahankan!'
                        }
                    />
                    <StatCard
                        label="Kehadiran total"
                        value={
                            summary.rateAll === null
                                ? '—'
                                : percent(summary.rateAll)
                        }
                        hint={statuses
                            .map(
                                (s) =>
                                    `${s.label} ${summary.counts[s.value] ?? 0}`,
                            )
                            .join(' · ')}
                    />
                    <StatCard
                        label="Jam belajar"
                        value={summary.hours}
                        hint="Dihitung dari sesi yang dihadiri"
                    />
                </div>

                <SectionCard
                    title={
                        records.length >= 60
                            ? 'Riwayat (60 sesi terakhir)'
                            : `Riwayat (${records.length} sesi)`
                    }
                    contentClassName="p-0"
                >
                    {records.length === 0 ? (
                        <EmptyState>Belum ada data absensi.</EmptyState>
                    ) : (
                        <ul className="divide-y">
                            {records.map((record) => (
                                <li
                                    key={record.id}
                                    className="flex items-center justify-between gap-3 px-4 py-2 text-sm"
                                >
                                    <div className="min-w-0">
                                        <div className="font-medium">
                                            {record.date}{' '}
                                            <span className="font-normal text-muted-foreground tabular-nums">
                                                {record.time}
                                            </span>
                                        </div>
                                        <div className="truncate text-xs text-muted-foreground">
                                            {record.unit ?? record.type} ·{' '}
                                            {record.place}
                                            {record.note && ` · ${record.note}`}
                                        </div>
                                    </div>
                                    <Pill tone={attendanceTone[record.status]}>
                                        {record.statusLabel}
                                    </Pill>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

StudentAttendance.layout = {
    breadcrumbs: [{ title: 'Absensi saya', href: attendanceIndex() }],
};
