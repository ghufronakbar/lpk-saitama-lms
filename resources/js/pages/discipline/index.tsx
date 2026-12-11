import { Head, Link, router } from '@inertiajs/react';
import { BookOpenCheck, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    LetterCard,
    PointsBar,
    PointsDelta,
    RecordDialog,
    StandingPill,
} from '@/components/lms/discipline';
import type {
    Letter,
    RuleOption,
    Standing,
    StudentOption,
} from '@/components/lms/discipline';
import { NativeSelect } from '@/components/lms/form';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    destroy as destroyRecord,
    index as disciplineIndex,
    show as disciplineShow,
} from '@/routes/discipline';
import { index as rulesIndex } from '@/routes/discipline-rules';
import type { Option } from '@/types';

type Tab = 'saldo' | 'sp' | 'catatan';

type Props = {
    filters: { kelas: string; tab: Tab };
    students: {
        id: number;
        nis: string;
        name: string;
        classroom: string | null;
        classroomId: number | null;
        livesInDorm: boolean;
        points: number;
        standing: Standing;
        lastRecord: string | null;
        letters: { level: string; status: string }[];
    }[];
    letters: Letter[];
    records: {
        id: number;
        date: string;
        studentId: number;
        student: string;
        nis: string;
        rule: string;
        type: string;
        points: number;
        note: string | null;
        recorder: string | null;
        canDelete: boolean;
    }[];
    summary: {
        start: number;
        thresholds: Record<string, number>;
        atThreshold: number;
        pending: number;
        students: number;
    };
    options: {
        classrooms: Option<string>[];
        rules: RuleOption[];
        students: StudentOption[];
        today: string;
    };
    can: { decide: boolean; manageCatalog: boolean; dormOnly: boolean };
};

