import { InfiniteScroll, Link } from '@inertiajs/react';
import { SlidersHorizontal, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { Breadcrumbs } from '@/components/storefront/breadcrumbs';
import type { Crumb } from '@/components/storefront/breadcrumbs';
import { FiltersPanel } from '@/components/storefront/catalog/filters-panel';
import { Pagination } from '@/components/storefront/catalog/pagination';
import { ProductCard } from '@/components/storefront/catalog/product-card';
import { SortSelect } from '@/components/storefront/catalog/sort-select';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import {
    Drawer,
    DrawerClose,
    DrawerContent,
    DrawerDescription,
    DrawerTitle,
} from '@/components/ui/drawer';
import { useTrans } from '@/hooks/use-trans';
import type { Listing, Paginated, ProductCardData } from '@/types';

type CatalogProps = {
    listing: Listing;
    products: Paginated<ProductCardData>;
    breadcrumbs: Crumb[];
};

/** The whole catalog, a category or a filter landing (same layout). */
export default function Catalog({
    listing,
    products,
    breadcrumbs,
}: CatalogProps) {
    const { t, tc } = useTrans();
    const [filtersOpen, setFiltersOpen] = useState(false);
    const gridRef = useRef<HTMLDivElement>(null);
    const hasFilters = listing.facets.length > 0;

    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <Breadcrumbs items={breadcrumbs} />

                    <header className="mt-8 mb-8 max-w-3xl">
                        <h1 className="font-serif text-4xl text-balance text-foreground md:text-5xl">
                            {listing.heading}
                        </h1>
                        {listing.intro && (
                            <p className="mt-4 text-lg leading-relaxed text-muted-foreground">
                                {listing.intro}
                            </p>
                        )}
                    </header>

                    {listing.subcategories.length > 0 && (
                        <ChipLinks
                            links={listing.subcategories}
                            className="mb-10"
                        />
                    )}

                    <div className="lg:grid lg:grid-cols-[250px_1fr] lg:gap-10">
                        {hasFilters && (
                            <aside
                                aria-label={t('storefront.catalog.filters')}
                                className="hidden lg:block"
                            >
                                <div className="sticky top-28">
                                    <FiltersPanel listing={listing} />
                                </div>
                            </aside>
                        )}

                        <div className={hasFilters ? '' : 'lg:col-span-2'}>
                            <div className="mb-6 flex items-center justify-between gap-4 border-b border-border/50 pb-5">
                                <div className="flex items-center gap-4">
                                    {hasFilters && (
                                        <button
                                            type="button"
                                            onClick={() => setFiltersOpen(true)}
                                            className="vio-transition vio-shadow inline-flex items-center gap-2 rounded-full bg-card px-4 py-2.5 text-sm text-foreground lg:hidden"
                                        >
                                            <SlidersHorizontal className="h-4 w-4" />
                                            {t('storefront.catalog.filters')}
                                            {listing.activeFilters.length >
                                                0 && (
                                                <span className="flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1 text-xs text-primary-foreground">
                                                    {
                                                        listing.activeFilters
                                                            .length
                                                    }
                                                </span>
                                            )}
                                        </button>
                                    )}
                                    <span className="text-sm text-muted-foreground">
                                        {tc(
                                            'storefront.catalog.products_count',
                                            products.total,
                                        )}
                                    </span>
                                </div>

                                <SortSelect options={listing.sortOptions} />
                            </div>

                            {listing.activeFilters.length > 0 && (
                                <ActiveFilters listing={listing} />
                            )}

                            {products.total === 0 ? (
                                <EmptyState listing={listing} />
                            ) : (
                                <InfiniteScroll
                                    data="products"
                                    manual
                                    onlyNext
                                    itemsElement={gridRef}
                                    next={({ loading, fetch, hasMore }) =>
                                        hasMore && (
                                            <div className="mt-10 flex justify-center">
                                                <button
                                                    type="button"
                                                    onClick={fetch}
                                                    disabled={loading}
                                                    className="vio-transition vio-shadow rounded-full bg-card px-8 py-3.5 text-sm tracking-wide text-foreground hover:bg-secondary disabled:opacity-60"
                                                >
                                                    {loading
                                                        ? t(
                                                              'storefront.catalog.loading',
                                                          )
                                                        : t(
                                                              'storefront.catalog.load_more',
                                                          )}
                                                </button>
                                            </div>
                                        )
                                    }
                                >
                                    <div
                                        ref={gridRef}
                                        className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3"
                                    >
                                        {products.data.map((product) => (
                                            <ProductCard
                                                key={product.id}
                                                product={product}
                                                headingAs="h2"
                                            />
                                        ))}
                                    </div>
                                </InfiniteScroll>
                            )}

                            <Pagination paginator={products} />
                        </div>
                    </div>

                    {listing.seoText && (
                        <section
                            className="vio-prose mt-20 max-w-3xl"
                            dangerouslySetInnerHTML={{
                                __html: listing.seoText,
                            }}
                        />
                    )}

                    {listing.landingLinks.length > 0 && (
                        <nav
                            aria-labelledby="see-also"
                            className="mt-16 border-t border-border/50 pt-10"
                        >
                            <h2
                                id="see-also"
                                className="mb-5 font-serif text-2xl text-foreground"
                            >
                                {t('storefront.catalog.see_also')}
                            </h2>
                            <ChipLinks links={listing.landingLinks} />
                        </nav>
                    )}
                </div>
            </main>

            {hasFilters && (
                <Drawer
                    open={filtersOpen}
                    onOpenChange={setFiltersOpen}
                    direction="left"
                >
                    {/* Portaled to <body>: re-applies the storefront theme itself. */}
                    <DrawerContent className="storefront-theme h-full w-full font-sans text-foreground sm:max-w-sm">
                        <div className="flex items-center justify-between border-b border-border/50 px-6 py-4">
                            <DrawerTitle className="font-serif text-2xl font-normal">
                                {t('storefront.catalog.filters')}
                            </DrawerTitle>
                            <DrawerDescription className="sr-only">
                                {listing.heading}
                            </DrawerDescription>
                            <DrawerClose
                                className="vio-transition p-2 text-foreground/70 hover:text-foreground"
                                aria-label={t('storefront.catalog.close')}
                            >
                                <X className="h-5 w-5" />
                            </DrawerClose>
                        </div>

                        <div className="flex-1 overflow-y-auto px-6 py-4">
                            <FiltersPanel listing={listing} preserveState />
                        </div>

                        <div className="flex flex-col gap-2 border-t border-border/50 p-6">
                            <button
                                type="button"
                                onClick={() => setFiltersOpen(false)}
                                className="vio-transition w-full rounded-full bg-primary px-6 py-3.5 text-sm tracking-wide text-primary-foreground hover:bg-primary/90"
                            >
                                {tc(
                                    'storefront.catalog.show_results',
                                    products.total,
                                )}
                            </button>
                            {listing.activeFilters.length > 0 && (
                                <Link
                                    href={listing.resetUrl}
                                    preserveScroll
                                    preserveState
                                    className="vio-transition py-2 text-center text-sm text-muted-foreground hover:text-foreground"
                                >
                                    {t('storefront.catalog.reset')}
                                </Link>
                            )}
                        </div>
                    </DrawerContent>
                </Drawer>
            )}

            <Footer />
        </>
    );
}

