import { Head, Link } from '@inertiajs/react';
import { Plus, UserRound } from 'lucide-react';
import {
    LetterCard,
    PointsDelta,
    RecordDialog,
    signed,
    StandingPill,
} from '@/components/lms/discipline';
import type {
    Letter,
    RuleOption,
    Standing,
    StudentOption,
} from '@/components/lms/discipline';
import {
    EmptyState,
    PageHeader,
    SectionCard,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { TrendChart } from '@/components/lms/trend-chart';
import type { TrendPoint } from '@/components/lms/trend-chart';
import { Button } from '@/components/ui/button';
import {
    index as disciplineIndex,
    show as disciplineShow,
} from '@/routes/discipline';
import { show as studentShow } from '@/routes/students';

type Props = {
    student: {
        id: number;
        nis: string;
        name: string;
        classroom: string | null;
        batch: string | null;
        livesInDorm: boolean;
    };
    isStaff: boolean;
    start: number;
    points: number;
    standing: Standing;
    thresholds: Record<string, number>;
    chart: TrendPoint[];
    timeline: {
        id: number;
        date: string;
        rule: string;
        type: string;
        points: number;
        balance: number;
        note: string | null;
        recorder: string | null;
    }[];
    letters: Letter[];
    options: {
        rules: RuleOption[];
        student: StudentOption;
        today: string;
    } | null;
    can: { decide: boolean; print: boolean };
};

export default function DisciplineShow({
    student,
    isStaff,
    start,
    points,
    standing,
    thresholds,
    chart,
    timeline,
    letters,
    options,
    can,
}: Props) {
    const violations = timeline.filter((item) => item.points < 0);
    const achievements = timeline.filter((item) => item.points > 0);

    return (
        <>
            <Head title={`Disiplin: ${student.name}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title={isStaff ? student.name : 'Poin disiplin saya'}
                    description={[
                        isStaff ? student.nis : null,
                        student.classroom && `Kelas ${student.classroom}`,
                        student.batch,
                        student.livesInDorm ? 'Tinggal di asrama' : null,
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
                                {options && (
                                    <RecordDialog
                                        trigger={
                                            <Button>
                                                <Plus aria-hidden />
                                                Catat poin
                                            </Button>
                                        }
                                        rules={options.rules}
                                        students={[options.student]}
                                        classrooms={[]}
                                        thresholds={thresholds}
                                        today={options.today}
                                        preselect={[options.student.value]}
                                    />
                                )}
                            </div>
                        )
                    }
                />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Saldo poin"
                        value={points}
                        hint={`mulai dari ${start}`}
                    />
                    <div className="flex flex-col gap-1 rounded-xl border bg-card p-4">
                        <span className="text-sm text-muted-foreground">
                            Status
                        </span>
                        <span>
                            <StandingPill standing={standing} />
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {standing.nextLevel
                                ? `${standing.toNext} poin lagi ke ${standing.nextLevel}`
                                : 'Sudah di ambang tertinggi'}
                        </span>
                    </div>
                    <StatCard
                        label="Pelanggaran"
                        value={violations.length}
                        hint={`${signed(violations.reduce((sum, v) => sum + v.points, 0))} poin`}
                    />
                    <StatCard
                        label="Prestasi"
                        value={achievements.length}
                        hint={`${signed(achievements.reduce((sum, v) => sum + v.points, 0))} poin`}
                    />
                </div>

                <SectionCard
                    title="Perjalanan saldo poin"
                    description="Saldo di akhir setiap hari ada catatan. Garis putus-putus adalah ambang SP dari rule set."
                >
                    <TrendChart
                        label="Saldo poin disiplin"
                        points={chart}
                        domain={[
                            Math.min(0, ...chart.map((p) => p.value)),
                            Math.max(start, ...chart.map((p) => p.value)),
                        ]}
                        references={Object.entries(thresholds).map(
                            ([level, at]) => ({
                                value: at,
                                label: `${level} ${at}`,
                            }),
                        )}
                    />
                </SectionCard>

                {letters.length > 0 && (
                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        {letters.map((letter) => (
                            <LetterCard
                                key={letter.id}
                                letter={letter}
                                canDecide={can.decide}
                                canPrint={can.print}
                                showStudent={false}
                            />
                        ))}
                    </div>
                )}

                <SectionCard title="Riwayat catatan" contentClassName="p-0">
                    {timeline.length === 0 ? (
                        <EmptyState>
                            Belum ada catatan. Saldo masih {start} poin.
                        </EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-4 py-2 font-medium">
                                            Tanggal
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Catatan
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Poin
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Saldo
                                        </th>
                                        {isStaff && (
                                            <th className="px-3 py-2 font-medium">
                                                Dicatat oleh
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {timeline.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-4 py-2 whitespace-nowrap">
                                                {item.date}
                                            </td>
                                            <td className="px-3 py-2">
                                                {item.rule}
                                                {item.note && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {item.note}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-2 text-right font-medium tabular-nums">
                                                <PointsDelta
                                                    points={item.points}
                                                />
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {item.balance}
                                            </td>
                                            {isStaff && (
                                                <td className="px-3 py-2 text-muted-foreground">
                                                    {item.recorder ?? '—'}
                                                </td>
                                            )}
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

DisciplineShow.layout = (props: Props) => ({
    breadcrumbs: props.isStaff
        ? [
              { title: 'Disiplin & Poin', href: disciplineIndex() },
              {
                  title: props.student.name,
                  href: disciplineShow(props.student.id),
              },
          ]
        : [{ title: 'Poin disiplin saya', href: disciplineIndex() }],
});
