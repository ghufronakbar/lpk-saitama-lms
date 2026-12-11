import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Info, XCircle } from 'lucide-react';
import { attemptModeLabel } from '@/components/lms/exam';
import { ScorePill } from '@/components/lms/format';
import { JapaneseText } from '@/components/lms/japanese-text';
import { ListeningAudio } from '@/components/lms/listening-audio';
import { Meter } from '@/components/lms/meter';
import {
    AnswerKey,
    ChoiceOptions,
    QuestionBody,
} from '@/components/lms/question-view';
import type {
    PaperQuestion,
    PaperSection,
} from '@/components/lms/question-view';
import { SectionCard } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { cn } from '@/lib/utils';
import { result as attemptResult } from '@/routes/attempts';
import { index as examsIndex, show as showExam } from '@/routes/exams';

type ReviewQuestion = PaperQuestion & {
    given: string | null;
    correct: boolean;
};

type Props = {
    attempt: {
        id: number;
        no: number;
        mode: string;
        status: string;
        student: string;
        nis: string;
        raw: number;
        max: number;
        percent: number;
        scaled: number | null;
        scaleLabel: string | null;
        passed: boolean | null;
        sections: {
            index: number;
            name: string;
            correct: number;
            total: number;
        }[];
        submittedAt: string | null;
        minutes: number | null;
        tabSwitches: number;
        enteredBy: string | null;
    };
    exam: {
        id: number;
        title: string;
        kindLabel: string;
        passRule: string | null;
    };
    history: {
        id: number;
        no: number;
        mode: string;
        percent: number;
        passed: boolean | null;
        date: string | null;
        current: boolean;
    }[];
    isStaff: boolean;
    reviewNote: string | null;
    review: (Omit<PaperSection, 'questions'> & {
        questions: ReviewQuestion[];
    })[];
};

