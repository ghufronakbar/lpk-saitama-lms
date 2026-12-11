import { cn } from '@/lib/utils';

export function SectionCard({
    title,
    description,
    action,
    className,
    contentClassName,
    children,
}: {
    title: string;
    description?: React.ReactNode;
    action?: React.ReactNode;
    className?: string;
    contentClassName?: string;
    children: React.ReactNode;
}) {
    return (
        <section
            className={cn(
                'flex flex-col rounded-xl border bg-card text-card-foreground',
                className,
            )}
        >
            <header className="flex items-start justify-between gap-4 border-b px-4 py-3">
                <div className="space-y-0.5">
                    <h2 className="text-sm font-semibold">{title}</h2>
                    {description && (
                        <p className="text-xs text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action}
            </header>
            <div className={cn('flex-1 p-4', contentClassName)}>{children}</div>
        </section>
    );
}

export function EmptyState({ children }: { children: React.ReactNode }) {
    return (
        <p className="py-6 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}

export function PageHeader({
    title,
    description,
    action,
}: {
    title: string;
    description?: React.ReactNode;
    action?: React.ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-4">
            <div className="space-y-1">
                <h1 className="text-xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description && (
                    <p className="max-w-3xl text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {action}
        </div>
    );
}

export function SampleNotice({ children }: { children?: React.ReactNode }) {
    return (
        <div className="rounded-lg border border-dashed border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
            {children ??
                'Data di halaman ini adalah contoh untuk presentasi MVP, bukan data siswa asli.'}
        </div>
    );
}
