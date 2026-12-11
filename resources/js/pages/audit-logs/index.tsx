import { Head, Link, router } from '@inertiajs/react';
import { Eye, Gavel, PenLine, Search, X } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Pager } from '@/components/lms/pager';
import { EmptyState, PageHeader } from '@/components/lms/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { index as auditIndex } from '@/routes/audit-logs';
import type { Option, Paginated } from '@/types';

type Category = 'akses' | 'keputusan' | 'perubahan';

type LogRow = {
    id: number;
    at: string;
    user: string;
    role: string | null;
    action: string;
    label: string;
    category: Category;
    subject: {
        label: string;
        detail: string | null;
        href: string | null;
    } | null;
    details: string;
    ip: string | null;
    agent: string | null;
};

type Filters = {
    kategori: Category | null;
    pengguna: string | null;
    siswa: string | null;
    dari: string | null;
    sampai: string | null;
};

type Props = {
    logs: Paginated<LogRow>;
    filters: Filters;
    matchedStudents: string[] | null;
    categories: { value: Category; label: string; total: number }[];
    users: Option<string>[];
};

const ALL = 'semua';

const CATEGORY_ICON: Record<Category, LucideIcon> = {
    akses: Eye,
    keputusan: Gavel,
    perubahan: PenLine,
};

export default function AuditLogIndex({
    logs,
    filters,
    matchedStudents,
    categories,
    users,
}: Props) {
    const [search, setSearch] = useState(filters.siswa ?? '');
    const firstRender = useRef(true);
    const total = categories.reduce((sum, item) => sum + item.total, 0);
    const filtered = Object.values(filters).some(
        (value) => value !== null && value !== '',
    );

    const apply = (next: Partial<Filters>) => {
        const query = { ...filters, ...next };

        router.get(
            auditIndex.url({
                query: Object.fromEntries(
                    Object.entries(query).filter(
                        ([, value]) =>
                            value !== null && value !== '' && value !== ALL,
                    ),
                ),
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timeout = setTimeout(() => apply({ siswa: search }), 400);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <>
            <Head title="Log audit" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Log audit"
                    description="Siapa membuka data sensitif siswa, siapa memutuskan apa, dan siapa mengubah data siswa. Hanya bisa dibaca, tidak bisa diubah."
                />

                <div
                    className="flex flex-wrap gap-1.5"
                    role="group"
                    aria-label="Jenis catatan"
                >
                    <CategoryButton
                        active={!filters.kategori}
                        onClick={() => apply({ kategori: null })}
                    >
                        Semua
                        <Count>{total}</Count>
                    </CategoryButton>
                    {categories.map((category) => {
                        const Icon = CATEGORY_ICON[category.value];

                        return (
                            <CategoryButton
                                key={category.value}
                                active={filters.kategori === category.value}
                                onClick={() =>
                                    apply({ kategori: category.value })
                                }
                            >
                                <Icon className="size-3.5" aria-hidden />
                                {category.label}
                                <Count>{category.total}</Count>
                            </CategoryButton>
                        );
                    })}
                </div>

                <div className="flex flex-wrap items-end gap-2">
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Siswa: NIS atau nama"
                            className="pl-8"
                            aria-label="Cari siswa dengan NIS atau nama"
                        />
                    </div>
                    <Select
                        value={filters.pengguna ?? ALL}
                        onValueChange={(value) => apply({ pengguna: value })}
                    >
                        <SelectTrigger
                            className="w-full sm:w-60"
                            aria-label="Pengguna"
                        >
                            <SelectValue placeholder="Semua pengguna" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Semua pengguna</SelectItem>
                            {users.map((user) => (
                                <SelectItem key={user.value} value={user.value}>
                                    {user.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <label className="flex flex-1 flex-col gap-1 text-xs text-muted-foreground sm:flex-none">
                        Dari
                        <Input
                            type="date"
                            value={filters.dari ?? ''}
                            max={filters.sampai ?? undefined}
                            onChange={(event) =>
                                apply({ dari: event.target.value })
                            }
                            className="sm:w-40"
                        />
                    </label>
                    <label className="flex flex-1 flex-col gap-1 text-xs text-muted-foreground sm:flex-none">
                        Sampai
                        <Input
                            type="date"
                            value={filters.sampai ?? ''}
                            min={filters.dari ?? undefined}
                            onChange={(event) =>
                                apply({ sampai: event.target.value })
                            }
                            className="sm:w-40"
                        />
                    </label>
                    {filtered && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setSearch('');
                                router.get(auditIndex.url());
                            }}
                        >
                            <X aria-hidden />
                            Hapus saringan
                        </Button>
                    )}
                </div>

                {matchedStudents && (
                    <p className="text-sm text-muted-foreground">
                        {matchedStudents.length === 0
                            ? 'Tidak ada siswa dengan NIS atau nama itu.'
                            : `Siswa yang cocok: ${matchedStudents.join(', ')}${matchedStudents.length === 5 ? ', …' : ''}`}
                    </p>
                )}

                <div className="rounded-xl border bg-card">
                    {logs.data.length === 0 ? (
                        <EmptyState>Tidak ada catatan yang cocok.</EmptyState>
                    ) : (
                        <ul className="divide-y">
                            {logs.data.map((log) => (
                                <LogItem key={log.id} log={log} />
                            ))}
                        </ul>
                    )}
                </div>

                <Pager page={logs} />
            </div>
        </>
    );
}

AuditLogIndex.layout = {
    breadcrumbs: [{ title: 'Log audit', href: auditIndex() }],
};

function LogItem({ log }: { log: LogRow }) {
    const Icon = CATEGORY_ICON[log.category];

    return (
        <li className="grid grid-cols-1 gap-x-4 gap-y-1 px-4 py-3 text-sm md:grid-cols-[9rem_13rem_minmax(0,1fr)]">
            <div className="text-xs text-muted-foreground tabular-nums md:pt-0.5">
                {log.at}
            </div>
            <div className="min-w-0">
                <div className="truncate font-medium">{log.user}</div>
                {log.role && (
                    <div className="text-xs text-muted-foreground">
                        {log.role}
                    </div>
                )}
            </div>
            <div className="min-w-0">
                <div className="flex items-start gap-2">
                    <Icon
                        className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        aria-hidden
                    />
                    <div className="min-w-0">
                        <span className="font-medium">{log.label}</span>
                        {log.subject && (
                            <>
                                {' · '}
                                {log.subject.href ? (
                                    <Link
                                        href={log.subject.href}
                                        className="underline-offset-2 hover:underline"
                                    >
                                        {log.subject.label}
                                    </Link>
                                ) : (
                                    log.subject.label
                                )}
                                {log.subject.detail && (
                                    <span className="text-muted-foreground">
                                        {' '}
                                        ({log.subject.detail})
                                    </span>
                                )}
                            </>
                        )}
                        {log.details && (
                            <div className="text-xs break-words text-muted-foreground">
                                {log.details}
                            </div>
                        )}
                        {log.ip && (
                            <div
                                className="truncate text-xs text-muted-foreground/80"
                                title={log.agent ?? undefined}
                            >
                                IP {log.ip}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </li>
    );
}

function CategoryButton({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-sm font-medium transition-colors',
                active
                    ? 'border-foreground bg-foreground text-background'
                    : 'hover:bg-accent',
            )}
        >
            {children}
        </button>
    );
}

function Count({ children }: { children: React.ReactNode }) {
    return (
        <span className="rounded bg-muted px-1.5 text-xs text-muted-foreground tabular-nums">
            {children}
        </span>
    );
}
