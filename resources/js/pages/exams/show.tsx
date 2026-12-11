import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ClipboardPen,
    Lock,
    Pencil,
    Play,
    Printer,
    RefreshCw,
    Square,
    Trash2,
    Undo2,
} from 'lucide-react';
import { useState } from 'react';
import { attemptModeLabel, examStatusTone } from '@/components/lms/exam';
import type { ExamOptions } from '@/components/lms/exam';
import {
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
} from '@/components/lms/form';
import { percent, ScorePill } from '@/components/lms/format';
import { JapaneseText } from '@/components/lms/japanese-text';
import { ListeningAudio } from '@/components/lms/listening-audio';
import { Meter } from '@/components/lms/meter';
import { AnswerKey } from '@/components/lms/question-view';
import type {
    PaperQuestion,
    PaperSection,
} from '@/components/lms/question-view';
import { EmptyState, SectionCard } from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { result as attemptResult } from '@/routes/attempts';
import {
    destroy as destroyExam,
    index as examsIndex,
    paper as paperScores,
    print as printExam,
    rebuild as rebuildExam,
    show as showExam,
    status as examStatus,
    update as updateExam,
} from '@/routes/exams';

type Exam = {
    id: number;
    title: string;
    blueprint: string;
    kindLabel: string;
    audience: string;
    mode: string;
    modeLabel: string;
    status: 'draf' | 'dibuka' | 'ditutup';
    statusLabel: string;
    opensAt: string | null;
    closesAt: string | null;
    duration: number;
    navigationLabel: string;
    audioLimit: number;
    maxAttempts: number;
    passRule: string | null;
    creator: string | null;
    hasAttempts: boolean;
    form: {
        title: string;
        mode: string;
        opens_at: string;
        closes_at: string;
        max_attempts: string;
    };
};

type ResultRow = {
    id: number;
    nis: string;
    name: string;
    attempts: number;
    running: boolean;
    bestAttemptId: number | null;
    percent: number | null;
    raw: string | null;
    scaled: number | null;
    passed: boolean | null;
    mode: string | null;
    tabSwitches: number;
    expired: boolean;
    history: { no: number; percent: number; passed: boolean | null }[];
};

type Section = Omit<PaperSection, 'questions'> & {
    questions: (PaperQuestion & { correctRate: number | null })[];
};

