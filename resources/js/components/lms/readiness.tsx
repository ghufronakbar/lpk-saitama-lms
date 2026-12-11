import { CheckCircle2, CircleAlert, CircleMinus, CircleX } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Pill } from '@/components/lms/status-badge';
import type { Tone } from '@/components/lms/status-badge';
import { cn } from '@/lib/utils';

export type ItemStatus = 'good' | 'warning' | 'bad' | 'none';
export type Indicator = 'hijau' | 'kuning' | 'merah';

export type ReadinessItem = {
    key: string;
    label: string;
    status: ItemStatus;
    value: string;
    target?: string;
    details?: string[];
};

export const INDICATOR_LABEL: Record<Indicator, string> = {
    hijau: 'Hijau',
    kuning: 'Kuning',
    merah: 'Merah',
};

const INDICATOR_TONE: Record<Indicator, Tone> = {
    hijau: 'good',
    kuning: 'warning',
    merah: 'critical',
};

const INDICATOR_ICON: Record<Indicator, LucideIcon> = {
    hijau: CheckCircle2,
    kuning: CircleAlert,
    merah: CircleX,
};

export const ITEM_TEXT: Record<ItemStatus, string> = {
    good: 'memenuhi',
    warning: 'perlu perhatian',
    bad: 'belum memenuhi',
    none: 'tidak dinilai',
};

const ITEM_ICON: Record<ItemStatus, LucideIcon> = {
    good: CheckCircle2,
    warning: CircleAlert,
    bad: CircleX,
    none: CircleMinus,
};

const ITEM_COLOR: Record<ItemStatus, string> = {
    good: 'text-emerald-600 dark:text-emerald-400',
    warning: 'text-amber-600 dark:text-amber-400',
    bad: 'text-rose-600 dark:text-rose-400',
    none: 'text-muted-foreground',
};

/** Overall readiness: icon + word, never colour alone (K-024). */
export function IndicatorPill({
    indicator,
    className,
}: {
    indicator: Indicator;
    className?: string;
}) {
    const Icon = INDICATOR_ICON[indicator];

    return (
        <Pill tone={INDICATOR_TONE[indicator]} className={className}>
            <Icon className="size-3" aria-hidden />
            {INDICATOR_LABEL[indicator]}
        </Pill>
    );
}

export function ItemIcon({
    item,
    className,
}: {
    item: Pick<ReadinessItem, 'label' | 'status' | 'value'>;
    className?: string;
}) {
    const Icon = ITEM_ICON[item.status];
    const text = `${item.label}: ${ITEM_TEXT[item.status]}${item.value && item.value !== '—' ? ` (${item.value})` : ''}`;

    return (
        <Icon
            className={cn(
                'size-4 shrink-0',
                ITEM_COLOR[item.status],
                className,
            )}
            role="img"
            aria-label={text}
        >
            <title>{text}</title>
        </Icon>
    );
}
