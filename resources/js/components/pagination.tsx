import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

export function Pagination({
    pagination,
    className,
}: {
    pagination: Paginated<unknown>;
    className?: string;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className={cn('flex flex-wrap items-center gap-1', className)}
            aria-label="Pagination"
        >
            {pagination.links.map((link, index) =>
                link.url ? (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll
                        className={cn(
                            'inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border px-3 text-sm transition-[background-color,border-color,color,scale] duration-150 ease-out active:scale-[0.96] motion-reduce:scale-100',
                            link.active
                                ? 'border-primary bg-primary text-primary-foreground shadow-sm hover:bg-primary/90'
                                : 'hover:border-primary/30 hover:bg-muted',
                        )}
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ) : (
                    <span
                        key={index}
                        className="rounded-md border px-3 py-1 text-sm text-muted-foreground opacity-50"
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ),
            )}
        </nav>
    );
}
