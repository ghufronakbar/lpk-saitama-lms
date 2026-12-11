import { cn } from '@/lib/utils';

type Point = { date: string; value: number };

/**
 * Single-series trend line with an optional target reference line.
 * One hue, 2px line, recessive target; the latest value is labelled
 * directly and every point carries a native tooltip.
 */
export function Sparkline({
    points,
    target,
    lowerIsBetter = false,
    format = (value) => String(value),
    className,
    label,
}: {
    points: Point[];
    target?: number | null;
    lowerIsBetter?: boolean;
    format?: (value: number) => string;
    className?: string;
    label: string;
}) {
    if (points.length === 0) {
        return (
            <figure className={cn('space-y-1', className)}>
                <figcaption className="text-sm">{label}</figcaption>
                <p className="flex h-16 items-center justify-center rounded-md border border-dashed text-xs text-muted-foreground">
                    Belum ada data tes.
                </p>
            </figure>
        );
    }

    // Work in percentages so the chart fills its column; the line is drawn
    // in a stretched SVG (non-scaling stroke) and the dots are HTML so they
    // stay round. For "lower is better" (run time) the axis is flipped, so
    // up always means better and the target line reads the same way.
    const padY = 12;
    const values = points.map((point) => point.value);
    const all = target != null ? [...values, target] : values;
    const min = Math.min(...all);
    const max = Math.max(...all);
    const span = max - min || 1;

    const x = (index: number) =>
        points.length === 1 ? 50 : 2 + (index / (points.length - 1)) * 96;
    const y = (value: number) => {
        const ratio = (value - min) / span;

        return padY + (lowerIsBetter ? ratio : 1 - ratio) * (100 - padY * 2);
    };

    const path = points
        .map(
            (point, index) =>
                `${index === 0 ? 'M' : 'L'}${x(index)},${y(point.value)}`,
        )
        .join(' ');

    const last = points[points.length - 1];
    const met =
        target == null
            ? null
            : lowerIsBetter
              ? last.value <= target
              : last.value >= target;

    return (
        <figure className={cn('space-y-1', className)}>
            <figcaption className="flex flex-wrap items-baseline justify-between gap-x-2 text-sm">
                <span>{label}</span>
                <span className="tabular-nums">
                    <span className="font-semibold">{format(last.value)}</span>
                    {target != null && (
                        <span
                            className={cn(
                                'ml-1.5 text-xs',
                                met
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : 'text-amber-700 dark:text-amber-400',
                            )}
                        >
                            {met ? '✓ memenuhi' : '✗ belum'} (target{' '}
                            {lowerIsBetter ? '≤' : '≥'} {format(target)})
                        </span>
                    )}
                </span>
            </figcaption>
            <div
                className="relative h-16 w-full"
                role="img"
                aria-label={`${label}: ${points.map((point) => `${point.date} ${format(point.value)}`).join(', ')}`}
            >
                <svg
                    viewBox="0 0 100 100"
                    preserveAspectRatio="none"
                    className="absolute inset-0 size-full overflow-visible"
                    aria-hidden
                >
                    {target != null && (
                        <line
                            x1={0}
                            x2={100}
                            y1={y(target)}
                            y2={y(target)}
                            className="stroke-muted-foreground/60"
                            strokeWidth={1}
                            strokeDasharray="3 3"
                            vectorEffect="non-scaling-stroke"
                        />
                    )}
                    <path
                        d={path}
                        fill="none"
                        className="stroke-sky-600 dark:stroke-sky-400"
                        strokeWidth={2}
                        strokeLinejoin="round"
                        strokeLinecap="round"
                        vectorEffect="non-scaling-stroke"
                    />
                </svg>
                {points.map((point, index) => (
                    <span
                        key={`${point.date}-${index}`}
                        title={`${point.date}: ${format(point.value)}`}
                        className="group absolute flex size-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center"
                        style={{
                            left: `${x(index)}%`,
                            top: `${y(point.value)}%`,
                        }}
                    >
                        <span
                            className={cn(
                                'rounded-full border-2 border-card bg-sky-600 group-hover:scale-125 dark:bg-sky-400',
                                index === points.length - 1
                                    ? 'size-2.5'
                                    : 'size-2',
                            )}
                        />
                    </span>
                ))}
            </div>
            <div className="flex justify-between text-[11px] text-muted-foreground">
                <span>{points[0].date}</span>
                <span>{last.date}</span>
            </div>
        </figure>
    );
}
