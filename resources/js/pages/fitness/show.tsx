import { Head, Link } from '@inertiajs/react';
import { ClipboardEdit, UserRound } from 'lucide-react';
import {
    formatMeasure,
    meets,
    targetText,
    TIME_STEPS,
    withUnit,
} from '@/components/lms/fitness';
import type { Measure } from '@/components/lms/fitness';
import { MetPill } from '@/components/lms/met-status';
import {
    EmptyState,
    PageHeader,
    SectionCard,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { TrendChart } from '@/components/lms/trend-chart';
import type { TrendPoint } from '@/components/lms/trend-chart';
import { Button } from '@/components/ui/button';
import {
    edit as fitnessEdit,
    index as fitnessIndex,
    show as fitnessShow,
} from '@/routes/fitness';
import { result as attemptResult } from '@/routes/attempts';
import { show as studentShow } from '@/routes/students';

type Props = {
    student: {
        id: number;
        nis: string;
        name: string;
        classroom: string | null;
        classroomId: number | null;
        batch: string | null;
    };
    isStaff: boolean;
    measures: Measure[];
    series: Record<string, TrendPoint[]>;
    history: {
        date: string;
        values: Record<string, number>;
        recordedBy: string | null;
    }[];
    math: {
        rule: string;
        target: number;
        points: TrendPoint[];
        attempts: {
            id: number;
            title: string;
            date: string | null;
            raw: number;
            max: number;
            passed: boolean | null;
            mode: string;
        }[];
    };
};

export default function FitnessShow({
    student,
    isStaff,
    measures,
    series,
    history,
    math,
}: Props) {
    const weekly = measures.slice(0, 3);
    const body = measures.slice(3);
    const latest = (measure: Measure) => {
        const points = series[measure.type] ?? [];

        return points.length ? points[points.length - 1] : null;
    };

    return (
        <>
            <Head title={`Kebugaran: ${student.name}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title={isStaff ? student.name : 'Kebugaran saya'}
                    description={[
                        isStaff ? student.nis : null,
                        student.classroom && `Kelas ${student.classroom}`,
                        student.batch,
                        'Garis putus-putus adalah target dari rule set.',
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                    action={
                        isStaff && (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline">
                                    <Link href={studentShow(student.id)}>
                                        <UserRound aria-hidden />
                                        Profil siswa
                                    </Link>
                                </Button>
                                {student.classroomId && (
                                    <Button asChild>
                                        <Link
                                            href={fitnessEdit({
                                                query: {
                                                    kelas: student.classroomId,
                                                },
                                            })}
                                        >
                                            <ClipboardEdit aria-hidden />
                                            Input hasil tes
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        )
                    }
                />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    {measures.map((measure) => {
                        const point = latest(measure);

                        return (
                            <div
                                key={measure.type}
                                className="flex flex-col gap-1 rounded-xl border bg-card p-4"
                            >
                                <span className="text-sm text-muted-foreground">
                                    {measure.label}
                                </span>
                                <span className="text-2xl font-semibold tracking-tight">
                                    {point
                                        ? withUnit(measure, point.value)
                                        : '—'}
                                </span>
                                <span className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                    {point && (
                                        <MetPill
                                            met={meets(measure, point.value)}
                                        />
                                    )}
                                    target {targetText(measure) ?? '—'}
                                </span>
                            </div>
                        );
                    })}
                </div>

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {weekly.map((measure) => (
                        <SectionCard
                            key={measure.type}
                            title={measure.label}
                            description={`Target ${targetText(measure) ?? '—'}`}
                        >
                            <TrendChart
                                label={measure.label}
                                points={series[measure.type] ?? []}
                                lowerIsBetter={measure.lowerIsBetter}
                                format={(v) => formatMeasure(measure, v)}
                                steps={
                                    measure.kind === 'time'
                                        ? TIME_STEPS
                                        : undefined
                                }
                                references={
                                    measure.target !== null
                                        ? [
                                              {
                                                  value: measure.target,
                                                  label: `Target ${formatMeasure(measure, measure.target)}`,
                                              },
                                          ]
                                        : []
                                }
                            />
                        </SectionCard>
                    ))}
                    <SectionCard
                        title="Simulasi matematika"
                        description={`${math.rule}. Diambil dari mesin ujian.`}
                    >
                        <TrendChart
                            label="Jawaban benar simulasi matematika"
                            points={math.points}
                            references={[
                                {
                                    value: math.target,
                                    label: `Ambang ${math.target}`,
                                },
                            ]}
                        />
                    </SectionCard>
                </div>

                <SectionCard
                    title="Riwayat tes fisik"
                    description="Semua angka yang dipakai grafik di atas."
                    contentClassName="p-0"
                >
                    {history.length === 0 ? (
                        <EmptyState>Belum ada hasil tes.</EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-4 py-2 font-medium">
                                            Tanggal
                                        </th>
                                        {[...weekly, ...body].map((m) => (
                                            <th
                                                key={m.type}
                                                className="px-3 py-2 font-medium"
                                            >
                                                {m.short}
                                            </th>
                                        ))}
                                        {isStaff && (
                                            <th className="px-3 py-2 font-medium">
                                                Dicatat oleh
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {history.map((day) => (
                                        <tr
                                            key={day.date}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-4 py-2 whitespace-nowrap">
                                                {day.date}
                                            </td>
                                            {[...weekly, ...body].map((m) => {
                                                const value =
                                                    day.values[m.type];

                                                return (
                                                    <td
                                                        key={m.type}
                                                        className="px-3 py-2 tabular-nums"
                                                    >
                                                        {value === undefined ? (
                                                            <span className="text-muted-foreground">
                                                                —
                                                            </span>
                                                        ) : (
                                                            <span
                                                                className={
                                                                    meets(
                                                                        m,
                                                                        value,
                                                                    ) === false
                                                                        ? 'text-amber-700 dark:text-amber-400'
                                                                        : undefined
                                                                }
                                                            >
                                                                {formatMeasure(
                                                                    m,
                                                                    value,
                                                                )}
                                                            </span>
                                                        )}
                                                    </td>
                                                );
                                            })}
                                            {isStaff && (
                                                <td className="px-3 py-2 text-muted-foreground">
                                                    {day.recordedBy ?? '—'}
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>

                {math.attempts.length > 0 && (
                    <SectionCard
                        title="Simulasi matematika terakhir"
                        contentClassName="p-0"
                    >
                        <ul className="divide-y text-sm">
                            {math.attempts.map((attempt) => (
                                <li
                                    key={attempt.id}
                                    className="flex flex-wrap items-center justify-between gap-2 px-4 py-2"
                                >
                                    <Link
                                        href={attemptResult(attempt.id)}
                                        className="hover:underline"
                                    >
                                        {attempt.title}
                                    </Link>
                                    <span className="flex items-center gap-2">
                                        <span className="text-xs text-muted-foreground">
                                            {attempt.date}
                                            {attempt.mode === 'kertas' &&
                                                ' · kertas'}
                                        </span>
                                        <Pill
                                            tone={
                                                attempt.passed
                                                    ? 'good'
                                                    : 'critical'
                                            }
                                        >
                                            {attempt.raw}/{attempt.max} ·{' '}
                                            {attempt.passed
                                                ? 'Lulus'
                                                : 'Belum lulus'}
                                        </Pill>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>
                )}
            </div>
        </>
    );
}

FitnessShow.layout = (props: Props) => ({
    breadcrumbs: props.isStaff
        ? [
              {
                  title: 'Kebugaran (FMD)',
                  href: fitnessIndex({
                      query: props.student.classroomId
                          ? { kelas: props.student.classroomId }
                          : {},
                  }),
              },
              {
                  title: props.student.name,
                  href: fitnessShow(props.student.id),
              },
          ]
        : [{ title: 'Kebugaran saya', href: fitnessIndex() }],
});
