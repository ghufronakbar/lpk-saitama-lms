import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ChevronRight,
    CircleCheck,
    Inbox,
    ShieldAlert,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { EmptyState } from '@/components/lms/section-card';
import { cn } from '@/lib/utils';

export type Task = {
    key: string;
    label: string;
    detail: string;
    count: number;
    href: string;
    tone: 'critical' | 'warning' | 'info' | 'good';
};

const ICON: Record<Task['tone'], LucideIcon> = {
    critical: ShieldAlert,
    warning: AlertTriangle,
    info: Inbox,
    good: CircleCheck,
};

const COLOR: Record<Task['tone'], string> = {
    critical: 'text-rose-600 dark:text-rose-400',
    warning: 'text-amber-600 dark:text-amber-400',
    info: 'text-sky-600 dark:text-sky-400',
    good: 'text-emerald-600 dark:text-emerald-400',
};

/**
 * Things waiting on the user, each a link to where it is done. Colour sits on
 * the icon only; the text says what it is.
 */
export function TaskList({
    tasks,
    empty = 'Tidak ada yang menunggu. Semua beres.',
}: {
    tasks: Task[];
    empty?: string;
}) {
    if (tasks.length === 0) {
        return <EmptyState>{empty}</EmptyState>;
    }

    return (
        <ul className="-mx-2 divide-y">
            {tasks.map((task, index) => {
                const Icon = ICON[task.tone];

                return (
                    <li key={`${task.key}-${index}`}>
                        <Link
                            href={task.href}
                            className="flex items-center gap-3 rounded-md px-2 py-2.5 hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <Icon
                                className={cn(
                                    'size-4 shrink-0',
                                    COLOR[task.tone],
                                )}
                                aria-hidden
                            />
                            <div className="min-w-0 flex-1">
                                <div className="text-sm font-medium">
                                    {task.label}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {task.detail}
                                </div>
                            </div>
                            {task.count > 0 && (
                                <span className="rounded-md bg-muted px-2 py-0.5 text-sm font-semibold tabular-nums">
                                    {task.count}
                                </span>
                            )}
                            <ChevronRight
                                className="size-4 shrink-0 text-muted-foreground"
                                aria-hidden
                            />
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}
