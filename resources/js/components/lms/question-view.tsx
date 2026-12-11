import { Check, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { JapaneseText } from '@/components/lms/japanese-text';
import type { QuestionAudio } from '@/components/lms/listening-audio';
import { ListeningAudio } from '@/components/lms/listening-audio';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export type QuestionOption = { key: string; text: string };

/** A question as the server sends it (App\Support\Exams\AttemptPaper). */
export type PaperQuestion = {
    id: number;
    number: number | null;
    type: 'pilihan_ganda' | 'isian';
    category: string;
    categoryLabel: string;
    prompt: string;
    unit: string | null;
    image: string | null;
    audio: QuestionAudio | null;
    options: QuestionOption[];
    answerKey?: string;
    accepted?: string[];
    explanation?: string | null;
    chapter?: string | null;
};

export type PaperSection = {
    index: number;
    name: string;
    minutes: number | null;
    questions: PaperQuestion[];
};

/** Number, picture, audio and prompt of one question. */
export function QuestionBody({
    question,
    audio,
    className,
}: {
    question: PaperQuestion;
    audio?: ReactNode;
    className?: string;
}) {
    return (
        <div className={cn('space-y-3', className)}>
            {question.image && (
                <img
                    src={question.image}
                    alt={`Gambar soal ${question.number ?? ''}`}
                    className="max-h-72 rounded-lg border bg-white object-contain"
                    loading="lazy"
                />
            )}
            {question.audio &&
                (audio ?? <ListeningAudio audio={question.audio} />)}
            <p className="text-base leading-relaxed">
                <JapaneseText text={question.prompt} />
            </p>
        </div>
    );
}

/**
 * Large tap targets for phones. In review mode it marks the right answer
 * and the student's wrong choice.
 */
export function ChoiceOptions({
    question,
    value,
    onChange,
    disabled = false,
    reviewKey,
}: {
    question: PaperQuestion;
    value: string | null;
    onChange?: (key: string) => void;
    disabled?: boolean;
    reviewKey?: string;
}) {
    return (
        <div className="grid gap-2" role="radiogroup">
            {question.options.map((option, index) => {
                const chosen = value === option.key;
                // Letters follow the order on screen; with shuffled options the
                // stored key (option.key) stays the original one.
                const letter = String.fromCharCode(65 + index);
                const isKey = reviewKey === option.key;
                const isWrongChoice =
                    reviewKey !== undefined && chosen && !isKey;

                return (
                    <button
                        key={option.key}
                        type="button"
                        role="radio"
                        aria-checked={chosen}
                        disabled={disabled}
                        onClick={() => onChange?.(option.key)}
                        className={cn(
                            'flex min-h-12 w-full items-center gap-3 rounded-lg border px-3 py-2 text-left text-base transition-colors',
                            !disabled && 'hover:bg-accent',
                            chosen &&
                                reviewKey === undefined &&
                                'border-primary bg-primary/10 ring-1 ring-primary',
                            isKey &&
                                'border-emerald-500 bg-emerald-50 dark:bg-emerald-950',
                            isWrongChoice &&
                                'border-rose-500 bg-rose-50 dark:bg-rose-950',
                            disabled && 'cursor-default',
                        )}
                    >
                        <span
                            className={cn(
                                'flex size-7 shrink-0 items-center justify-center rounded-full border text-sm font-semibold',
                                chosen &&
                                    reviewKey === undefined &&
                                    'border-primary bg-primary text-primary-foreground',
                            )}
                        >
                            {letter}
                        </span>
                        <span className="flex-1">
                            <JapaneseText text={option.text} />
                        </span>
                        {isKey && (
                            <Check
                                className="size-4 text-emerald-600"
                                aria-label="Jawaban benar"
                            />
                        )}
                        {isWrongChoice && (
                            <X
                                className="size-4 text-rose-600"
                                aria-label="Jawaban siswa"
                            />
                        )}
                    </button>
                );
            })}
        </div>
    );
}

export function ShortAnswer({
    question,
    value,
    onChange,
    disabled = false,
}: {
    question: PaperQuestion;
    value: string;
    onChange?: (value: string) => void;
    disabled?: boolean;
}) {
    return (
        <label className="flex max-w-sm items-center gap-2">
            <span className="text-sm text-muted-foreground">Jawab:</span>
            <Input
                value={value}
                onChange={(event) => onChange?.(event.target.value)}
                disabled={disabled}
                inputMode={
                    question.category === 'matematika' ? 'decimal' : 'text'
                }
                autoComplete="off"
                className="h-11 text-base"
                aria-label={`Jawaban soal ${question.number ?? ''}`}
            />
            {question.unit && (
                <span className="text-sm font-medium">{question.unit}</span>
            )}
        </label>
    );
}

/** The key as a teacher reads it: "B · 時計" or "6.016,2 (juga: 6016.2)". */
export function AnswerKey({ question }: { question: PaperQuestion }) {
    if (question.answerKey === undefined) {
        return null;
    }

    const option = question.options.find((o) => o.key === question.answerKey);

    return (
        <span>
            <span className="font-semibold">{question.answerKey}</span>
            {option && (
                <>
                    {' · '}
                    <JapaneseText text={option.text} hideFurigana />
                </>
            )}
            {question.unit && ` ${question.unit}`}
            {question.accepted && question.accepted.length > 0 && (
                <span className="text-muted-foreground">
                    {' '}
                    (juga: {question.accepted.join(', ')})
                </span>
            )}
        </span>
    );
}
