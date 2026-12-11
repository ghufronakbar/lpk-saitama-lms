import { formatSeconds } from '@/components/lms/format';

/** A measurement taken on FMD Fridays (FitnessStandard on the server). */
export type Measure = {
    type: string;
    label: string;
    short: string;
    unit: string;
    kind: 'time' | 'count' | 'decimal';
    target: number | null;
    lowerIsBetter: boolean;
};

/** Tick steps for a run-time axis, in seconds. */
export const TIME_STEPS = [15, 30, 60, 120, 300];

export function formatMeasure(measure: Measure, value: number): string {
    if (measure.kind === 'time') {
        return formatSeconds(value);
    }

    return value.toLocaleString('id-ID', { maximumFractionDigits: 1 });
}

export function withUnit(measure: Measure, value: number): string {
    return measure.kind === 'time'
        ? formatSeconds(value)
        : `${formatMeasure(measure, value)} ${measure.unit}`;
}

/** "≤ 12:00" or "≥ 35 kali". */
export function targetText(measure: Measure): string | null {
    if (measure.target === null) {
        return null;
    }

    return `${measure.lowerIsBetter ? '≤' : '≥'} ${withUnit(measure, measure.target)}`;
}

export function meets(measure: Measure, value: number | null): boolean | null {
    if (value === null || measure.target === null) {
        return null;
    }

    return measure.lowerIsBetter
        ? value <= measure.target
        : value >= measure.target;
}

/**
 * Mirror of FitnessStandard::parse for the live preview: 12:30, 12.30 and
 * 1230 are all 12 minutes 30 seconds. Returns undefined for invalid input.
 */
export function parseMeasure(
    measure: Measure,
    input: string,
): number | null | undefined {
    const text = input.trim();

    if (text === '') {
        return null;
    }

    if (measure.kind === 'time') {
        let minutes: number;
        let seconds: number;
        const split = text.match(/^(\d{1,2})[:.,'](\d{2})$/);

        if (split) {
            minutes = Number(split[1]);
            seconds = Number(split[2]);
        } else if (/^\d{3,4}$/.test(text)) {
            minutes = Math.floor(Number(text) / 100);
            seconds = Number(text) % 100;
        } else {
            return undefined;
        }

        const total = minutes * 60 + seconds;

        return seconds < 60 && total >= 240 && total <= 1800
            ? total
            : undefined;
    }

    if (measure.kind === 'count') {
        return /^\d{1,3}$/.test(text) && Number(text) <= 300
            ? Number(text)
            : undefined;
    }

    const value = Number(text.replace(',', '.'));
    const [min, max] = measure.type === 'tinggi_badan' ? [100, 230] : [30, 200];

    return Number.isFinite(value) && value >= min && value <= max
        ? Math.round(value * 10) / 10
        : undefined;
}

/** Change since the previous test, signed, and whether it is an improvement. */
export function deltaText(
    measure: Measure,
    delta: number,
): { text: string; better: boolean } | null {
    if (delta === 0) {
        return null;
    }

    const size =
        measure.kind === 'time'
            ? formatSeconds(Math.abs(delta))
            : formatMeasure(measure, Math.abs(delta));

    return {
        text: `${delta > 0 ? '+' : '−'}${size}`,
        better: measure.lowerIsBetter ? delta < 0 : delta > 0,
    };
}
