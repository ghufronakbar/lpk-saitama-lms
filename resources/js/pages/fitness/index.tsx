import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, CircleAlert, ClipboardEdit } from 'lucide-react';
import { useState } from 'react';
import { NativeSelect } from '@/components/lms/form';
import { deltaText, formatMeasure, targetText } from '@/components/lms/fitness';
import type { Measure } from '@/components/lms/fitness';
import { MetIcon } from '@/components/lms/met-status';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    edit as fitnessEdit,
    index as fitnessIndex,
    show as fitnessShow,
} from '@/routes/fitness';
import type { Option } from '@/types';

type Cell = {
    value: number;
    date: string;
    delta: number | null;
    met: boolean | null;
} | null;

type Row = {
    id: number;
    nis: string;
    name: string;
    cells: Record<string, Cell>;
    math: {
        raw: number;
        max: number;
        passed: boolean | null;
        date: string | null;
    } | null;
};

type Props = {
    classrooms: Option<string>[];
    classroomId: string | null;
    classroomName: string | null;
    measures: Measure[];
    students: Row[];
    lastDate: string | null;
    mathRule: string;
};

/** The three tests that are taken every FMD Friday. */
const WEEKLY = 3;

export default function FitnessIndex({
    classrooms,
    classroomId,
    classroomName,
    measures,
    students,
    lastDate,
    mathRule,
}: Props) {
    const [onlyBehind, setOnlyBehind] = useState(false);
    const weekly = measures.slice(0, WEEKLY);

    const behind = (row: Row) =>
        weekly.some((m) => row.cells[m.type]?.met === false) ||
        row.math?.passed === false;

    const rows = onlyBehind ? students.filter(behind) : students;

    const metCount = (measure: Measure) =>
        students.filter((row) => row.cells[measure.type]?.met === true).length;
    const tested = (measure: Measure) =>
        students.filter((row) => row.cells[measure.type]).length;

    return (
        <>
            <Head title="Kebugaran (FMD)" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Kebugaran (FMD)"
                    description="Hasil tes fisik per kelas dibandingkan dengan target rule set. Kolom matematika diambil dari simulasi di mesin ujian."
                    action={
                        classroomId && (
                            <Button asChild>
                                <Link
                                    href={fitnessEdit({
                                        query: { kelas: classroomId },
                                    })}
                                >
                                    <ClipboardEdit aria-hidden />
                                    Input hasil tes
                                </Link>
                            </Button>
                        )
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
                            router.get(
                                fitnessIndex.url({
                                    query: { kelas: e.target.value },
                                }),
                                {},
                                { preserveState: false },
                            )
                        }
                    />
                    <label className="flex cursor-pointer items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={onlyBehind}
                            onChange={(e) => setOnlyBehind(e.target.checked)}
                            className="size-4 accent-primary"
                        />
                        Hanya yang belum memenuhi
                    </label>
                    {lastDate && (
                        <span className="text-sm text-muted-foreground">
                            Tes terakhir: {lastDate}
                        </span>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {weekly.map((measure) => (
                        <StatCard
                            key={measure.type}
                            label={`Memenuhi ${measure.short.toLowerCase()}`}
                            value={`${metCount(measure)}/${tested(measure)}`}
                            hint={`Target ${targetText(measure) ?? '—'}`}
                        />
                    ))}
                    <StatCard
                        label="Lulus simulasi matematika"
                        value={`${students.filter((r) => r.math?.passed).length}/${students.filter((r) => r.math).length}`}
                        hint={mathRule}
                    />
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="px-4 py-2 font-medium">
                                    Siswa{' '}
                                    {classroomName && `· ${classroomName}`}
                                </th>
                                {measures.map((measure) => (
                                    <th
                                        key={measure.type}
                                        className="px-3 py-2 font-medium"
                                    >
                                        {measure.short}
                                        <span className="block font-normal">
                                            {targetText(measure) ??
                                                measure.unit}
                                        </span>
                                    </th>
                                ))}
                                <th className="px-3 py-2 font-medium">
                                    Matematika
                                    <span className="block font-normal">
                                        simulasi terakhir
                                    </span>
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
                                            href={fitnessShow(row.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {row.name}
                                        </Link>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {row.nis}
                                        </div>
                                    </td>
                                    {measures.map((measure) => (
                                        <td
                                            key={measure.type}
                                            className="px-3 py-2"
                                        >
                                            <ValueCell
                                                measure={measure}
                                                cell={row.cells[measure.type]}
                                            />
                                        </td>
                                    ))}
                                    <td className="px-3 py-2">
                                        {row.math ? (
                                            <div className="flex items-center gap-1.5 tabular-nums">
                                                {row.math.raw}/{row.math.max}
                                                <MetIcon
                                                    met={row.math.passed}
                                                />
                                                <span className="text-xs text-muted-foreground">
                                                    {row.math.date}
                                                </span>
                                            </div>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {rows.length === 0 && (
                        <EmptyState>
                            {students.length === 0
                                ? 'Belum ada siswa aktif di kelas ini.'
                                : 'Semua siswa sudah memenuhi target.'}
                        </EmptyState>
                    )}
                </div>
                <p className="text-xs text-muted-foreground">
                    <CheckCircle2
                        className="inline size-3.5 text-emerald-600 dark:text-emerald-400"
                        aria-hidden
                    />{' '}
                    memenuhi target ·{' '}
                    <CircleAlert
                        className="inline size-3.5 text-amber-600 dark:text-amber-400"
                        aria-hidden
                    />{' '}
                    belum memenuhi. Angka kecil di bawah nilai adalah perubahan
                    dari tes sebelumnya.
                </p>
            </div>
        </>
    );
}

FitnessIndex.layout = {
    breadcrumbs: [{ title: 'Kebugaran (FMD)', href: fitnessIndex() }],
};

function ValueCell({ measure, cell }: { measure: Measure; cell: Cell }) {
    if (!cell) {
        return <span className="text-muted-foreground">—</span>;
    }

    const delta = cell.delta === null ? null : deltaText(measure, cell.delta);

    return (
        <div title={`Tes ${cell.date}`}>
            <div className="flex items-center gap-1.5 font-medium tabular-nums">
                {formatMeasure(measure, cell.value)}
                <MetIcon met={cell.met} />
            </div>
            {delta && (
                <div
                    className={cn(
                        'text-xs tabular-nums',
                        delta.better
                            ? 'text-emerald-700 dark:text-emerald-400'
                            : 'text-amber-700 dark:text-amber-400',
                    )}
                >
                    {delta.text}
                </div>
            )}
        </div>
    );
}
