import { Link, router } from '@inertiajs/react';
import { Check, ChevronDown } from 'lucide-react';
import { useRef, useState } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Facet, Listing } from '@/types';
import { CategoryFilter } from './category-filter';

/**
 * Filter groups as plain links: every option is a real URL built on the
 * server, so filters work without JavaScript and crawlers see the
 * category and landing pages (/kava/kava-v-zernakh/efiopiia) they lead to.
 */
export function FiltersPanel({
    listing,
    preserveState = false,
}: {
    listing: Pick<Listing, 'categories' | 'facets' | 'inStock' | 'price'>;
    /** Keep the page state (an open mobile sheet) while filtering. */
    preserveState?: boolean;
}) {
    const { t } = useTrans();

    return (
        <div className="space-y-2">
            <CategoryFilter categories={listing.categories} />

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
                // Reset the thumbs when the applied range or the bounds change.
                key={`${listing.price.min}-${listing.price.max}-${listing.price.from}-${listing.price.to}`}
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

/** Native range inputs as thumbs only: the track below them is drawn by hand. */
const thumbClass = cn(
    'pointer-events-none absolute inset-x-0 top-1/2 h-4 w-full -translate-y-1/2 appearance-none bg-transparent focus:outline-none',
    '[&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:box-border [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:cursor-grab [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-primary [&::-webkit-slider-thumb]:bg-background [&::-webkit-slider-thumb]:shadow-sm focus-visible:[&::-webkit-slider-thumb]:ring-4 focus-visible:[&::-webkit-slider-thumb]:ring-primary/20 active:[&::-webkit-slider-thumb]:cursor-grabbing',
    '[&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:box-border [&::-moz-range-thumb]:h-4 [&::-moz-range-thumb]:w-4 [&::-moz-range-thumb]:cursor-grab [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-primary [&::-moz-range-thumb]:bg-background [&::-moz-range-thumb]:shadow-sm focus-visible:[&::-moz-range-thumb]:ring-4 focus-visible:[&::-moz-range-thumb]:ring-primary/20 active:[&::-moz-range-thumb]:cursor-grabbing [&::-moz-range-track]:bg-transparent',
);

/** Keyboard steps are applied once the arrows rest this long (ms). */
const KEYBOARD_PAUSE = 600;

/**
 * Two thumbs over the listing's price bounds (whole hryvnias, given the
 * other filters), for any goods. Releasing a thumb applies the range to
 * the current filters' URL; a thumb back at its edge drops that bound.
 */
function PriceFilter({
    price,
    preserveState,
}: {
    price: Listing['price'];
    preserveState: boolean;
}) {
    const { t } = useTrans();
    const min = price.min ?? 0;
    const max = price.max ?? 0;
    const [from, setFrom] = useState(clamp(price.from ?? min, min, max));
    const [to, setTo] = useState(clamp(price.to ?? max, min, max));
    // The latest thumbs for the release handlers, ahead of the re-render.
    const range = useRef({ from, to });
    const keyboardTimer = useRef<number | undefined>(undefined);

    // Nothing to choose from: no prices, or a single one.
    if (price.min === null || price.max === null || max <= min) {
        return null;
    }

    const apply = () => {
        window.clearTimeout(keyboardTimer.current);

        const selectedFrom =
            range.current.from > min ? range.current.from : null;
        const selectedTo = range.current.to < max ? range.current.to : null;

        if (selectedFrom === price.from && selectedTo === price.to) {
            return;
        }

        const [path, query = ''] = price.url.split('?');
        const params = new URLSearchParams(query);

        if (selectedFrom !== null) {
            params.set('price_from', String(selectedFrom));
        }

        if (selectedTo !== null) {
            params.set('price_to', String(selectedTo));
        }

        const search = params.toString();
        router.visit(search === '' ? path : `${path}?${search}`, {
            preserveScroll: true,
            preserveState,
        });
    };

    const applyAfterPause = () => {
        window.clearTimeout(keyboardTimer.current);
        keyboardTimer.current = window.setTimeout(apply, KEYBOARD_PAUSE);
    };

    const percent = (value: number) => ((value - min) / (max - min)) * 100;
    const label = t('storefront.catalog.price.label');

    return (
        <section className="border-b border-border/50 py-3">
            <h3 className="py-2 text-sm font-medium text-foreground">
                {label}
            </h3>
            <div className="mt-1 flex items-center justify-between text-sm text-foreground/85">
                <span>{formatMoney(from * 100)}</span>
                <span>{formatMoney(to * 100)}</span>
            </div>

            <div className="relative mt-3 mb-1 h-5">
                {/* Inset by half a thumb, so the fill meets the thumb centres. */}
                <div className="absolute inset-x-2 top-1/2 h-1 -translate-y-1/2 rounded-full bg-border">
                    <div
                        className="absolute inset-y-0 rounded-full bg-primary"
                        style={{
                            left: `${percent(from)}%`,
                            right: `${100 - percent(to)}%`,
                        }}
                    />
                </div>

                <input
                    type="range"
                    min={min}
                    max={max}
                    step={1}
                    value={from}
                    aria-label={`${label} ${t('storefront.catalog.price.from')}`}
                    aria-valuetext={formatMoney(from * 100)}
                    onChange={(event) => {
                        const value = Math.min(Number(event.target.value), to);
                        range.current = { from: value, to };
                        setFrom(value);
                    }}
                    onPointerUp={apply}
                    onKeyUp={applyAfterPause}
                    className={thumbClass}
                    // Thumbs that meet stay movable: the upper one is on top
                    // near the low end, the lower one near the high end.
                    style={{ zIndex: from > min + (max - min) / 2 ? 3 : 1 }}
                />
                <input
                    type="range"
                    min={min}
                    max={max}
                    step={1}
                    value={to}
                    aria-label={`${label} ${t('storefront.catalog.price.to')}`}
                    aria-valuetext={formatMoney(to * 100)}
                    onChange={(event) => {
                        const value = Math.max(
                            Number(event.target.value),
                            from,
                        );
                        range.current = { from, to: value };
                        setTo(value);
                    }}
                    onPointerUp={apply}
                    onKeyUp={applyAfterPause}
                    className={thumbClass}
                    style={{ zIndex: 2 }}
                />
            </div>
        </section>
    );
}

function clamp(value: number, min: number, max: number): number {
    return Math.min(Math.max(value, min), max);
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