export default function ExamResult({
    attempt,
    exam,
    history,
    isStaff,
    reviewNote,
    review,
}: Props) {
    const verdict =
        attempt.passed === null
            ? null
            : attempt.passed
              ? 'Lulus'
              : 'Belum lulus';

    return (
        <>
            <Head title={`Hasil: ${exam.title}`} />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="space-y-1">
                    <p className="text-xs font-medium text-muted-foreground">
                        {exam.kindLabel} · percobaan ke-{attempt.no} ·{' '}
                        {attemptModeLabel[attempt.mode] ?? attempt.mode}
                    </p>
                    <h1 className="text-xl font-semibold tracking-tight">
                        {exam.title}
                    </h1>
                    {isStaff && (
                        <p className="text-sm text-muted-foreground">
                            {attempt.student}{' '}
                            <span className="font-mono">{attempt.nis}</span>
                        </p>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-4 rounded-xl border bg-card p-5 sm:grid-cols-[auto_1fr] sm:items-center">
                    <div className="text-center sm:pr-6 sm:text-left">
                        <p className="text-5xl font-semibold tracking-tight tabular-nums">
                            {Number(attempt.percent).toLocaleString('id-ID')}
                            <span className="text-2xl text-muted-foreground">
                                %
                            </span>
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground tabular-nums">
                            {attempt.raw.toLocaleString('id-ID')} dari{' '}
                            {attempt.max.toLocaleString('id-ID')} benar
                        </p>
                        {attempt.scaled !== null && (
                            <p className="mt-1 text-sm font-medium">
                                Skor perkiraan {attempt.scaled}
                            </p>
                        )}
                    </div>
                    <div className="space-y-3">
                        {verdict && (
                            <p
                                className={cn(
                                    'flex items-center gap-2 text-lg font-semibold',
                                    attempt.passed
                                        ? 'text-emerald-700 dark:text-emerald-400'
                                        : 'text-rose-700 dark:text-rose-400',
                                )}
                            >
                                {attempt.passed ? (
                                    <CheckCircle2 aria-hidden />
                                ) : (
                                    <XCircle aria-hidden />
                                )}
                                {verdict}
                            </p>
                        )}
                        <p className="text-xs text-muted-foreground">
                            {exam.passRule ??
                                attempt.scaleLabel ??
                                'Tanpa ambang lulus.'}
                        </p>
                        <ul className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                            {attempt.submittedAt && (
                                <li>Dikumpulkan {attempt.submittedAt}</li>
                            )}
                            {attempt.minutes && (
                                <li>{attempt.minutes} menit</li>
                            )}
                            {attempt.status === 'kedaluwarsa' && (
                                <li className="text-amber-700 dark:text-amber-400">
                                    Waktu habis sebelum dikumpulkan
                                </li>
                            )}
                            {attempt.enteredBy && (
                                <li>Nilai diinput oleh {attempt.enteredBy}</li>
                            )}
                            {attempt.tabSwitches > 0 && (
                                <li className="inline-flex items-center gap-1 text-amber-700 dark:text-amber-400">
                                    <AlertTriangle
                                        className="size-3.5"
                                        aria-hidden
                                    />
                                    Meninggalkan halaman {attempt.tabSwitches}×
                                </li>
                            )}
                        </ul>
                    </div>
                </div>

                {attempt.sections.length > 0 && (
                    <SectionCard title="Nilai per bagian">
                        <div className="grid gap-3">
                            {attempt.sections.map((section) => (
                                <Meter
                                    key={section.index}
                                    value={section.correct}
                                    max={section.total}
                                    label={section.name}
                                    valueLabel={`${section.correct}/${section.total}`}
                                />
                            ))}
                        </div>
                    </SectionCard>
                )}

                {history.length > 1 && (
                    <SectionCard title="Riwayat percobaan">
                        <ul className="flex flex-wrap gap-2">
                            {history.map((row) => (
                                <li key={row.id}>
                                    <Link
                                        href={attemptResult(row.id)}
                                        className={cn(
                                            'inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs hover:bg-accent',
                                            row.current && 'border-primary',
                                        )}
                                    >
                                        Ke-{row.no}
                                        {row.mode === 'kertas' && ' (kertas)'}
                                        <ScorePill
                                            score={row.percent}
                                            passed={row.passed}
                                        />
                                        <span className="text-muted-foreground">
                                            {row.date}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>
                )}

                {reviewNote && (
                    <p className="flex items-start gap-2 rounded-lg border bg-card px-3 py-2 text-sm text-muted-foreground">
                        <Info className="mt-0.5 size-4 shrink-0" aria-hidden />
                        {reviewNote}
                    </p>
                )}

                {review.map((section) => (
                    <SectionCard
                        key={section.index}
                        title={`Pembahasan: ${section.name}`}
                        contentClassName="p-0"
                    >
                        <ol className="divide-y">
                            {section.questions.map((question) => (
                                <ReviewItem
                                    key={question.id}
                                    question={question}
                                />
                            ))}
                        </ol>
                    </SectionCard>
                ))}
            </div>
        </>
    );
}

ExamResult.layout = (props: Props) => ({
    breadcrumbs: props.isStaff
        ? [
              { title: 'Ujian & Tryout', href: examsIndex() },
              { title: props.exam.title, href: showExam(props.exam.id) },
              {
                  title: props.attempt.student,
                  href: attemptResult(props.attempt.id),
              },
          ]
        : [
              { title: 'Ujian saya', href: examsIndex() },
              { title: 'Hasil', href: attemptResult(props.attempt.id) },
          ],
});

function ReviewItem({ question }: { question: ReviewQuestion }) {
    return (
        <li className="space-y-3 p-4">
            <div className="flex items-center gap-2 text-xs">
                <span className="font-semibold">{question.number}.</span>
                {question.correct ? (
                    <Pill tone="good">Benar</Pill>
                ) : question.given ? (
                    <Pill tone="critical">Salah</Pill>
                ) : (
                    <Pill>Kosong</Pill>
                )}
                {question.chapter && <Pill>{question.chapter}</Pill>}
            </div>
            <QuestionBody
                question={question}
                audio={
                    question.audio && <ListeningAudio audio={question.audio} />
                }
            />
            {question.type === 'pilihan_ganda' ? (
                <ChoiceOptions
                    question={question}
                    value={question.given}
                    reviewKey={question.answerKey}
                    disabled
                />
            ) : (
                <p className="text-sm">
                    <span className="text-muted-foreground">Jawabanmu: </span>
                    <span
                        className={cn(
                            'font-medium',
                            question.correct
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : 'text-rose-700 dark:text-rose-400',
                        )}
                    >
                        {question.given ?? '—'}
                    </span>
                    {!question.correct && (
                        <>
                            <span className="text-muted-foreground">
                                {' '}
                                · Kunci:{' '}
                            </span>
                            <AnswerKey question={question} />
                        </>
                    )}
                </p>
            )}
            {question.explanation && (
                <p className="rounded-md bg-muted px-3 py-2 text-sm">
                    <JapaneseText text={question.explanation} />
                </p>
            )}
        </li>
    );
}
