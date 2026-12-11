import { cn } from '@/lib/utils';

/**
 * A single-series horizontal bar: one hue for magnitude, value as text
 * beside it so the number never depends on reading the bar.
 */
export function Meter({
    value,
    max,
    label,
    valueLabel,
    className,
    barClassName,
}: {
    value: number;
    max: number;
    label?: React.ReactNode;
    valueLabel?: React.ReactNode;
    className?: string;
    barClassName?: string;
}) {
    const percent =
        max > 0 ? Math.min(100, Math.max(0, (value / max) * 100)) : 0;

    return (
        <div className={cn('space-y-1', className)}>
            {(label || valueLabel) && (
                <div className="flex items-baseline justify-between gap-2 text-sm">
                    <span className="truncate">{label}</span>
                    <span className="text-muted-foreground tabular-nums">
                        {valueLabel ?? value}
                    </span>
                </div>
            )}
            <div
                className="h-2 w-full overflow-hidden rounded-full bg-muted"
                role="meter"
                aria-valuenow={value}
                aria-valuemin={0}
                aria-valuemax={max}
            >
                <div
                    className={cn(
                        'h-full rounded-full bg-sky-600 dark:bg-sky-400',
                        barClassName,
                    )}
                    style={{ width: `${percent}%` }}
                />
            </div>
        </div>
    );
}
