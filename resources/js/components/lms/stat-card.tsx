import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

export function StatCard({
    label,
    value,
    hint,
    icon: Icon,
    href,
    className,
}: {
    label: string;
    value: React.ReactNode;
    hint?: React.ReactNode;
    icon?: LucideIcon;
    /** Makes the whole card a link to the page behind the number. */
    href?: string;
    className?: string;
}) {
    const body = (
        <>
            <div className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
                <span>{label}</span>
                {Icon && <Icon className="size-4" aria-hidden />}
            </div>
            <div className="text-2xl font-semibold tracking-tight tabular-nums">
                {value}
            </div>
            {hint && (
                <div className="text-xs text-muted-foreground">{hint}</div>
            )}
        </>
    );
    const classes = cn(
        'flex flex-col gap-1 rounded-xl border bg-card p-4 text-card-foreground',
        href &&
            'transition-colors hover:border-foreground/20 hover:bg-accent/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
        className,
    );

    return href ? (
        <Link href={href} className={classes}>
            {body}
        </Link>
    ) : (
        <div className={classes}>{body}</div>
    );
}
