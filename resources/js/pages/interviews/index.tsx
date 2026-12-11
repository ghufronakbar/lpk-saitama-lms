import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { NativeSelect } from '@/components/lms/form';
import { average, ResultPill, ScoreBars } from '@/components/lms/interview';
import type { Criterion, InterviewSummary } from '@/components/lms/interview';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    create as createInterview,
    edit as editInterview,
    index as interviewsIndex,
} from '@/routes/interviews';
import type { Option } from '@/types';

type Props = {
    classrooms: Option<string>[];
    classroomId: string | null;
    classroomName: string | null;
    criteria: Criterion[];
    ruleText: string;
    students: {
        id: number;
        nis: string;
        name: string;
        count: number;
        first: number | null;
        latest: InterviewSummary | null;
    }[];
    recent: (InterviewSummary & {
        student: string;
        nis: string;
        interviewer: string | null;
        canEdit: boolean;
    })[];
};

export default function InterviewsIndex({
    classrooms,
    classroomId,
    classroomName,
    criteria,
    ruleText,
    students,
    recent,
}: Props) {
    const interviewed = students.filter((s) => s.latest);
    const ready = interviewed.filter((s) => s.latest?.result === 'siap');
    const classAverage =
        interviewed.reduce((sum, s) => sum + (s.latest?.average ?? 0), 0) /
        Math.max(1, interviewed.length);

    return (
        <>
            <Head title="Wawancara Tiruan" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Wawancara Tiruan"
                    description={`Guru menilai enam kriteria dengan skala 1–5 memakai rubrik. ${ruleText} (rule set).`}
                    action={
                        <Button asChild>
                            <Link href={createInterview()}>
                                <Plus aria-hidden />
                                Nilai wawancara
                            </Link>
                        </Button>
                    }
                />
                <SampleNotice />

                <NativeSelect
                    aria-label="Kelas"
                    className="w-auto self-start"
                    options={classrooms}
                    value={classroomId ?? ''}
                    onChange={(e) =>
                        router.get(
                            interviewsIndex.url({
                                query: { kelas: e.target.value },
                            }),
                        )
                    }
                />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Sudah diwawancara"
                        value={`${interviewed.length}/${students.length}`}
                        hint={
                            classroomName ? `Kelas ${classroomName}` : undefined
                        }
                    />
                    <StatCard
                        label="Siap (sesi terakhir)"
                        value={ready.length}
                    />
                    <StatCard
                        label="Perlu latihan"
                        value={interviewed.length - ready.length}
                    />
                    <StatCard
                        label="Rata-rata kelas"
                        value={interviewed.length ? average(classAverage) : '—'}
                        hint="dari sesi terakhir tiap siswa"
                    />
                </div>

                <div className="grid grid-cols-1 gap-4 xl:grid-cols-[3fr_2fr]">
                    <SectionCard
                        title={`Siswa${classroomName ? ` · ${classroomName}` : ''}`}
                        contentClassName="p-0"
                    >
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-4 py-2 font-medium">
                                            Siswa
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Sesi
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Terakhir
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Hasil
                                        </th>
                                        <th className="px-3 py-2" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {students.map((student) => {
                                        const change =
                                            student.first !== null &&
                                            student.latest
                                                ? student.latest.average -
                                                  student.first
                                                : null;

                                        return (
                                            <tr
                                                key={student.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-4 py-2">
                                                    <div className="font-medium">
                                                        {student.name}
                                                    </div>
                                                    <div className="font-mono text-xs text-muted-foreground">
                                                        {student.nis}
                                                    </div>
                                                </td>
                                                <td className="px-3 py-2 tabular-nums">
                                                    {student.count}
                                                </td>
                                                <td className="px-3 py-2 whitespace-nowrap">
                                                    {student.latest?.date ?? (
                                                        <span className="text-muted-foreground">
                                                            Belum pernah
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2">
                                                    {student.latest && (
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            <ResultPill
                                                                result={
                                                                    student
                                                                        .latest
                                                                        .result
                                                                }
                                                                value={
                                                                    student
                                                                        .latest
                                                                        .average
                                                                }
                                                            />
                                                            {change !== null &&
                                                                Math.abs(
                                                                    change,
                                                                ) >= 0.01 && (
                                                                    <span
                                                                        className={cn(
                                                                            'text-xs tabular-nums',
                                                                            change >
                                                                                0
                                                                                ? 'text-emerald-700 dark:text-emerald-400'
                                                                                : 'text-amber-700 dark:text-amber-400',
                                                                        )}
                                                                    >
                                                                        {change >
                                                                        0
                                                                            ? '+'
                                                                            : '−'}
                                                                        {average(
                                                                            Math.abs(
                                                                                change,
                                                                            ),
                                                                        )}{' '}
                                                                        dari
                                                                        sesi
                                                                        pertama
                                                                    </span>
                                                                )}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2 text-right">
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={createInterview(
                                                                {
                                                                    query: {
                                                                        siswa: student.id,
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            Nilai
                                                        </Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                            {students.length === 0 && (
                                <EmptyState>
                                    Belum ada siswa aktif di kelas ini.
                                </EmptyState>
                            )}
                        </div>
                    </SectionCard>

                    <SectionCard title="Sesi terbaru" contentClassName="p-0">
                        {recent.length === 0 ? (
                            <EmptyState>
                                Belum ada wawancara di kelas ini.
                            </EmptyState>
                        ) : (
                            <ul className="divide-y">
                                {recent.map((session) => (
                                    <li
                                        key={session.id}
                                        className="space-y-2 px-4 py-3"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <div className="text-sm font-medium">
                                                    {session.student}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {session.date}
                                                    {session.interviewer &&
                                                        ` · ${session.interviewer}`}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <ResultPill
                                                    result={session.result}
                                                    value={session.average}
                                                />
                                                {session.canEdit && (
                                                    <Button
                                                        asChild
                                                        size="icon"
                                                        variant="ghost"
                                                        className="size-7"
                                                    >
                                                        <Link
                                                            href={editInterview(
                                                                session.id,
                                                            )}
                                                            aria-label="Ubah"
                                                        >
                                                            <Pencil
                                                                aria-hidden
                                                            />
                                                        </Link>
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                        <ScoreBars
                                            criteria={criteria}
                                            scores={session.scores}
                                        />
                                        {session.feedback && (
                                            <p className="text-xs text-muted-foreground">
                                                {session.feedback}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>
                </div>
            </div>
        </>
    );
}

InterviewsIndex.layout = {
    breadcrumbs: [{ title: 'Wawancara Tiruan', href: interviewsIndex() }],
};
