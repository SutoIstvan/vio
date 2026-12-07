import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { Fragment } from 'react';
import { useTrans } from '@/hooks/use-trans';

export type Crumb = {
    label: string;
    /** Null for the current page (the last crumb). */
    href: string | null;
};

/**
 * Visible breadcrumbs. The matching BreadcrumbList JSON-LD is rendered on
 * the server by laravel/head from the same data.
 */
export function Breadcrumbs({ items }: { items: Crumb[] }) {
    const { t } = useTrans();

    return (
        <nav aria-label={t('storefront.breadcrumbs.label')}>
            <ol className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                {items.map((item, index) => (
                    <Fragment key={`${index}-${item.label}`}>
                        {index > 0 && (
                            <li aria-hidden="true">
                                <ChevronRight className="h-3.5 w-3.5" />
                            </li>
                        )}
                        <li>
                            {item.href === null ? (
                                <span
                                    aria-current="page"
                                    className="text-foreground"
                                >
                                    {item.label}
                                </span>
                            ) : (
                                <Link
                                    href={item.href}
                                    className="vio-transition hover:text-foreground"
                                >
                                    {item.label}
                                </Link>
                            )}
                        </li>
                    </Fragment>
                ))}
            </ol>
        </nav>
    );
}
