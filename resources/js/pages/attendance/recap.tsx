import { Form, Head, Link } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { attendanceTone } from '@/components/lms/attendance';
import { NativeSelect } from '@/components/lms/form';
import { percent } from '@/components/lms/format';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index as attendanceIndex, recap } from '@/routes/attendance';
import { show as showStudent } from '@/routes/students';
import type { Option } from '@/types';

type Row = {
    id: number;
    nis: string;
    name: string;
    hadir: number;
    terlambat: number;
    izin: number;
    sakit: number;
    alpa: number;
    recorded: number;
    missing: number;
    rate: number | null;
    hours: number;
    isLow: boolean;
};

type Props = {
    choices: Option<string>[];
    filters: { kelas: string; dari: string; sampai: string };
    title: string;
    period: string;
    stats: {
        sessions: number;
        held: number;
        hours: number;
        rate: number | null;
        minPercent: number;
    };
    rows: Row[];
    statuses: Option<string>[];
};

export default function AttendanceRecap({
    choices,
    filters,
    title,
    period,
    stats,
    rows,
    statuses,
}: Props) {
    const low = rows.filter((row) => row.isLow).length;

    return (
        <>
            <Head title={`Rekap absensi ${title}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Rekap kehadiran"
                    description={`${title} · ${period}. Persentase = hadir + terlambat dibanding sesi yang diabsen. Jam belajar dari sesi yang dihadiri (K-006).`}
                    action={
                        <Button asChild variant="outline">
                            <a
                                href={recap.url({
                                    query: { ...filters, format: 'csv' },
                                })}
                            >
                                <Download aria-hidden />
                                Unduh CSV
                            </a>
                        </Button>
                    }
                />
                <SampleNotice />

                <Form
                    {...recap.form()}
                    options={{ preserveScroll: true }}
                    className="flex flex-wrap items-end gap-2"
                >
                    <label className="grid gap-1 text-xs text-muted-foreground">
                        Kelas
                        <NativeSelect
                            name="kelas"
                            options={choices}
                            defaultValue={filters.kelas}
                            className="w-auto min-w-44"
                        />
                    </label>
                    <label className="grid gap-1 text-xs text-muted-foreground">
                        Dari
                        <Input
                            type="date"
                            name="dari"
                            defaultValue={filters.dari}
                            className="w-auto"
                        />
                    </label>
                    <label className="grid gap-1 text-xs text-muted-foreground">
                        Sampai
                        <Input
                            type="date"
                            name="sampai"
                            defaultValue={filters.sampai}
                            className="w-auto"
                        />
                    </label>
                    <Button type="submit" variant="secondary">
                        Tampilkan
                    </Button>
                </Form>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Sesi"
                        value={stats.sessions}
                        hint={`${stats.held} sudah diabsen`}
                    />
                    <StatCard
                        label="Jam pelajaran"
                        value={stats.hours}
                        hint="Dari sesi yang sudah diabsen"
                    />
                    <StatCard
                        label="Rata-rata kehadiran"
                        value={stats.rate === null ? '—' : percent(stats.rate)}
                        hint={`Batas minimal ${stats.minPercent}% (rule set)`}
                    />
                    <StatCard
                        label="Di bawah batas"
                        value={low}
                        hint={
                            low > 0
                                ? 'Perlu perhatian wali kelas'
                                : 'Semua aman'
                        }
                    />
                </div>

                <SectionCard title="Per siswa" contentClassName="p-0">
                    {rows.length === 0 ? (
                        <EmptyState>Belum ada data absensi.</EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="border-b text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2.5 text-left font-medium">
                                            Siswa
                                        </th>
                                        {statuses.map((status) => (
                                            <th
                                                key={status.value}
                                                className="px-2 py-2.5 text-right font-medium"
                                            >
                                                {status.label}
                                            </th>
                                        ))}
                                        <th className="px-2 py-2.5 text-right font-medium">
                                            Belum
                                        </th>
                                        <th className="px-4 py-2.5 text-right font-medium">
                                            Kehadiran
                                        </th>
                                        <th className="px-4 py-2.5 text-right font-medium">
                                            Jam
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {rows.map((row) => (
                                        <tr
                                            key={row.id}
                                            className={cn(
                                                row.isLow &&
                                                    'bg-rose-50/60 dark:bg-rose-950/20',
                                            )}
                                        >
                                            <td className="px-4 py-2">
                                                <Link
                                                    href={showStudent(row.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {row.name}
                                                </Link>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {row.nis}
                                                </div>
                                            </td>
                                            {statuses.map((status) => {
                                                const value = row[
                                                    status.value as keyof Row
                                                ] as number;

                                                return (
                                                    <td
                                                        key={status.value}
                                                        className="px-2 py-2 text-right tabular-nums"
                                                    >
                                                        {value > 0 &&
                                                        status.value !==
                                                            'hadir' ? (
                                                            <Pill
                                                                tone={
                                                                    attendanceTone[
                                                                        status
                                                                            .value
                                                                    ]
                                                                }
                                                            >
                                                                {value}
                                                            </Pill>
                                                        ) : (
                                                            <span
                                                                className={cn(
                                                                    value ===
                                                                        0 &&
                                                                        'text-muted-foreground/60',
                                                                )}
                                                            >
                                                                {value}
                                                            </span>
                                                        )}
                                                    </td>
                                                );
                                            })}
                                            <td className="px-2 py-2 text-right text-muted-foreground tabular-nums">
                                                {row.missing || ''}
                                            </td>
                                            <td className="px-4 py-2 text-right font-medium tabular-nums">
                                                {row.rate === null ? (
                                                    '—'
                                                ) : (
                                                    <span
                                                        className={cn(
                                                            row.isLow &&
                                                                'text-rose-700 dark:text-rose-400',
                                                        )}
                                                    >
                                                        {percent(row.rate)}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-2 text-right tabular-nums">
                                                {row.hours}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

AttendanceRecap.layout = {
    breadcrumbs: [
        { title: 'Absensi', href: attendanceIndex() },
        { title: 'Rekap kehadiran', href: recap() },
    ],
};
