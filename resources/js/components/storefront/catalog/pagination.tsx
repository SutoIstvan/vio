import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/**
 * The first page lives at the listing's own address, never at "?page=1":
 * one URL per page for search engines.
 */
export function cleanPageUrl(url: string): string {
    const parsed = new URL(url);

    if (parsed.searchParams.get('page') === '1') {
        parsed.searchParams.delete('page');
    }

    return parsed.toString();
}

/** Real page links, crawlable and usable without JavaScript. */
export function Pagination({ paginator }: { paginator: Paginated<unknown> }) {
    const { t } = useTrans();

    if (paginator.last_page <= 1) {
        return null;
    }

    // Laravel's links: [previous, 1, 2, …, next] — the page numbers only.
    const pages = paginator.links.slice(1, -1);

    return (
        <nav
            aria-label={t('storefront.catalog.pagination')}
            className="mt-10 flex items-center justify-center gap-1.5"
        >
            <PageArrow
                url={paginator.prev_page_url}
                label={t('storefront.catalog.previous')}
                rel="prev"
            >
                <ChevronLeft className="h-4 w-4" />
            </PageArrow>

            {pages.map((page, index) =>
                page.url === null ? (
                    <span
                        key={`gap-${index}`}
                        className="px-2 text-sm text-muted-foreground"
                    >
                        …
                    </span>
                ) : (
                    <Link
                        key={page.label}
                        href={cleanPageUrl(page.url)}
                        aria-current={page.active ? 'page' : undefined}
                        className={cn(
                            'vio-transition flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm',
                            page.active
                                ? 'bg-primary text-primary-foreground'
                                : 'text-foreground/70 hover:bg-card hover:text-foreground',
                        )}
                    >
                        {page.label}
                    </Link>
                ),
            )}

            <PageArrow
                url={paginator.next_page_url}
                label={t('storefront.catalog.next')}
                rel="next"
            >
                <ChevronRight className="h-4 w-4" />
            </PageArrow>
        </nav>
    );
}

function PageArrow({
    url,
    label,
    rel,
    children,
}: {
    url: string | null;
    label: string;
    rel: 'prev' | 'next';
    children: ReactNode;
}) {
    const className =
        'vio-transition flex h-10 w-10 items-center justify-center rounded-full';

    if (url === null) {
        return (
            <span
                aria-hidden="true"
                className={cn(className, 'text-foreground/25')}
            >
                {children}
            </span>
        );
    }

    return (
        <Link
            href={cleanPageUrl(url)}
            aria-label={label}
            rel={rel}
            className={cn(
                className,
                'text-foreground/70 hover:bg-card hover:text-foreground',
            )}
        >
            {children}
        </Link>
    );
}
