import { router } from '@inertiajs/react';

import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

type PaginationProps = {
    meta: Pick<
        Paginated<unknown>,
        'current_page' | 'last_page' | 'from' | 'to' | 'total' | 'per_page'
    >;
    urlForPage: (page: number) => string;
    className?: string;
};

const buttonClass =
    'inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-line px-2 text-xs font-semibold text-ink transition-colors hover:bg-tint-1 disabled:cursor-not-allowed disabled:opacity-40';

/**
 * Build a compact window of page numbers, using `null` for gaps so the UI can
 * render ellipses without showing every page when the dataset is large.
 */
function pageWindow(current: number, last: number): (number | null)[] {
    if (last <= 7) {
        return Array.from({ length: last }, (_, index) => index + 1);
    }

    const pages = new Set<number>([1, last, current - 1, current, current + 1]);

    if (current <= 3) {
        [2, 3, 4].forEach((page) => pages.add(page));
    }

    if (current >= last - 2) {
        [last - 3, last - 2, last - 1].forEach((page) => pages.add(page));
    }

    const sorted = [...pages]
        .filter((page) => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    const result: (number | null)[] = [];

    sorted.forEach((page, index) => {
        if (index > 0 && page - sorted[index - 1] > 1) {
            result.push(null);
        }

        result.push(page);
    });

    return result;
}

export default function Pagination({
    meta,
    urlForPage,
    className,
}: PaginationProps) {
    const { current_page: current, last_page: last, from, to, total } = meta;

    if (last <= 1) {
        return (
            <p className={cn('mt-4 text-xs text-muted', className)}>
                {total} {total === 1 ? 'record' : 'records'}
            </p>
        );
    }

    function visit(page: number): void {
        router.visit(urlForPage(page), {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <div
            className={cn(
                'mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4',
                className,
            )}
        >
            <p className="text-xs text-muted">
                Showing{' '}
                <span className="font-semibold text-ink">{from ?? 0}</span>
                {'–'}
                <span className="font-semibold text-ink">
                    {to ?? 0}
                </span> of{' '}
                <span className="font-semibold text-ink">{total}</span>
            </p>

            <nav aria-label="Pagination" className="flex items-center gap-1">
                <button
                    type="button"
                    onClick={() => visit(current - 1)}
                    disabled={current <= 1}
                    className={buttonClass}
                >
                    Previous
                </button>

                {pageWindow(current, last).map((page, index) =>
                    page === null ? (
                        <span
                            key={`gap-${index}`}
                            aria-hidden="true"
                            className="px-1 text-xs text-muted"
                        >
                            …
                        </span>
                    ) : (
                        <button
                            key={page}
                            type="button"
                            onClick={() => visit(page)}
                            aria-current={page === current ? 'page' : undefined}
                            className={cn(
                                buttonClass,
                                page === current &&
                                    'border-primary bg-primary text-white hover:bg-primary/90',
                            )}
                        >
                            {page}
                        </button>
                    ),
                )}

                <button
                    type="button"
                    onClick={() => visit(current + 1)}
                    disabled={current >= last}
                    className={buttonClass}
                >
                    Next
                </button>
            </nav>
        </div>
    );
}
