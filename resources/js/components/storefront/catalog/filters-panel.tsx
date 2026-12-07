import { Link, router } from '@inertiajs/react';
import { Check, ChevronDown } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { Facet, Listing } from '@/types';

/**
 * Filter groups as plain links: every option is a real URL built on the
 * server, so filters work without JavaScript and crawlers see the
 * landing pages (/kava-v-zernakh/efiopiia) they lead to.
 */
export function FiltersPanel({
    listing,
    preserveState = false,
}: {
    listing: Pick<Listing, 'facets' | 'inStock' | 'price'>;
    /** Keep the page state (an open mobile sheet) while filtering. */
    preserveState?: boolean;
}) {
    const { t } = useTrans();

    return (
        <div className="space-y-2">
            <Link
                href={listing.inStock.href}
                preserveScroll
                preserveState={preserveState}
                className="vio-transition flex items-center justify-between gap-3 rounded-2xl bg-card px-4 py-3 text-sm text-foreground hover:bg-secondary"
                aria-pressed={listing.inStock.selected}
            >
                <span className="flex items-center gap-3">
                    <Checkmark checked={listing.inStock.selected} />
                    {t('storefront.catalog.in_stock')}
                </span>
                <span className="text-xs text-muted-foreground">
                    {listing.inStock.count}
                </span>
            </Link>

            <PriceFilter
                // Reset the inputs when the applied range changes.
                key={`${listing.price.from}-${listing.price.to}`}
                price={listing.price}
                preserveState={preserveState}
            />

            {listing.facets.map((facet) => (
                <FacetGroup
                    key={facet.key}
                    facet={facet}
                    preserveState={preserveState}
                />
            ))}
        </div>
    );
}

function FacetGroup({
    facet,
    preserveState,
}: {
    facet: Facet;
    preserveState: boolean;
}) {
    const hasSelection = facet.values.some((value) => value.selected);
    const [isOpen, setIsOpen] = useState(true);

    return (
        <section className="border-b border-border/50 py-3">
            <button
                type="button"
                onClick={() => setIsOpen(!isOpen)}
                aria-expanded={isOpen}
                className="flex w-full items-center justify-between py-2 text-left text-sm font-medium text-foreground"
            >
                <span>
                    {facet.label}
                    {hasSelection && (
                        <span className="ml-2 inline-block h-1.5 w-1.5 rounded-full bg-primary align-middle" />
                    )}
                </span>
                <ChevronDown
                    className={cn(
                        'vio-transition h-4 w-4 text-muted-foreground',
                        isOpen && 'rotate-180',
                    )}
                />
            </button>

            {isOpen && (
                <ul className="mt-1 space-y-0.5">
                    {facet.values.map((value) => (
                        <li key={value.value}>
                            <Link
                                href={value.href}
                                preserveScroll
                                preserveState={preserveState}
                                aria-pressed={value.selected}
                                className={cn(
                                    'vio-transition flex items-center justify-between gap-3 rounded-xl px-2 py-1.5 text-sm hover:bg-card',
                                    value.count === 0 &&
                                        !value.selected &&
                                        'pointer-events-none opacity-40',
                                )}
                            >
                                <span className="flex items-center gap-3 text-foreground/85">
                                    <Checkmark checked={value.selected} />
                                    {value.color !== null && (
                                        <span
                                            aria-hidden="true"
                                            className="h-2.5 w-2.5 rounded-full"
                                            style={{
                                                backgroundColor: value.color,
                                            }}
                                        />
                                    )}
                                    {value.label}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {value.count}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

/**
 * "From / to" in whole hryvnias, for any goods. The bounds of the listing
 * are the placeholders; the range is added to the current filters' URL.
 */
function PriceFilter({
    price,
    preserveState,
}: {
    price: Listing['price'];
    preserveState: boolean;
}) {
    const { t } = useTrans();
    const id = useId();
    const [from, setFrom] = useState(price.from?.toString() ?? '');
    const [to, setTo] = useState(price.to?.toString() ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const [path, query = ''] = price.url.split('?');
        const params = new URLSearchParams(query);

        for (const [name, value] of [
            ['price_from', from],
            ['price_to', to],
        ] as const) {
            const digits = value.replace(/\D/g, '');

            if (digits !== '') {
                params.set(name, digits);
            }
        }

        const search = params.toString();
        router.visit(search === '' ? path : `${path}?${search}`, {
            preserveScroll: true,
            preserveState,
        });
    };

    return (
        <section className="border-b border-border/50 py-3">
            <h3 className="py-2 text-sm font-medium text-foreground">
                {t('storefront.catalog.price.label')}
            </h3>
            <form
                onSubmit={submit}
                className="mt-1 grid grid-cols-[1fr_auto_1fr] items-center gap-2"
            >
                <label htmlFor={`${id}-from`} className="sr-only">
                    {t('storefront.catalog.price.from')}
                </label>
                <input
                    id={`${id}-from`}
                    inputMode="numeric"
                    value={from}
                    onChange={(event) => setFrom(event.target.value)}
                    placeholder={`${t('storefront.catalog.price.from')} ${price.min ?? ''}`.trim()}
                    className="vio-transition w-full min-w-0 rounded-xl border border-border bg-background px-3 py-2 text-sm focus:border-primary focus:outline-none"
                />
                <span aria-hidden="true" className="text-muted-foreground">
                    –
                </span>
                <label htmlFor={`${id}-to`} className="sr-only">
                    {t('storefront.catalog.price.to')}
                </label>
                <input
                    id={`${id}-to`}
                    inputMode="numeric"
                    value={to}
                    onChange={(event) => setTo(event.target.value)}
                    placeholder={`${t('storefront.catalog.price.to')} ${price.max ?? ''}`.trim()}
                    className="vio-transition w-full min-w-0 rounded-xl border border-border bg-background px-3 py-2 text-sm focus:border-primary focus:outline-none"
                />
                <button
                    type="submit"
                    className="vio-transition col-span-3 rounded-xl bg-primary px-3 py-2 text-sm text-primary-foreground hover:bg-primary/90"
                >
                    {t('storefront.catalog.price.apply')}
                </button>
            </form>
        </section>
    );
}

function Checkmark({ checked }: { checked: boolean }) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex h-4 w-4 shrink-0 items-center justify-center rounded-[5px] border',
                checked
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'border-foreground/25 bg-background',
            )}
        >
            {checked && <Check className="h-3 w-3" strokeWidth={3} />}
        </span>
    );
}
