import { Head, Link, router, useForm } from '@inertiajs/react';
import { Save, Trash2 } from 'lucide-react';
import { Field, NativeSelect, Textarea } from '@/components/lms/form';
import { average, ResultPill, ScoreBars } from '@/components/lms/interview';
import type { Criterion, InterviewSummary } from '@/components/lms/interview';
import { PageHeader, SectionCard } from '@/components/lms/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    create as createInterview,
    destroy as destroyInterview,
    index as interviewsIndex,
    store as storeInterview,
    update as updateInterview,
} from '@/routes/interviews';

type Props = {
    interview: {
        id: number;
        studentId: string;
        conductedOn: string;
        scores: Record<string, number>;
        feedback: string;
    } | null;
    studentId: string;
    today: string;
    students: {
        value: string;
        label: string;
        group: string;
        classroomId: number;
    }[];
    previous: Record<string, InterviewSummary>;
    criteria: Criterion[];
    questions: string[];
    threshold: { readyAverage: number; minScore: number };
    ruleText: string;
};

type FormData = {
    student_id: string;
    conducted_on: string;
    scores: Record<string, number | ''>;
    feedback: string;
};

/**
 * Mock interview grading (K-027, K-081): one tap per criterion on a 1–5
 * scale with the rubric descriptor in view; the result follows the rule set.
 */
