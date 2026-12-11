import { cn } from '@/lib/utils';
import type { ModuleStatus } from '@/types';

const lifecycleTone: Record<string, string> = {
    aktif: 'bg-sky-50 text-sky-800 ring-sky-200 dark:bg-sky-950 dark:text-sky-200 dark:ring-sky-800',
    direkomendasikan:
        'bg-violet-50 text-violet-800 ring-violet-200 dark:bg-violet-950 dark:text-violet-200 dark:ring-violet-800',
    seleksi:
        'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-950 dark:text-amber-200 dark:ring-amber-800',
    lolos_seleksi:
        'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-200 dark:ring-emerald-800',
    pelatihan_pemerintah:
        'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-200 dark:ring-emerald-800',
    berangkat:
        'bg-teal-50 text-teal-800 ring-teal-200 dark:bg-teal-950 dark:text-teal-200 dark:ring-teal-800',
    di_jepang:
        'bg-teal-50 text-teal-800 ring-teal-200 dark:bg-teal-950 dark:text-teal-200 dark:ring-teal-800',
    alumni: 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700',
    berhenti:
        'bg-rose-50 text-rose-800 ring-rose-200 dark:bg-rose-950 dark:text-rose-200 dark:ring-rose-800',
};

const toneClass = {
    neutral:
        'bg-muted text-muted-foreground ring-border dark:bg-muted dark:text-muted-foreground',
    good: 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-200 dark:ring-emerald-800',
    warning:
        'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-950 dark:text-amber-200 dark:ring-amber-800',
    critical:
        'bg-rose-50 text-rose-800 ring-rose-200 dark:bg-rose-950 dark:text-rose-200 dark:ring-rose-800',
    info: 'bg-sky-50 text-sky-800 ring-sky-200 dark:bg-sky-950 dark:text-sky-200 dark:ring-sky-800',
} as const;

export type Tone = keyof typeof toneClass;

export function Pill({
    tone = 'neutral',
    className,
    children,
}: {
    tone?: Tone;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset',
                toneClass[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}

export function LifecycleBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-md px-1.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset',
                lifecycleTone[status] ?? toneClass.neutral,
            )}
        >
            {label}
        </span>
    );
}

export function moduleStatusLabel(status: ModuleStatus, phase: string) {
    switch (status) {
        case 'siap':
            return 'Siap dicoba';
        case 'rencana':
            return `Rencana Fase ${phase}`;
        case 'segera':
            return 'Segera hadir';
    }
}

export function ModuleStatusBadge({
    status,
    phase,
}: {
    status: ModuleStatus;
    phase: string;
}) {
    const tone: Tone =
        status === 'siap' ? 'good' : status === 'rencana' ? 'info' : 'neutral';

    return <Pill tone={tone}>{moduleStatusLabel(status, phase)}</Pill>;
}