function ChipLinks({
    links,
    className,
}: {
    links: Listing['subcategories'];
    className?: string;
}) {
    return (
        <ul className={`flex flex-wrap gap-2 ${className ?? ''}`}>
            {links.map((link) => (
                <li key={link.href}>
                    <Link
                        href={link.href}
                        className="vio-transition vio-shadow inline-block rounded-full bg-card px-4 py-2 text-sm text-foreground/80 hover:bg-primary hover:text-primary-foreground"
                    >
                        {link.label}
                    </Link>
                </li>
            ))}
        </ul>
    );
}

function ActiveFilters({ listing }: { listing: Listing }) {
    const { t } = useTrans();

    return (
        <ul className="mb-6 flex flex-wrap items-center gap-2">
            {listing.activeFilters.map((filter) => (
                <li key={filter.href}>
                    <Link
                        href={filter.href}
                        preserveScroll
                        className="vio-transition inline-flex items-center gap-1.5 rounded-full bg-secondary px-3 py-1.5 text-sm text-foreground hover:bg-secondary/70"
                    >
                        {filter.label}
                        <X className="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </li>
            ))}
            <li>
                <Link
                    href={listing.resetUrl}
                    preserveScroll
                    className="vio-transition px-2 text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    {t('storefront.catalog.reset')}
                </Link>
            </li>
        </ul>
    );
}

function EmptyState({ listing }: { listing: Listing }) {
    const { t } = useTrans();

    return (
        <div className="rounded-3xl bg-card px-6 py-16 text-center">
            <p className="mb-6 text-muted-foreground">
                {t('storefront.catalog.empty')}
            </p>
            {listing.activeFilters.length > 0 && (
                <Link
                    href={listing.resetUrl}
                    className="vio-transition inline-block rounded-full bg-primary px-6 py-3 text-sm text-primary-foreground hover:bg-primary/90"
                >
                    {t('storefront.catalog.reset')}
                </Link>
            )}
        </div>
    );
}
