import { Pill } from '@/components/lms/status-badge';
import { cn } from '@/lib/utils';

export type Criterion = {
    key: string;
    label: string;
    hint: string;
    levels: Record<string, string>;
};

export type InterviewSummary = {
    id: number;
    date: string;
    dateValue: string;
    average: number;
    result: string;
    resultLabel: string;
    scores: Record<string, number>;
    feedback: string | null;
};

export function average(value: number): string {
    return value.toLocaleString('id-ID', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 2,
    });
}

export function ResultPill({
    result,
    value,
}: {
    result: string;
    value?: number;
}) {
    return (
        <Pill tone={result === 'siap' ? 'good' : 'warning'}>
            {value !== undefined && `${average(value)} · `}
            {result === 'siap' ? 'Siap' : 'Perlu latihan'}
        </Pill>
    );
}

/** Six small bars, one per criterion, scored 1–5. */
export function ScoreBars({
    criteria,
    scores,
    className,
}: {
    criteria: Criterion[];
    scores: Record<string, number>;
    className?: string;
}) {
    return (
        <dl className={cn('grid gap-1.5 text-xs', className)}>
            {criteria.map((criterion) => {
                const score = scores[criterion.key] ?? 0;

                return (
                    <div
                        key={criterion.key}
                        className="grid grid-cols-[9rem_1fr_1.5rem] items-center gap-2"
                    >
                        <dt className="truncate text-muted-foreground">
                            {criterion.label}
                        </dt>
                        <dd
                            className="flex gap-0.5"
                            aria-label={`${score} dari 5`}
                        >
                            {[1, 2, 3, 4, 5].map((step) => (
                                <span
                                    key={step}
                                    className={cn(
                                        'h-2 flex-1 rounded-sm',
                                        step <= score
                                            ? 'bg-sky-600 dark:bg-sky-400'
                                            : 'bg-sky-100 dark:bg-sky-950',
                                    )}
                                />
                            ))}
                        </dd>
                        <dd className="text-right font-medium tabular-nums">
                            {score}
                        </dd>
                    </div>
                );
            })}
        </dl>
    );
}
