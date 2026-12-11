import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

/** "1–30 dari 171" + previous/next, for Laravel paginators. */
export function Pager<T>({ page }: { page: Paginated<T> }) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className="flex items-center justify-between gap-2 text-sm"
            aria-label="Halaman"
        >
            <span className="text-muted-foreground">
                {page.from}–{page.to} dari {page.total}
            </span>
            <div className="flex gap-2">
                {[
                    { url: page.prev_page_url, label: 'Sebelumnya' },
                    { url: page.next_page_url, label: 'Berikutnya' },
                ].map(({ url, label }) => (
                    <Button
                        key={label}
                        variant="outline"
                        size="sm"
                        disabled={!url}
                        asChild={!!url}
                    >
                        {url ? (
                            <Link href={url} preserveScroll>
                                {label}
                            </Link>
                        ) : (
                            <span>{label}</span>
                        )}
                    </Button>
                ))}
            </div>
        </nav>
    );
}
