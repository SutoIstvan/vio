import { Link, router } from '@inertiajs/react';
import { Search as SearchIcon } from 'lucide-react';
import { useState } from 'react';
import { ProductCard } from '@/components/storefront/catalog/product-card';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { search, shop } from '@/routes';
import type { ProductCardData } from '@/types';

type SearchPageProps = {
    query: string;
    products: ProductCardData[];
};

/** Search results (noindex). */
export default function SearchPage({ query, products }: SearchPageProps) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();
    const [terms, setTerms] = useState(query);

    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <h1 className="mt-8 mb-8 font-serif text-4xl text-balance text-foreground md:text-5xl">
                        {query === ''
                            ? t('storefront.search.title')
                            : t('storefront.search.results_for', { query })}
                    </h1>

                    <form
                        action={localized(search())}
                        method="get"
                        role="search"
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.visit(
                                localized(
                                    search({ query: { q: terms.trim() } }),
                                ),
                            );
                        }}
                        className="vio-shadow mb-12 flex max-w-2xl items-center gap-3 rounded-full bg-card py-2 pr-2 pl-5"
                    >
                        <SearchIcon
                            className="h-5 w-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <input
                            type="search"
                            name="q"
                            value={terms}
                            onChange={(event) => setTerms(event.target.value)}
                            placeholder={t('storefront.search.placeholder')}
                            aria-label={t('storefront.search.label')}
                            enterKeyHint="search"
                            maxLength={100}
                            className="h-11 min-w-0 flex-1 bg-transparent text-base text-foreground outline-none placeholder:text-muted-foreground"
                        />
                        <button
                            type="submit"
                            className="vio-transition rounded-full bg-primary px-6 py-3 text-sm text-primary-foreground hover:bg-primary/90"
                        >
                            {t('storefront.search.submit')}
                        </button>
                    </form>

                    {query !== '' && products.length === 0 && (
                        <div className="rounded-3xl bg-card px-6 py-16 text-center">
                            <p className="mb-6 text-muted-foreground">
                                {t('storefront.search.nothing_found')}
                            </p>
                            <Link
                                href={localized(shop())}
                                className="vio-transition inline-block rounded-full bg-primary px-6 py-3 text-sm text-primary-foreground hover:bg-primary/90"
                            >
                                {t('storefront.errors.to_catalog')}
                            </Link>
                        </div>
                    )}

                    {products.length > 0 && (
                        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            {products.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                    headingAs="h2"
                                />
                            ))}
                        </div>
                    )}
                </div>
            </main>

            <Footer />
        </>
    );
}