export default function DisciplineIndex({
    filters,
    students,
    letters,
    records,
    summary,
    options,
    can,
}: Props) {
    const [tab, setTab] = useState<Tab>(filters.tab);
    const thresholdText = Object.entries(summary.thresholds)
        .map(([level, at]) => `${level} ≤ ${at}`)
        .join(' · ');

    const switchTab = (next: Tab) => {
        setTab(next);
        window.history.replaceState(
            window.history.state,
            '',
            disciplineIndex.url({
                query: {
                    ...(filters.kelas ? { kelas: filters.kelas } : {}),
                    tab: next,
                },
            }),
        );
    };

    const tabs: { key: Tab; label: string; count?: number }[] = [
        { key: 'saldo', label: 'Saldo poin' },
        { key: 'sp', label: 'Surat peringatan', count: summary.pending },
        { key: 'catatan', label: 'Catatan terbaru' },
    ];

    return (
        <>
            <Head title="Disiplin & Poin" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Disiplin & Poin"
                    description={`Setiap siswa mulai dengan ${summary.start} poin. Pelanggaran mengurangi, prestasi menambah. Saat poin mencapai ambang (${thresholdText}), SP diusulkan otomatis dan disetujui pimpinan.`}
                    action={
                        <div className="flex flex-wrap gap-2">
                            {can.manageCatalog && (
                                <Button asChild variant="outline">
                                    <Link href={rulesIndex()}>
                                        <BookOpenCheck aria-hidden />
                                        Katalog poin
                                    </Link>
                                </Button>
                            )}
                            <RecordDialog
                                trigger={
                                    <Button>
                                        <Plus aria-hidden />
                                        Catat poin
                                    </Button>
                                }
                                rules={options.rules}
                                students={options.students}
                                classrooms={options.classrooms}
                                thresholds={summary.thresholds}
                                today={options.today}
                            />
                        </div>
                    }
                />
                <SampleNotice />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label={can.dormOnly ? 'Penghuni asrama' : 'Siswa aktif'}
                        value={summary.students}
                    />
                    <StatCard
                        label="Di ambang SP"
                        value={summary.atThreshold}
                        hint={thresholdText}
                    />
                    <StatCard
                        label="SP menunggu persetujuan"
                        value={summary.pending}
                        hint={
                            can.decide
                                ? 'Anda yang memutuskan'
                                : 'Diputuskan pimpinan'
                        }
                    />
                    <StatCard
                        label="Poin awal"
                        value={summary.start}
                        hint="dari rule set program"
                    />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div
                        role="tablist"
                        aria-label="Tampilan"
                        className="inline-flex rounded-lg border bg-muted/40 p-0.5"
                    >
                        {tabs.map((item) => (
                            <button
                                key={item.key}
                                type="button"
                                role="tab"
                                aria-selected={tab === item.key}
                                onClick={() => switchTab(item.key)}
                                className={cn(
                                    'flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm',
                                    tab === item.key
                                        ? 'bg-background font-medium shadow-xs'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {item.label}
                                {item.count ? (
                                    <span className="rounded-full bg-amber-100 px-1.5 text-xs font-semibold text-amber-900 dark:bg-amber-900 dark:text-amber-100">
                                        {item.count}
                                    </span>
                                ) : null}
                            </button>
                        ))}
                    </div>
                    {!can.dormOnly && (
                        <NativeSelect
                            aria-label="Kelas"
                            className="w-auto"
                            placeholder="Semua kelas"
                            value={filters.kelas}
                            options={[
                                ...options.classrooms,
                                { value: 'asrama', label: 'Penghuni asrama' },
                            ]}
                            onChange={(e) =>
                                router.get(
                                    disciplineIndex.url({
                                        query: {
                                            kelas: e.target.value,
                                            tab,
                                        },
                                    }),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        />
                    )}
                </div>

                {tab === 'saldo' && (
                    <div className="overflow-x-auto rounded-xl border bg-card">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2 font-medium">
                                        Siswa
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Kelas
                                    </th>
                                    <th className="w-56 px-3 py-2 font-medium">
                                        Poin
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        SP
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Catatan terakhir
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {students.map((student) => (
                                    <tr
                                        key={student.id}
                                        className="border-b last:border-0 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-2">
                                            <Link
                                                href={disciplineShow(
                                                    student.id,
                                                )}
                                                className="font-medium hover:underline"
                                            >
                                                {student.name}
                                            </Link>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {student.nis}
                                            </div>
                                        </td>
                                        <td className="px-3 py-2">
                                            {student.classroom ?? '—'}
                                            {student.livesInDorm && (
                                                <span className="block text-xs text-muted-foreground">
                                                    asrama
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <PointsBar
                                                points={student.points}
                                                start={summary.start}
                                                thresholds={summary.thresholds}
                                            />
                                        </td>
                                        <td className="px-3 py-2">
                                            <StandingPill
                                                standing={student.standing}
                                            />
                                            {student.standing.toNext !== null &&
                                                student.standing.toNext <=
                                                    5 && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {
                                                            student.standing
                                                                .toNext
                                                        }{' '}
                                                        poin lagi ke{' '}
                                                        {
                                                            student.standing
                                                                .nextLevel
                                                        }
                                                    </span>
                                                )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <div className="flex flex-wrap gap-1">
                                                {student.letters.map(
                                                    (letter) => (
                                                        <Pill
                                                            key={letter.level}
                                                            tone={
                                                                letter.status ===
                                                                'diajukan'
                                                                    ? 'warning'
                                                                    : 'critical'
                                                            }
                                                        >
                                                            {letter.level}
                                                            {letter.status ===
                                                                'diajukan' &&
                                                                ' · usulan'}
                                                        </Pill>
                                                    ),
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-3 py-2 text-muted-foreground">
                                            {student.lastRecord ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {students.length === 0 && (
                            <EmptyState>Tidak ada siswa.</EmptyState>
                        )}
                    </div>
                )}

                {tab === 'sp' &&
                    (letters.length === 0 ? (
                        <EmptyState>Belum ada surat peringatan.</EmptyState>
                    ) : (
                        <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                            {letters.map((letter) => (
                                <LetterCard
                                    key={letter.id}
                                    letter={letter}
                                    canDecide={can.decide}
                                    canPrint
                                />
                            ))}
                        </div>
                    ))}

                {tab === 'catatan' && (
                    <div className="overflow-x-auto rounded-xl border bg-card">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2 font-medium">
                                        Tanggal
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Siswa
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Catatan
                                    </th>
                                    <th className="px-3 py-2 text-right font-medium">
                                        Poin
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Dicatat oleh
                                    </th>
                                    <th className="px-3 py-2" />
                                </tr>
                            </thead>
                            <tbody>
                                {records.map((record) => (
                                    <tr
                                        key={record.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-2 whitespace-nowrap">
                                            {record.date}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Link
                                                href={disciplineShow(
                                                    record.studentId,
                                                )}
                                                className="hover:underline"
                                            >
                                                {record.student}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2">
                                            {record.rule}
                                            {record.note && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {record.note}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2 text-right font-medium tabular-nums">
                                            <PointsDelta
                                                points={record.points}
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-muted-foreground">
                                            {record.recorder ?? '—'}
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            {record.canDelete && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-7"
                                                    aria-label="Hapus catatan"
                                                    onClick={() => {
                                                        if (
                                                            window.confirm(
                                                                `Hapus catatan "${record.rule}" untuk ${record.student}?`,
                                                            )
                                                        ) {
                                                            router.delete(
                                                                destroyRecord.url(
                                                                    record.id,
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <Trash2 aria-hidden />
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {records.length === 0 && (
                            <EmptyState>Belum ada catatan.</EmptyState>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

DisciplineIndex.layout = {
    breadcrumbs: [{ title: 'Disiplin & Poin', href: disciplineIndex() }],
};
