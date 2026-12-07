import { Link, router, useHttp } from '@inertiajs/react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { ArrowRight, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { search } from '@/routes';
import { suggest } from '@/routes/search';
import type { PictureData } from '@/types';
import { ProductImage } from './picture';

/** Mirrors SearchController::suggest(). */
type Suggestions = {
    query: string;
    products: {
        name: string;
        url: string;
        image: PictureData | null;
        price: number;
        hasPriceRange: boolean;
    }[];
    categories: { name: string; url: string }[];
};

const MIN_LENGTH = 2;
const DEBOUNCE_MS = 200;

/**
 * The header search: suggestions while typing, Enter opens the full
 * results page. Without JavaScript the form still submits to /search.
 */
export function SearchDialog({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();
    const [query, setQuery] = useState('');
    const http = useHttp<Record<string, never>, Suggestions>({});
    const timer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
    const terms = query.trim();
    const suggestions =
        terms.length >= MIN_LENGTH && http.response !== null
            ? http.response
            : null;

    useEffect(() => () => clearTimeout(timer.current), []);

    const changeQuery = (value: string) => {
        setQuery(value);
        clearTimeout(timer.current);

        const next = value.trim();

        if (next.length < MIN_LENGTH) {
            http.cancel();

            return;
        }

        timer.current = setTimeout(() => {
            http.cancel();
            http.get(localized(suggest({ query: { q: next } }))).catch(
                () => undefined,
            );
        }, DEBOUNCE_MS);
    };

    const close = () => onOpenChange(false);

    const resultsUrl = localized(search({ query: { q: terms } }));
    const nothingFound =
        suggestions !== null &&
        !http.processing &&
        suggestions.products.length === 0 &&
        suggestions.categories.length === 0;

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-foreground/30 backdrop-blur-sm data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
                {/* Portaled to <body>: re-applies the storefront theme itself. */}
                <DialogPrimitive.Content className="storefront-theme fixed top-4 left-1/2 z-50 flex max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-2xl -translate-x-1/2 flex-col overflow-hidden rounded-3xl bg-background font-sans text-foreground shadow-2xl data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 sm:top-20">
                    <DialogPrimitive.Title className="sr-only">
                        {t('storefront.search.label')}
                    </DialogPrimitive.Title>
                    <DialogPrimitive.Description className="sr-only">
                        {t('storefront.search.placeholder')}
                    </DialogPrimitive.Description>

                    <form
                        action={localized(search())}
                        method="get"
                        role="search"
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (terms === '') {
                                return;
                            }

                            close();
                            router.visit(resultsUrl);
                        }}
                        className="flex items-center gap-3 border-b border-border/50 px-5"
                    >
                        <Search
                            className="h-5 w-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <input
                            type="search"
                            name="q"
                            value={query}
                            onChange={(event) =>
                                changeQuery(event.target.value)
                            }
                            placeholder={t('storefront.search.placeholder')}
                            aria-label={t('storefront.search.label')}
                            autoComplete="off"
                            enterKeyHint="search"
                            maxLength={100}
                            className="h-16 min-w-0 flex-1 bg-transparent text-base text-foreground outline-none placeholder:text-muted-foreground [&::-webkit-search-cancel-button]:hidden"
                        />
                        <DialogPrimitive.Close
                            className="vio-transition p-2 text-foreground/60 hover:text-foreground"
                            aria-label={t('storefront.catalog.close')}
                        >
                            <X className="h-5 w-5" />
                        </DialogPrimitive.Close>
                    </form>

                    {suggestions !== null && (
                        <div
                            className="overflow-y-auto p-3"
                            aria-live="polite"
                            aria-busy={http.processing}
                        >
                            {suggestions.categories.length > 0 && (
                                <SuggestionGroup
                                    title={t('storefront.search.categories')}
                                >
                                    {suggestions.categories.map((category) => (
                                        <li key={category.url}>
                                            <Link
                                                href={category.url}
                                                onClick={close}
                                                className="vio-transition flex items-center justify-between rounded-2xl px-3 py-2.5 text-sm text-foreground hover:bg-card focus-visible:bg-card focus-visible:outline-none"
                                            >
                                                {category.name}
                                                <ArrowRight className="h-4 w-4 text-muted-foreground" />
                                            </Link>
                                        </li>
                                    ))}
                                </SuggestionGroup>
                            )}

                            {suggestions.products.length > 0 && (
                                <SuggestionGroup
                                    title={t('storefront.search.products')}
                                >
                                    {suggestions.products.map((product) => (
                                        <li key={product.url}>
                                            <Link
                                                href={product.url}
                                                onClick={close}
                                                className="vio-transition flex items-center gap-4 rounded-2xl p-2 hover:bg-card focus-visible:bg-card focus-visible:outline-none"
                                            >
                                                <span className="relative h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-muted">
                                                    <ProductImage
                                                        image={product.image}
                                                        name={product.name}
                                                        sizes="56px"
                                                        className="absolute inset-0 h-full w-full object-cover"
                                                    />
                                                </span>
                                                <span className="min-w-0 flex-1 truncate font-serif text-base text-foreground">
                                                    {product.name}
                                                </span>
                                                <span className="shrink-0 text-sm text-foreground/80">
                                                    {product.hasPriceRange
                                                        ? t(
                                                              'storefront.catalog.price_from',
                                                              {
                                                                  price: formatMoney(
                                                                      product.price,
                                                                  ),
                                                              },
                                                          )
                                                        : formatMoney(
                                                              product.price,
                                                          )}
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </SuggestionGroup>
                            )}

                            {nothingFound ? (
                                <p className="px-3 py-6 text-center text-sm text-muted-foreground">
                                    {t('storefront.search.nothing_found')}
                                </p>
                            ) : (
                                <Link
                                    href={resultsUrl}
                                    onClick={close}
                                    className="vio-transition mt-2 flex items-center justify-center gap-2 rounded-2xl px-3 py-3 text-sm text-primary hover:bg-card"
                                >
                                    {t('storefront.search.all_results')}
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            )}
                        </div>
                    )}
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}

function SuggestionGroup({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="mb-2">
            <h2 className="px-3 pt-2 pb-1 text-xs tracking-[0.2em] text-muted-foreground uppercase">
                {title}
            </h2>
            <ul>{children}</ul>
        </section>
    );
}