export default function ExamShow({
    exam,
    sections,
    results,
    summary,
    options,
}: {
    exam: Exam;
    sections: Section[];
    results: ResultRow[];
    summary: {
        students: number;
        done: number;
        running: number;
        passed: number;
        average: number | null;
    };
    options: ExamOptions;
}) {
    const [tab, setTab] = useState<'hasil' | 'soal'>(
        exam.hasAttempts ? 'hasil' : 'soal',
    );
    const questionCount = sections.reduce(
        (sum, section) => sum + section.questions.length,
        0,
    );

    const changeStatus = (status: string) =>
        router.post(
            examStatus.url(exam.id),
            { status },
            { preserveScroll: true },
        );

    return (
        <>
            <Head title={exam.title} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {exam.title}
                        </h1>
                        <div className="flex flex-wrap gap-1.5 text-xs">
                            <Pill tone={examStatusTone[exam.status]}>
                                {exam.statusLabel}
                            </Pill>
                            <Pill tone="info">{exam.kindLabel}</Pill>
                            <Pill>{exam.audience}</Pill>
                            <Pill>{exam.modeLabel}</Pill>
                            <Pill>
                                {questionCount} soal · {exam.duration} menit
                            </Pill>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {exam.opensAt
                                ? `Dibuka ${exam.opensAt}`
                                : 'Tanpa jadwal buka'}
                            {exam.closesAt && ` · ditutup ${exam.closesAt}`}
                            {` · maks. ${exam.maxAttempts}× percobaan`}
                            {exam.passRule && ` · ${exam.passRule}`}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {exam.status === 'draf' && (
                            <Button
                                onClick={() => changeStatus('dibuka')}
                                disabled={questionCount === 0}
                            >
                                <Play aria-hidden />
                                Buka untuk siswa
                            </Button>
                        )}
                        {exam.status === 'dibuka' && (
                            <Button
                                variant="secondary"
                                onClick={() => changeStatus('ditutup')}
                            >
                                <Square aria-hidden />
                                Tutup ujian
                            </Button>
                        )}
                        {exam.status === 'ditutup' && (
                            <Button
                                variant="outline"
                                onClick={() => changeStatus('dibuka')}
                            >
                                <Play aria-hidden />
                                Buka lagi
                            </Button>
                        )}
                        <Button asChild variant="outline">
                            <a
                                href={printExam.url(exam.id)}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Printer aria-hidden />
                                Cetak
                            </a>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={paperScores(exam.id)}>
                                <ClipboardPen aria-hidden />
                                Nilai kertas
                            </Link>
                        </Button>
                        <EditExamDialog exam={exam} options={options} />
                        {!exam.hasAttempts && (
                            <>
                                <RebuildDialog exam={exam} options={options} />
                                {exam.status !== 'draf' && (
                                    <Button
                                        variant="ghost"
                                        onClick={() => changeStatus('draf')}
                                    >
                                        <Undo2 aria-hidden />
                                        Jadikan draf
                                    </Button>
                                )}
                                <FormDialog
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Hapus ujian"
                                        >
                                            <Trash2 aria-hidden />
                                        </Button>
                                    }
                                    title="Hapus ujian ini?"
                                    description="Ujian dan susunan soalnya dihapus. Soal di bank tidak ikut terhapus."
                                    form={destroyExam.form(exam.id)}
                                    submitLabel="Hapus"
                                    destructive
                                />
                            </>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        label="Sudah dinilai"
                        value={`${summary.done}/${summary.students}`}
                        hint="siswa kelas ini"
                    />
                    <StatCard
                        label="Rata-rata (nilai terbaik)"
                        value={percent(summary.average)}
                    />
                    <StatCard
                        label="Lulus"
                        value={summary.done > 0 ? summary.passed : '—'}
                        hint={exam.passRule ?? 'tanpa ambang'}
                    />
                    <StatCard
                        label="Sedang mengerjakan"
                        value={summary.running}
                        hint={`${exam.navigationLabel}${exam.audioLimit > 0 ? ` · audio ${exam.audioLimit}×` : ''}`}
                    />
                </div>

                <div className="flex gap-1 border-b">
                    {(
                        [
                            ['hasil', `Hasil siswa (${summary.done})`],
                            ['soal', `Soal & kunci (${questionCount})`],
                        ] as const
                    ).map(([key, label]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setTab(key)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                                tab === key
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {tab === 'hasil' ? (
                    <ResultsTable exam={exam} results={results} />
                ) : (
                    <QuestionsList sections={sections} />
                )}
            </div>
        </>
    );
}

ExamShow.layout = (props: { exam: Exam }) => ({
    breadcrumbs: [
        { title: 'Ujian & Tryout', href: examsIndex() },
        { title: props.exam.title, href: showExam(props.exam.id) },
    ],
});

function ResultsTable({ exam, results }: { exam: Exam; results: ResultRow[] }) {
    if (results.length === 0) {
        return (
            <div className="rounded-xl border bg-card">
                <EmptyState>Kelas ini belum punya siswa aktif.</EmptyState>
            </div>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border bg-card">
            <table className="w-full min-w-[680px] text-sm">
                <thead>
                    <tr className="border-b text-left text-xs text-muted-foreground">
                        <th className="px-4 py-2 font-medium">Siswa</th>
                        <th className="px-2 py-2 font-medium">Percobaan</th>
                        <th className="px-2 py-2 font-medium">Nilai terbaik</th>
                        <th className="px-2 py-2 font-medium">Riwayat</th>
                        <th className="px-4 py-2 text-right font-medium">
                            Pindah tab
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {results.map((row) => (
                        <tr
                            key={row.id}
                            className="border-b last:border-0 hover:bg-muted/40"
                        >
                            <td className="px-4 py-2">
                                <div className="font-medium">{row.name}</div>
                                <div className="font-mono text-xs text-muted-foreground">
                                    {row.nis}
                                </div>
                            </td>
                            <td className="px-2 py-2 text-xs">
                                {row.attempts}/{exam.maxAttempts}
                                {row.running && (
                                    <Pill tone="info" className="ml-1.5">
                                        Sedang mengerjakan
                                    </Pill>
                                )}
                            </td>
                            <td className="px-2 py-2">
                                {row.bestAttemptId ? (
                                    <Link
                                        href={attemptResult(row.bestAttemptId)}
                                        className="inline-flex flex-wrap items-center gap-1.5 hover:underline"
                                    >
                                        <ScorePill
                                            score={row.percent}
                                            passed={row.passed}
                                        />
                                        <span className="text-xs text-muted-foreground">
                                            {row.raw}
                                            {row.scaled !== null &&
                                                ` · skor ${row.scaled}`}
                                            {row.mode &&
                                                ` · ${attemptModeLabel[row.mode] ?? row.mode}`}
                                            {row.expired && ' · waktu habis'}
                                        </span>
                                    </Link>
                                ) : (
                                    <span className="text-xs text-muted-foreground">
                                        Belum mengerjakan
                                    </span>
                                )}
                            </td>
                            <td className="px-2 py-2 text-xs text-muted-foreground tabular-nums">
                                {row.history.length > 1
                                    ? row.history
                                          .map(
                                              (h) =>
                                                  `${h.no}: ${Number(h.percent).toLocaleString('id-ID')}%`,
                                          )
                                          .join(' · ')
                                    : '—'}
                            </td>
                            <td className="px-4 py-2 text-right tabular-nums">
                                {row.tabSwitches > 0 ? (
                                    <span className="inline-flex items-center gap-1 text-amber-700 dark:text-amber-400">
                                        <AlertTriangle
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                        {row.tabSwitches}×
                                    </span>
                                ) : (
                                    <span className="text-muted-foreground">
                                        0
                                    </span>
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function QuestionsList({ sections }: { sections: Section[] }) {
    if (sections.length === 0) {
        return (
            <div className="rounded-xl border bg-card">
                <EmptyState>
                    Belum ada soal. Tambah soal di bank soal, lalu susun ulang.
                </EmptyState>
            </div>
        );
    }

    return (
        <div className="grid gap-4">
            {sections.map((section) => (
                <SectionCard
                    key={section.index}
                    title={section.name}
                    description={`${section.questions.length} soal${section.minutes ? ` · ${section.minutes} menit` : ''}`}
                    contentClassName="p-0"
                >
                    <ol className="divide-y">
                        {section.questions.map((question) => (
                            <li
                                key={question.id}
                                className="grid grid-cols-1 gap-2 p-4 md:grid-cols-[1fr_12rem]"
                            >
                                <div className="space-y-2">
                                    <div className="flex flex-wrap items-center gap-1.5 text-xs">
                                        <span className="font-semibold">
                                            {question.number}.
                                        </span>
                                        <Pill>{question.categoryLabel}</Pill>
                                        {question.chapter && (
                                            <Pill>{question.chapter}</Pill>
                                        )}
                                    </div>
                                    {question.image && (
                                        <img
                                            src={question.image}
                                            alt=""
                                            className="max-h-40 rounded border bg-white"
                                            loading="lazy"
                                        />
                                    )}
                                    {question.audio && (
                                        <ListeningAudio
                                            audio={question.audio}
                                        />
                                    )}
                                    <p className="text-sm leading-relaxed">
                                        <JapaneseText text={question.prompt} />
                                    </p>
                                    <p className="text-sm">
                                        <span className="text-muted-foreground">
                                            Kunci:{' '}
                                        </span>
                                        <span className="text-emerald-700 dark:text-emerald-400">
                                            <AnswerKey question={question} />
                                        </span>
                                    </p>
                                </div>
                                <div className="self-center">
                                    {question.correctRate === null ? (
                                        <span className="text-xs text-muted-foreground">
                                            Belum ada jawaban
                                        </span>
                                    ) : (
                                        <Meter
                                            value={question.correctRate}
                                            max={100}
                                            label="Dijawab benar"
                                            valueLabel={`${question.correctRate}%`}
                                            barClassName={
                                                question.correctRate < 40
                                                    ? 'bg-rose-600 dark:bg-rose-400'
                                                    : undefined
                                            }
                                        />
                                    )}
                                </div>
                            </li>
                        ))}
                    </ol>
                </SectionCard>
            ))}
        </div>
    );
}

function EditExamDialog({
    exam,
    options,
}: {
    exam: Exam;
    options: ExamOptions;
}) {
    return (
        <FormDialog
            trigger={
                <Button variant="outline">
                    <Pencil aria-hidden />
                    Pengaturan
                </Button>
            }
            title="Pengaturan ujian"
            description="Format dan kelas tidak bisa diubah setelah ujian dibuat."
            form={updateExam.form(exam.id)}
        >
            {({ errors }) => (
                <>
                    <Field label="Judul" htmlFor="title" error={errors.title}>
                        <Input
                            {...inputProps('title', errors)}
                            defaultValue={exam.form.title}
                        />
                    </Field>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field label="Mode" htmlFor="mode" error={errors.mode}>
                            <NativeSelect
                                {...inputProps('mode', errors)}
                                options={options.modes}
                                defaultValue={exam.form.mode}
                            />
                        </Field>
                        <Field
                            label="Batas percobaan"
                            htmlFor="max_attempts"
                            error={errors.max_attempts}
                        >
                            <Input
                                {...inputProps('max_attempts', errors)}
                                type="number"
                                min={1}
                                max={5}
                                defaultValue={exam.form.max_attempts}
                            />
                        </Field>
                        <Field
                            label="Dibuka"
                            htmlFor="opens_at"
                            error={errors.opens_at}
                        >
                            <Input
                                {...inputProps('opens_at', errors)}
                                type="datetime-local"
                                defaultValue={exam.form.opens_at}
                            />
                        </Field>
                        <Field
                            label="Ditutup"
                            htmlFor="closes_at"
                            error={errors.closes_at}
                        >
                            <Input
                                {...inputProps('closes_at', errors)}
                                type="datetime-local"
                                defaultValue={exam.form.closes_at}
                            />
                        </Field>
                    </div>
                </>
            )}
        </FormDialog>
    );
}

function RebuildDialog({
    exam,
    options,
}: {
    exam: Exam;
    options: ExamOptions;
}) {
    return (
        <FormDialog
            trigger={
                <Button variant="outline">
                    <RefreshCw aria-hidden />
                    Susun ulang soal
                </Button>
            }
            title="Susun ulang soal?"
            description={
                <>
                    Soal diambil lagi dari bank sesuai format{' '}
                    <strong>{exam.blueprint}</strong>. Hanya bisa sebelum ada
                    siswa yang mengerjakan.
                </>
            }
            form={rebuildExam.form(exam.id)}
            submitLabel="Susun ulang"
        >
            {({ errors }) => (
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <Field
                        label="Dari bab"
                        htmlFor="unit_from"
                        error={errors.unit_from}
                    >
                        <NativeSelect
                            {...inputProps('unit_from', errors)}
                            options={options.units}
                            placeholder="Awal"
                        />
                    </Field>
                    <Field
                        label="Sampai bab"
                        htmlFor="unit_to"
                        error={errors.unit_to}
                    >
                        <NativeSelect
                            {...inputProps('unit_to', errors)}
                            options={options.units}
                            placeholder="Akhir"
                        />
                    </Field>
                    <p className="flex items-center gap-1.5 text-xs text-muted-foreground sm:col-span-2">
                        <Lock className="size-3.5" aria-hidden />
                        Soal matematika: paket yang paling jarang dipakai kelas
                        ini dipilih otomatis.
                    </p>
                </div>
            )}
        </FormDialog>
    );
}
