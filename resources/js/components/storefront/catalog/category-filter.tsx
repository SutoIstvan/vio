import { Link } from '@inertiajs/react';
import { useId } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { CategoryNode, Listing } from '@/types';

/**
 * The first filter of every listing: all categories side by side — coffee,
 * cheese, sweets are picked the same way. Each option is the category's
 * own indexable page; the selected branch opens to its subcategories.
 */
export function CategoryFilter({
    categories,
}: {
    categories: Listing['categories'];
}) {
    const { t } = useTrans();
    const headingId = useId();

    return (
        <nav
            aria-labelledby={headingId}
            className="border-b border-border/50 pb-3"
        >
            <h3
                id={headingId}
                className="py-2 text-sm font-medium text-foreground"
            >
                {t('storefront.catalog.categories')}
            </h3>
            <ul className="mt-1 space-y-0.5">
                <li>
                    <CategoryLink
                        label={t('storefront.catalog.all_products')}
                        href={categories.href}
                        count={categories.count}
                        selected={categories.current}
                        current={categories.current}
                    />
                </li>
                {categories.items.map((node) => (
                    <CategoryItem key={node.href} node={node} />
                ))}
            </ul>
        </nav>
    );
}

function CategoryItem({ node }: { node: CategoryNode }) {
    return (
        <li>
            <CategoryLink {...node} />
            {node.children.length > 0 && (
                <ul className="mt-0.5 ml-4 space-y-0.5 border-l border-border/60 pl-2">
                    {node.children.map((child) => (
                        <CategoryItem key={child.href} node={child} />
                    ))}
                </ul>
            )}
        </li>
    );
}

function CategoryLink({
    label,
    href,
    count,
    selected,
    current,
}: Pick<CategoryNode, 'label' | 'href' | 'count' | 'selected' | 'current'>) {
    return (
        <Link
            href={href}
            aria-current={current ? 'page' : undefined}
            className={cn(
                'vio-transition flex items-center justify-between gap-3 rounded-xl px-2 py-1.5 text-sm hover:bg-card',
                current && 'bg-card',
            )}
        >
            <span
                className={cn(
                    'flex items-center gap-3',
                    selected
                        ? 'font-medium text-foreground'
                        : 'text-foreground/85',
                )}
            >
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex h-4 w-4 shrink-0 items-center justify-center rounded-full border',
                        selected
                            ? 'border-primary bg-background'
                            : 'border-foreground/25 bg-background',
                    )}
                >
                    {selected && (
                        <span className="h-2 w-2 rounded-full bg-primary" />
                    )}
                </span>
                {label}
            </span>
            <span className="text-xs text-muted-foreground">{count}</span>
        </Link>
    );
}
