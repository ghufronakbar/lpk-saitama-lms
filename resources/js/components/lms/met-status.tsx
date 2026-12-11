import { CheckCircle2, CircleAlert } from 'lucide-react';
import { Pill } from '@/components/lms/status-badge';

/** Icon beside a value: met the rule-set target or not (never colour alone). */
export function MetIcon({ met }: { met: boolean | null }) {
    if (met === null) {
        return null;
    }

    return met ? (
        <CheckCircle2
            className="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
            aria-label="memenuhi target"
        />
    ) : (
        <CircleAlert
            className="size-3.5 shrink-0 text-amber-600 dark:text-amber-400"
            aria-label="belum memenuhi target"
        />
    );
}

export function MetPill({ met }: { met: boolean | null }) {
    if (met === null) {
        return null;
    }

    return (
        <Pill tone={met ? 'good' : 'warning'}>
            {met ? (
                <CheckCircle2 className="size-3" aria-hidden />
            ) : (
                <CircleAlert className="size-3" aria-hidden />
            )}
            {met ? 'Memenuhi' : 'Belum memenuhi'}
        </Pill>
    );
}
