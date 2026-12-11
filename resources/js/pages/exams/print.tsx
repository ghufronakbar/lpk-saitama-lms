import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { useState } from 'react';
import { JapaneseText, stripFurigana } from '@/components/lms/japanese-text';
import type { PaperSection } from '@/components/lms/question-view';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { show as showExam } from '@/routes/exams';

type Props = {
    exam: {
        id: number;
        title: string;
        kindLabel: string;
        audience: string;
        duration: number;
        date: string | null;
        passRule: string | null;
    };
    sections: PaperSection[];
    students: { nis: string; name: string }[];
};

type Parts = {
    questions: boolean;
    sheet: boolean;
    named: boolean;
    key: boolean;
};

/**
 * Paper mode (K-021): printed from the browser (Ctrl+P → PDF or printer),
 * so cPanel needs no PDF library. Listening scripts only appear in the
 * teacher's key, never on the students' question paper.
 */
export default function PrintExam({ exam, sections, students }: Props) {
    const [parts, setParts] = useState<Parts>({
        questions: true,
        sheet: true,
        named: false,
        key: false,
    });
    const toggle = (part: keyof Parts) =>
        setParts((current) => ({ ...current, [part]: !current[part] }));

    return (
        <>
            <Head title={`Cetak: ${exam.title}`} />
            <style>{'@page { size: A4; margin: 14mm; }'}</style>

            <div className="sticky top-0 z-10 flex flex-wrap items-center gap-x-5 gap-y-2 border-b bg-background px-4 py-3 text-sm print:hidden">
                <Button asChild variant="ghost" size="sm">
                    <Link href={showExam(exam.id)}>
                        <ArrowLeft aria-hidden />
                        Kembali
                    </Link>
                </Button>
                <Toggle
                    label="Naskah soal"
                    checked={parts.questions}
                    onChange={() => toggle('questions')}
                />
                <Toggle
                    label="Lembar jawaban kosong"
                    checked={parts.sheet}
                    onChange={() => toggle('sheet')}
                />
                <Toggle
                    label={`Lembar jawaban bernama (${students.length} siswa)`}
                    checked={parts.named}
                    onChange={() => toggle('named')}
                />
                <Toggle
                    label="Kunci & naskah menyimak (guru)"
                    checked={parts.key}
                    onChange={() => toggle('key')}
                />
                <Button className="ml-auto" onClick={() => window.print()}>
                    <Printer aria-hidden />
                    Cetak / simpan PDF
                </Button>
            </div>

            <div className="mx-auto max-w-[210mm] bg-white p-6 text-[13px] leading-relaxed text-black print:max-w-none print:p-0">
                {parts.questions && (
                    <Page>
                        <PaperHeader exam={exam} title="Naskah soal" withName />
                        {sections.map((section) => (
                            <section key={section.index} className="mt-5">
                                <h2 className="border-b border-black pb-1 text-sm font-bold">
                                    {section.name}
                                    {section.minutes &&
                                        ` (${section.minutes} menit)`}
                                </h2>
                                <ol className="mt-2 grid gap-3">
                                    {section.questions.map((question) => (
                                        <li
                                            key={question.id}
                                            className="break-inside-avoid"
                                        >
                                            <div className="flex gap-2">
                                                <span className="w-6 shrink-0 font-semibold">
                                                    {question.number}.
                                                </span>
                                                <div className="flex-1 space-y-1.5">
                                                    {question.audio && (
                                                        <p className="text-xs italic">
                                                            (Menyimak: dengarkan
                                                            audio yang diputar
                                                            guru.)
                                                        </p>
                                                    )}
                                                    {question.image && (
                                                        <img
                                                            src={question.image}
                                                            alt=""
                                                            className="max-h-44"
                                                        />
                                                    )}
                                                    <p>
                                                        <JapaneseText
                                                            text={
                                                                question.prompt
                                                            }
                                                        />
                                                    </p>
                                                    {question.type ===
                                                    'pilihan_ganda' ? (
                                                        <ul className="grid grid-cols-2 gap-x-6 gap-y-0.5">
                                                            {question.options.map(
                                                                (option) => (
                                                                    <li
                                                                        key={
                                                                            option.key
                                                                        }
                                                                    >
                                                                        {
                                                                            option.key
                                                                        }
                                                                        .{' '}
                                                                        <JapaneseText
                                                                            text={
                                                                                option.text
                                                                            }
                                                                        />
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                    ) : (
                                                        <p className="text-xs">
                                                            Jawab di lembar
                                                            jawaban
                                                            {question.unit &&
                                                                ` (${question.unit})`}
                                                            .
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ol>
                            </section>
                        ))}
                    </Page>
                )}

                {parts.sheet && (
                    <Page>
                        <AnswerSheet exam={exam} sections={sections} />
                    </Page>
                )}

                {parts.named &&
                    students.map((student) => (
                        <Page key={student.nis}>
                            <AnswerSheet
                                exam={exam}
                                sections={sections}
                                student={student}
                            />
                        </Page>
                    ))}

                {parts.key && (
                    <Page>
                        <PaperHeader exam={exam} title="Kunci jawaban (guru)" />
                        {sections.map((section) => (
                            <section key={section.index} className="mt-4">
                                <h2 className="text-sm font-bold">
                                    {section.name}
                                </h2>
                                <ol className="mt-1 grid grid-cols-5 gap-x-4 gap-y-0.5">
                                    {section.questions.map((question) => (
                                        <li key={question.id}>
                                            {question.number}.{' '}
                                            <strong>
                                                {question.answerKey}
                                            </strong>
                                        </li>
                                    ))}
                                </ol>
                                {section.questions.some((q) => q.audio) && (
                                    <div className="mt-2 grid gap-1">
                                        <p className="text-xs font-semibold">
                                            Naskah menyimak (dibacakan guru bila
                                            tidak ada pengeras suara):
                                        </p>
                                        {section.questions
                                            .filter(
                                                (q) =>
                                                    q.audio?.source === 'tts',
                                            )
                                            .map((q) => (
                                                <p
                                                    key={q.id}
                                                    className="text-xs"
                                                    lang="ja"
                                                >
                                                    {q.number}.{' '}
                                                    {q.audio?.source ===
                                                        'tts' &&
                                                        stripFurigana(
                                                            q.audio.script,
                                                        )}
                                                </p>
                                            ))}
                                    </div>
                                )}
                            </section>
                        ))}
                    </Page>
                )}
            </div>
        </>
    );
}

function Page({ children }: { children: React.ReactNode }) {
    return (
        <div className="mb-10 break-after-page border-b border-dashed pb-10 last:mb-0 last:border-0 print:mb-0 print:border-0 print:pb-0">
            {children}
        </div>
    );
}

function PaperHeader({
    exam,
    title,
    withName = false,
    student,
}: {
    exam: Props['exam'];
    title: string;
    withName?: boolean;
    student?: { nis: string; name: string };
}) {
    return (
        <header className="border-b-2 border-black pb-2">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <p className="text-xs">LPK Saitama · {exam.kindLabel}</p>
                    <h1 className="text-base font-bold">{exam.title}</h1>
                    <p className="text-xs">
                        {title} · {exam.audience} · {exam.duration} menit
                        {exam.date && ` · ${exam.date}`}
                    </p>
                </div>
                {(withName || student) && (
                    <table className="text-xs">
                        <tbody>
                            <tr>
                                <td className="pr-2">Nama</td>
                                <td className="min-w-48 border-b border-black">
                                    {student?.name}
                                </td>
                            </tr>
                            <tr>
                                <td className="pt-2 pr-2">NIS</td>
                                <td className="border-b border-black pt-2 font-mono">
                                    {student?.nis}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                )}
            </div>
        </header>
    );
}

function AnswerSheet({
    exam,
    sections,
    student,
}: {
    exam: Props['exam'];
    sections: PaperSection[];
    student?: { nis: string; name: string };
}) {
    return (
        <>
            <PaperHeader
                exam={exam}
                title="Lembar jawaban"
                withName
                student={student}
            />
            <p className="mt-2 text-xs">
                Hitamkan satu lingkaran untuk setiap soal pilihan ganda. Soal
                isian: tulis jawaban di kotak.
            </p>
            {sections.map((section) => (
                <section
                    key={section.index}
                    className="mt-3 break-inside-avoid"
                >
                    <h2 className="text-xs font-bold">{section.name}</h2>
                    <ol className="mt-1 columns-3 gap-6">
                        {section.questions.map((question) => (
                            <li
                                key={question.id}
                                className="flex break-inside-avoid items-center gap-1.5 py-0.5"
                            >
                                <span className="w-6 text-right font-semibold tabular-nums">
                                    {question.number}
                                </span>
                                {question.type === 'pilihan_ganda' ? (
                                    question.options.map((option) => (
                                        <span
                                            key={option.key}
                                            className="flex size-5 items-center justify-center rounded-full border border-black text-[10px]"
                                        >
                                            {option.key}
                                        </span>
                                    ))
                                ) : (
                                    <span
                                        className={cn(
                                            'h-5 flex-1 border border-black',
                                        )}
                                    />
                                )}
                            </li>
                        ))}
                    </ol>
                </section>
            ))}
            <div className="mt-6 flex justify-end gap-10 text-xs">
                <span>Benar: ________</span>
                <span>Paraf guru: ________</span>
            </div>
        </>
    );
}

function Toggle({
    label,
    checked,
    onChange,
}: {
    label: string;
    checked: boolean;
    onChange: () => void;
}) {
    return (
        <label className="flex cursor-pointer items-center gap-2">
            <input
                type="checkbox"
                checked={checked}
                onChange={onChange}
                className="size-4 accent-primary"
            />
            {label}
        </label>
    );
}