export default function InterviewForm({
    interview,
    studentId,
    today,
    students,
    previous,
    criteria,
    questions,
    threshold,
    ruleText,
}: Props) {
    const form = useForm<FormData>({
        student_id: interview?.studentId ?? studentId,
        conducted_on: interview?.conductedOn ?? today,
        scores: Object.fromEntries(
            criteria.map((c) => [c.key, interview?.scores[c.key] ?? '']),
        ),
        feedback: interview?.feedback ?? '',
    });
    const errors = form.errors as Record<string, string | undefined>;

    const values = criteria
        .map((c) => form.data.scores[c.key])
        .filter((v): v is number => v !== '');
    const complete = values.length === criteria.length;
    const mean = values.length
        ? values.reduce((a, b) => a + b, 0) / values.length
        : 0;
    const ready =
        complete &&
        mean >= threshold.readyAverage - 1e-9 &&
        Math.min(...values) >= threshold.minScore;
    const last = previous[form.data.student_id];

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (interview) {
            form.put(updateInterview.url(interview.id));
        } else {
            form.post(storeInterview.url());
        }
    };

    return (
        <>
            <Head title={interview ? 'Ubah wawancara' : 'Nilai wawancara'} />
            <form
                onSubmit={submit}
                className="flex flex-1 flex-col gap-4 p-4 md:p-6"
            >
                <PageHeader
                    title={
                        interview
                            ? 'Ubah nilai wawancara'
                            : 'Nilai wawancara tiruan'
                    }
                    description={`Pilih nilai 1–5 untuk tiap kriteria. ${ruleText}.`}
                    action={
                        interview && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            'Hapus hasil wawancara ini?',
                                        )
                                    ) {
                                        router.delete(
                                            destroyInterview.url(interview.id),
                                        );
                                    }
                                }}
                            >
                                <Trash2 aria-hidden />
                                Hapus
                            </Button>
                        )
                    }
                />

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-[2fr_1fr]">
                    <div className="flex flex-col gap-4">
                        <div className="grid grid-cols-1 gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[2fr_1fr]">
                            <Field
                                label="Siswa"
                                htmlFor="student_id"
                                error={errors.student_id}
                            >
                                <NativeSelect
                                    id="student_id"
                                    options={students}
                                    placeholder="Pilih siswa"
                                    value={form.data.student_id}
                                    disabled={interview !== null}
                                    onChange={(e) =>
                                        form.setData(
                                            'student_id',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal"
                                htmlFor="conducted_on"
                                error={errors.conducted_on}
                            >
                                <Input
                                    id="conducted_on"
                                    type="date"
                                    max={today}
                                    value={form.data.conducted_on}
                                    onChange={(e) =>
                                        form.setData(
                                            'conducted_on',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>

                        {criteria.map((criterion) => {
                            const score = form.data.scores[criterion.key];
                            const error = errors[`scores.${criterion.key}`];

                            return (
                                <fieldset
                                    key={criterion.key}
                                    className={cn(
                                        'rounded-xl border bg-card p-4',
                                        error && 'border-destructive',
                                    )}
                                >
                                    <legend className="sr-only">
                                        {criterion.label}
                                    </legend>
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="space-y-0.5">
                                            <div className="text-sm font-semibold">
                                                {criterion.label}
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {criterion.hint}
                                            </p>
                                        </div>
                                        <div
                                            className="flex gap-1"
                                            role="radiogroup"
                                            aria-label={criterion.label}
                                        >
                                            {[1, 2, 3, 4, 5].map((value) => (
                                                <button
                                                    key={value}
                                                    type="button"
                                                    role="radio"
                                                    aria-checked={
                                                        score === value
                                                    }
                                                    onClick={() =>
                                                        form.setData('scores', {
                                                            ...form.data.scores,
                                                            [criterion.key]:
                                                                value,
                                                        })
                                                    }
                                                    className={cn(
                                                        'size-10 rounded-md border text-sm font-semibold tabular-nums',
                                                        score === value
                                                            ? 'border-primary bg-primary text-primary-foreground'
                                                            : 'hover:bg-muted',
                                                    )}
                                                >
                                                    {value}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                    <ul className="mt-3 grid grid-cols-1 gap-1 text-xs sm:grid-cols-3">
                                        {Object.entries(criterion.levels).map(
                                            ([level, text]) => (
                                                <li
                                                    key={level}
                                                    className={cn(
                                                        'rounded-md px-2 py-1.5 text-muted-foreground',
                                                        score !== '' &&
                                                            describes(
                                                                score,
                                                                Number(level),
                                                            ) &&
                                                            'bg-muted text-foreground',
                                                    )}
                                                >
                                                    <span className="font-semibold">
                                                        {level}
                                                    </span>{' '}
                                                    · {text}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                    {error && (
                                        <p className="mt-2 text-xs text-destructive">
                                            {error}
                                        </p>
                                    )}
                                </fieldset>
                            );
                        })}

                        <Field
                            label="Umpan balik untuk siswa"
                            htmlFor="feedback"
                            error={errors.feedback}
                            hint="Tulis satu hal yang sudah baik dan satu hal yang dilatih untuk sesi berikutnya. Siswa bisa membacanya."
                        >
                            <Textarea
                                id="feedback"
                                rows={3}
                                value={form.data.feedback}
                                onChange={(e) =>
                                    form.setData('feedback', e.target.value)
                                }
                            />
                        </Field>
                    </div>

                    <div className="flex flex-col gap-4">
                        <SectionCard title="Hasil sementara">
                            <div className="flex items-baseline justify-between gap-2">
                                <span className="text-3xl font-semibold">
                                    {values.length ? average(mean) : '—'}
                                </span>
                                {complete && (
                                    <ResultPill
                                        result={
                                            ready ? 'siap' : 'perlu_latihan'
                                        }
                                    />
                                )}
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {complete
                                    ? ruleText
                                    : `${values.length}/${criteria.length} kriteria dinilai`}
                            </p>
                        </SectionCard>

                        {last && (
                            <SectionCard
                                title="Sesi sebelumnya"
                                description={last.date}
                                action={
                                    <ResultPill
                                        result={last.result}
                                        value={last.average}
                                    />
                                }
                            >
                                <ScoreBars
                                    criteria={criteria}
                                    scores={last.scores}
                                />
                                {last.feedback && (
                                    <p className="mt-3 text-xs text-muted-foreground">
                                        {last.feedback}
                                    </p>
                                )}
                            </SectionCard>
                        )}

                        <SectionCard title="Contoh pertanyaan">
                            <ol className="list-decimal space-y-1 pl-4 text-sm">
                                {questions.map((question) => (
                                    <li key={question}>{question}</li>
                                ))}
                            </ol>
                        </SectionCard>
                    </div>
                </div>

                <div className="sticky bottom-0 z-20 -mx-4 mt-auto flex items-center justify-end gap-2 border-t bg-background/95 px-4 py-3 backdrop-blur md:-mx-6 md:px-6">
                    <Button asChild variant="outline">
                        <Link href={interviewsIndex()}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        <Save aria-hidden />
                        Simpan
                    </Button>
                </div>
            </form>
        </>
    );
}

InterviewForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Wawancara Tiruan', href: interviewsIndex() },
        {
            title: props.interview ? 'Ubah nilai' : 'Nilai wawancara',
            href: createInterview(),
        },
    ],
});

/**
 * The rubric describes levels 1, 3 and 5; a 2 or 4 sits between two of
 * them, so both neighbours are highlighted.
 */
function describes(score: number, level: number): boolean {
    return Math.abs(score - level) <= (score % 2 === 0 ? 1 : 0);
}
