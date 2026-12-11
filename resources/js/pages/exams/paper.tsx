import { Head, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { PageHeader } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    index as examsIndex,
    paper as paperScores,
    show as showExam,
} from '@/routes/exams';
import { update as updatePaper } from '@/routes/exams/paper';

type Props = {
    exam: {
        id: number;
        title: string;
        audience: string;
        modeLabel: string;
        passRule: string | null;
    };
    sections: {
        index: number;
        name: string;
        count: number;
        pointsPerQuestion: number;
    }[];
    students: {
        id: number;
        nis: string;
        name: string;
        scores: string[];
        percent: number | null;
        passed: boolean | null;
    }[];
    cbtStudents: number[];
};

/**
 * Paper results (K-021): the teacher types the number of correct answers
 * per section from the checked answer sheets. Clearing a row removes that
 * student's paper result.
 */
export default function PaperScores({
    exam,
    sections,
    students,
    cbtStudents,
}: Props) {
    const form = useForm<{ scores: Record<number, string[]> }>({
        scores: Object.fromEntries(students.map((s) => [s.id, s.scores])),
    });
    const errors = form.errors as Record<string, string | undefined>;
    const total = sections.reduce((sum, s) => sum + s.count, 0);

    const setScore = (studentId: number, position: number, value: string) =>
        form.setData('scores', {
            ...form.data.scores,
            [studentId]: form.data.scores[studentId].map((v, i) =>
                i === position ? value.replace(/\D/g, '') : v,
            ),
        });

    // Enter moves down the column, like a spreadsheet.
    const onKeyDown = (
        event: React.KeyboardEvent<HTMLInputElement>,
        row: number,
        column: number,
    ) => {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        document
            .querySelector<HTMLInputElement>(
                `[data-cell="${row + 1}-${column}"]`,
            )
            ?.focus();
    };

    return (
        <>
            <Head title={`Nilai kertas: ${exam.title}`} />
            <form
                className="flex flex-1 flex-col gap-4 p-4 md:p-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(updatePaper.url(exam.id), {
                        preserveScroll: true,
                    });
                }}
            >
                <PageHeader
                    title="Nilai ujian kertas"
                    description={`${exam.title} · ${exam.audience}. Isi jumlah jawaban benar per bagian dari lembar jawaban yang sudah dikoreksi. Kosongkan satu baris untuk menghapus nilai kertas siswa itu. ${exam.passRule ?? ''}`}
                    action={
                        <Button type="submit" disabled={form.processing}>
                            <Save aria-hidden />
                            Simpan nilai
                        </Button>
                    }
                />

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="px-4 py-2 font-medium">Siswa</th>
                                {sections.map((section) => (
                                    <th
                                        key={section.index}
                                        className="px-2 py-2 text-center font-medium"
                                    >
                                        {section.name}
                                        <span className="block font-normal">
                                            maks. {section.count}
                                        </span>
                                    </th>
                                ))}
                                <th className="px-4 py-2 text-right font-medium">
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {students.map((student, row) => {
                                const values = form.data.scores[student.id];
                                const filled = values.some((v) => v !== '');
                                const correct = values.reduce(
                                    (sum, v) => sum + (Number(v) || 0),
                                    0,
                                );

                                return (
                                    <tr
                                        key={student.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-1.5">
                                            <div className="font-medium">
                                                {student.name}
                                            </div>
                                            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                                <span className="font-mono">
                                                    {student.nis}
                                                </span>
                                                {cbtStudents.includes(
                                                    student.id,
                                                ) && (
                                                    <Pill tone="info">
                                                        Sudah CBT
                                                    </Pill>
                                                )}
                                            </div>
                                        </td>
                                        {sections.map((section, column) => {
                                            const key = `scores.${student.id}.${column}`;

                                            return (
                                                <td
                                                    key={section.index}
                                                    className="px-2 py-1.5 text-center"
                                                >
                                                    <Input
                                                        value={values[column]}
                                                        onChange={(e) =>
                                                            setScore(
                                                                student.id,
                                                                column,
                                                                e.target.value,
                                                            )
                                                        }
                                                        onKeyDown={(e) =>
                                                            onKeyDown(
                                                                e,
                                                                row,
                                                                column,
                                                            )
                                                        }
                                                        data-cell={`${row}-${column}`}
                                                        inputMode="numeric"
                                                        aria-label={`${student.name}, ${section.name}`}
                                                        aria-invalid={
                                                            errors[key]
                                                                ? true
                                                                : undefined
                                                        }
                                                        title={errors[key]}
                                                        className={cn(
                                                            'mx-auto h-9 w-16 text-center tabular-nums',
                                                            Number(
                                                                values[column],
                                                            ) > section.count &&
                                                                'border-destructive',
                                                        )}
                                                    />
                                                </td>
                                            );
                                        })}
                                        <td className="px-4 py-1.5 text-right tabular-nums">
                                            {filled ? (
                                                <>
                                                    {correct}/{total}
                                                    <span className="block text-xs text-muted-foreground">
                                                        {Math.round(
                                                            (correct /
                                                                Math.max(
                                                                    1,
                                                                    total,
                                                                )) *
                                                                1000,
                                                        ) / 10}
                                                        %
                                                        {student.passed !==
                                                            null &&
                                                            student.scores.join() ===
                                                                values.join() &&
                                                            (student.passed
                                                                ? ' · lulus'
                                                                : ' · belum lulus')}
                                                    </span>
                                                </>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
                {Object.keys(errors).length > 0 && (
                    <p className="text-sm text-destructive">
                        {Object.values(errors)[0]}
                    </p>
                )}
                <div className="flex justify-end">
                    <Button type="submit" disabled={form.processing}>
                        <Save aria-hidden />
                        Simpan nilai
                    </Button>
                </div>
            </form>
        </>
    );
}

PaperScores.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Ujian & Tryout', href: examsIndex() },
        { title: props.exam.title, href: showExam(props.exam.id) },
        { title: 'Nilai kertas', href: paperScores(props.exam.id) },
    ],
});
