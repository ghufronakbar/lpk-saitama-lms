import { Pill } from '@/components/lms/status-badge';

export function percent(value: number | null | undefined) {
    return value === null || value === undefined
        ? '—'
        : `${Number(value).toLocaleString('id-ID')}%`;
}

/** 725 → "12:05" (minutes:seconds), used for the 2.4 km run. */
export function formatSeconds(total: number) {
    const minutes = Math.floor(total / 60);
    const seconds = Math.round(total % 60);

    return `${minutes}:${String(seconds).padStart(2, '0')}`;
}

export function ScorePill({
    score,
    passed,
}: {
    score: number | string | null;
    passed: boolean | null;
}) {
    if (score === null) {
        return <Pill>Belum dinilai</Pill>;
    }

    return (
        <Pill tone={passed ? 'good' : 'critical'}>
            {Number(score).toLocaleString('id-ID')}% ·{' '}
            {passed ? 'Lulus' : 'Belum lulus'}
        </Pill>
    );
}
