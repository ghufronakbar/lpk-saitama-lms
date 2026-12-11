import { useEffect, useMemo, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

export type TrendPoint = { date: string; value: number };

type Reference = { value: number; label: string };

/**
 * A single-series trend line with reference lines (targets or thresholds).
 * One hue, 2px line, 8px dots with a surface ring, hairline grid, the
 * latest value labelled at the end, and a crosshair that snaps to the
 * nearest test with a tooltip (also reachable with the arrow keys).
 *
 * For "lower is better" (run time) the axis is flipped, so up always
 * means better and the target reads the same way.
 */
export function TrendChart({
    points,
    references = [],
    lowerIsBetter = false,
    format = (value) => String(value),
    domain,
    steps,
    label,
    height = 220,
    className,
}: {
    points: TrendPoint[];
    references?: Reference[];
    lowerIsBetter?: boolean;
    format?: (value: number) => string;
    domain?: [number, number];
    /** Allowed tick steps, e.g. [30, 60, 120] seconds for a time axis. */
    steps?: number[];
    label: string;
    height?: number;
    className?: string;
}) {
    const box = useRef<HTMLDivElement>(null);
    const [width, setWidth] = useState(600);
    const [active, setActive] = useState<number | null>(null);

    useEffect(() => {
        const element = box.current;

        if (!element) {
            return;
        }

        const observer = new ResizeObserver(([entry]) =>
            setWidth(Math.max(240, Math.round(entry.contentRect.width))),
        );
        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    const margin = { top: 16, right: 56, bottom: 28, left: 44 };
    const plotWidth = width - margin.left - margin.right;
    const plotHeight = height - margin.top - margin.bottom;

    const { min, max, ticks } = useMemo(() => {
        const values = [
            ...points.map((p) => p.value),
            ...references.map((r) => r.value),
        ];
        const [low, high] = domain ?? [
            Math.min(...values),
            Math.max(...values),
        ];

        return niceScale(low, high, steps);
    }, [points, references, domain, steps]);

    if (points.length === 0) {
        return (
            <p className="flex h-24 items-center justify-center rounded-md border border-dashed text-sm text-muted-foreground">
                Belum ada data.
            </p>
        );
    }

    const x = (index: number) =>
        margin.left +
        (points.length === 1
            ? plotWidth / 2
            : (index / (points.length - 1)) * plotWidth);
    const y = (value: number) => {
        const ratio = (value - min) / (max - min || 1);

        return margin.top + (lowerIsBetter ? ratio : 1 - ratio) * plotHeight;
    };

    const path = points
        .map((p, i) => `${i === 0 ? 'M' : 'L'}${x(i)},${y(p.value)}`)
        .join(' ');

    // Thin the date labels so they never collide (~56px apart).
    const every = Math.max(1, Math.ceil(points.length / (plotWidth / 56)));
    const last = points.length - 1;
    const shown = active ?? null;

    const pick = (clientX: number) => {
        const rect = box.current?.getBoundingClientRect();

        if (!rect) {
            return;
        }

        const relative = clientX - rect.left - margin.left;
        const index =
            points.length === 1
                ? 0
                : Math.round((relative / plotWidth) * (points.length - 1));
        setActive(Math.min(last, Math.max(0, index)));
    };

    return (
        <figure className={cn('space-y-1', className)}>
            <div
                ref={box}
                className="relative w-full touch-pan-y outline-none focus-visible:ring-2 focus-visible:ring-ring"
                style={{ height }}
                tabIndex={0}
                role="img"
                aria-label={`${label}: ${points.map((p) => `${p.date} ${format(p.value)}`).join(', ')}`}
                onPointerMove={(event) => pick(event.clientX)}
                onPointerDown={(event) => pick(event.clientX)}
                onPointerLeave={() => setActive(null)}
                onBlur={() => setActive(null)}
                onKeyDown={(event) => {
                    if (
                        event.key === 'ArrowRight' ||
                        event.key === 'ArrowLeft'
                    ) {
                        event.preventDefault();
                        const step = event.key === 'ArrowRight' ? 1 : -1;
                        setActive((current) =>
                            Math.min(
                                last,
                                Math.max(
                                    0,
                                    (current ?? last) +
                                        (current === null ? 0 : step),
                                ),
                            ),
                        );
                    }
                }}
            >
                <svg
                    width={width}
                    height={height}
                    className="absolute inset-0 overflow-visible"
                    aria-hidden
                >
                    {ticks.map((tick) => (
                        <g key={tick}>
                            <line
                                x1={margin.left}
                                x2={margin.left + plotWidth}
                                y1={y(tick)}
                                y2={y(tick)}
                                className="stroke-border"
                                strokeWidth={1}
                                shapeRendering="crispEdges"
                            />
                            <text
                                x={margin.left - 8}
                                y={y(tick)}
                                dy="0.32em"
                                textAnchor="end"
                                className="fill-muted-foreground text-[11px] tabular-nums"
                            >
                                {format(tick)}
                            </text>
                        </g>
                    ))}

                    {references.map((reference) => (
                        <g key={reference.label}>
                            <line
                                x1={margin.left}
                                x2={margin.left + plotWidth}
                                y1={y(reference.value)}
                                y2={y(reference.value)}
                                className="stroke-foreground/60"
                                strokeWidth={1}
                                strokeDasharray="4 3"
                            />
                            <text
                                x={margin.left + plotWidth + 6}
                                y={y(reference.value)}
                                dy="0.32em"
                                className="fill-foreground text-[11px] font-medium"
                            >
                                {reference.label}
                            </text>
                        </g>
                    ))}

                    {points.map(
                        (point, index) =>
                            (index % every === 0 || index === last) &&
                            (index === last || last - index >= every / 2) && (
                                <text
                                    key={`x-${index}`}
                                    x={x(index)}
                                    y={height - 8}
                                    textAnchor="middle"
                                    className="fill-muted-foreground text-[11px]"
                                >
                                    {point.date}
                                </text>
                            ),
                    )}

                    {shown !== null && (
                        <line
                            x1={x(shown)}
                            x2={x(shown)}
                            y1={margin.top}
                            y2={margin.top + plotHeight}
                            className="stroke-muted-foreground/50"
                            strokeWidth={1}
                        />
                    )}

                    <path
                        d={path}
                        fill="none"
                        className="stroke-sky-600 dark:stroke-sky-400"
                        strokeWidth={2}
                        strokeLinejoin="round"
                        strokeLinecap="round"
                    />

                    {points.map((point, index) => (
                        <circle
                            key={`p-${index}`}
                            cx={x(index)}
                            cy={y(point.value)}
                            r={shown === index ? 6 : 4}
                            className="fill-sky-600 stroke-card dark:fill-sky-400"
                            strokeWidth={2}
                        />
                    ))}

                    {/* The latest value is labelled at the end of the line. */}
                    {shown === null && (
                        <text
                            x={x(last) + 8}
                            y={y(points[last].value)}
                            dy={-8}
                            className="fill-foreground text-xs font-semibold tabular-nums"
                        >
                            {format(points[last].value)}
                        </text>
                    )}
                </svg>

                {shown !== null && (
                    <div
                        className="pointer-events-none absolute z-10 min-w-24 -translate-x-1/2 rounded-md border bg-popover px-2.5 py-1.5 text-xs shadow-md"
                        style={{
                            left: Math.min(Math.max(x(shown), 56), width - 56),
                            top: Math.max(0, y(points[shown].value) - 56),
                        }}
                    >
                        <div className="text-sm font-semibold tabular-nums">
                            {format(points[shown].value)}
                        </div>
                        <div className="text-muted-foreground">
                            {points[shown].date}
                        </div>
                    </div>
                )}
            </div>
            {lowerIsBetter && (
                <figcaption className="text-xs text-muted-foreground">
                    Sumbu dibalik: makin tinggi titiknya, makin cepat.
                </figcaption>
            )}
        </figure>
    );
}

/** Round axis bounds and 4–6 ticks at 1, 2, 2.5 or 5 × 10ⁿ steps. */
function niceScale(low: number, high: number, steps?: number[]) {
    if (low === high) {
        low -= 1;
        high += 1;
    }

    const rough = (high - low) / 4;
    const power = 10 ** Math.floor(Math.log10(rough));
    const candidates = steps ?? [1, 2, 2.5, 5, 10].map((m) => m * power);
    const step =
        candidates.find((s) => s >= rough) ??
        candidates[candidates.length - 1] ??
        rough;
    const min = Math.floor(low / step) * step;
    const max = Math.ceil(high / step) * step;
    const ticks: number[] = [];

    for (let tick = min; tick <= max + step / 2; tick += step) {
        ticks.push(Math.round(tick * 1000) / 1000);
    }

    return { min, max, ticks };
}
