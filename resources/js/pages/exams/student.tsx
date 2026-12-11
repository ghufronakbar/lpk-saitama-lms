import { Head, Link } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import { attemptModeLabel } from '@/components/lms/exam';
import { ExamAction } from '@/components/lms/exam-action';
import type { StudentExamState } from '@/components/lms/exam-action';
import { ScorePill } from '@/components/lms/format';
import { EmptyState, PageHeader } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { result as attemptResult } from '@/routes/attempts';
import { index as examsIndex } from '@/routes/exams';

type Row = {
    id: number;
    title: string;
    kindLabel: string;
    duration: number;
    questions: number;
    mode: string;
    opensAt: string | null;
    closesAt: string | null;
    state: StudentExamState;
    runningAttemptId: number | null;
    attemptsLeft: number;
    maxAttempts: number;
    best: {
        attemptId: number;
        percent: number;
        scaled: number | null;
        passed: boolean | null;
    } | null;
    history: {
        id: number;
        no: number;
        percent: number;
        passed: boolean | null;
        mode: string;
        date: string | null;
    }[];
};

export default function StudentExams({
    active,
    past,
}: {
    active: Row[];
    past: Row[];
}) {
    return (
        <>
            <Head title="Ujian saya" />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Ujian saya"
                    description="Kerjakan di HP atau komputer. Waktu dihitung server: kalau halaman tertutup, buka lagi dan lanjutkan sebelum waktunya habis."
                />

                <section className="grid gap-3">
                    <h2 className="text-sm font-semibold">Bisa dikerjakan</h2>
                    {active.length === 0 ? (
                        <div className="rounded-xl border bg-card">
                            <EmptyState>
                                Tidak ada ujian yang sedang dibuka.
                            </EmptyState>
                        </div>
                    ) : (
                        active.map((exam) => (
                            <ExamCard key={exam.id} exam={exam} />
                        ))
                    )}
                </section>

                {past.length > 0 && (
                    <section className="grid gap-3">
                        <h2 className="text-sm font-semibold">Riwayat</h2>
                        {past.map((exam) => (
                            <ExamCard key={exam.id} exam={exam} />
                        ))}
                    </section>
                )}
            </div>
        </>
    );
}

StudentExams.layout = {
    breadcrumbs: [{ title: 'Ujian saya', href: examsIndex() }],
};

function ExamCard({ exam }: { exam: Row }) {
    return (
        <article className="rounded-xl border bg-card p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                    <h3 className="font-semibold">{exam.title}</h3>
                    <div className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                        <Pill tone="info">{exam.kindLabel}</Pill>
                        <span className="inline-flex items-center gap-1">
                            <Clock className="size-3.5" aria-hidden />
                            {exam.duration} menit
                        </span>
                        <span>· {exam.questions} soal</span>
                        {exam.closesAt && <span>· tutup {exam.closesAt}</span>}
                    </div>
                </div>
                <ExamAction
                    exam={exam}
                    done={exam.best ? null : <Pill>Tidak dikerjakan</Pill>}
                />
            </div>

            {exam.history.length > 0 && (
                <ul className="mt-3 flex flex-wrap gap-2 border-t pt-3">
                    {exam.history.map((attempt) => (
                        <li key={attempt.id}>
                            <Link
                                href={attemptResult(attempt.id)}
                                className="inline-flex items-center gap-1.5 rounded-md text-xs hover:underline"
                            >
                                <span className="text-muted-foreground">
                                    Ke-{attempt.no}
                                    {attempt.mode === 'kertas' &&
                                        ` (${attemptModeLabel.kertas})`}
                                </span>
                                <ScorePill
                                    score={attempt.percent}
                                    passed={attempt.passed}
                                />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </article>
    );
}
