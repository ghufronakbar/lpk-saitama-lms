import { Head } from '@inertiajs/react';
import { ResultPill, ScoreBars } from '@/components/lms/interview';
import type { Criterion, InterviewSummary } from '@/components/lms/interview';
import {
    EmptyState,
    PageHeader,
    SectionCard,
} from '@/components/lms/section-card';
import { index as interviewsIndex } from '@/routes/interviews';

type Props = {
    criteria: Criterion[];
    ruleText: string;
    questions: string[];
    sessions: (InterviewSummary & { interviewer: string | null })[];
};

export default function MyInterviews({
    criteria,
    ruleText,
    questions,
    sessions,
}: Props) {
    const [latest, ...older] = sessions;

    return (
        <>
            <Head title="Wawancara saya" />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Wawancara tiruan saya"
                    description={`Nilai dari guru untuk enam kriteria (1–5). ${ruleText}.`}
                />

                {latest ? (
                    <SectionCard
                        title={`Sesi terakhir · ${latest.date}`}
                        description={latest.interviewer ?? undefined}
                        action={
                            <ResultPill
                                result={latest.result}
                                value={latest.average}
                            />
                        }
                    >
                        <ScoreBars criteria={criteria} scores={latest.scores} />
                        {latest.feedback && (
                            <div className="mt-4 rounded-lg bg-muted/50 p-3 text-sm">
                                <div className="mb-1 text-xs font-medium text-muted-foreground">
                                    Umpan balik guru
                                </div>
                                {latest.feedback}
                            </div>
                        )}
                    </SectionCard>
                ) : (
                    <SectionCard title="Belum ada wawancara">
                        <EmptyState>
                            Guru belum menilai wawancara tiruanmu. Latih
                            pertanyaan di bawah dulu.
                        </EmptyState>
                    </SectionCard>
                )}

                {older.length > 0 && (
                    <SectionCard title="Sesi sebelumnya" contentClassName="p-0">
                        <ul className="divide-y">
                            {older.map((session) => (
                                <li
                                    key={session.id}
                                    className="space-y-2 px-4 py-3"
                                >
                                    <div className="flex items-center justify-between gap-2 text-sm">
                                        <span>{session.date}</span>
                                        <ResultPill
                                            result={session.result}
                                            value={session.average}
                                        />
                                    </div>
                                    {session.feedback && (
                                        <p className="text-xs text-muted-foreground">
                                            {session.feedback}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </SectionCard>
                )}

                <SectionCard
                    title="Yang dinilai"
                    description="Pelajari apa yang dilihat guru di setiap kriteria."
                >
                    <dl className="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        {criteria.map((criterion) => (
                            <div key={criterion.key}>
                                <dt className="font-medium">
                                    {criterion.label}
                                </dt>
                                <dd className="text-muted-foreground">
                                    {criterion.hint} Nilai 5:{' '}
                                    {criterion.levels['5']}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </SectionCard>

                <SectionCard title="Contoh pertanyaan untuk latihan">
                    <ol className="list-decimal space-y-1.5 pl-5 text-sm">
                        {questions.map((question) => (
                            <li key={question}>{question}</li>
                        ))}
                    </ol>
                </SectionCard>
            </div>
        </>
    );
}

MyInterviews.layout = {
    breadcrumbs: [{ title: 'Wawancara saya', href: interviewsIndex() }],
};
