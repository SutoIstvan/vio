import { Deferred } from '@inertiajs/react';
import {
    Check,
    ChevronDown,
    Clock,
    CreditCard,
    Flame,
    Minus,
    Plus,
    Truck,
} from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { RefObject } from 'react';
import { Breadcrumbs } from '@/components/storefront/breadcrumbs';
import type { Crumb } from '@/components/storefront/breadcrumbs';
import { useCart } from '@/components/storefront/cart-context';
import { FlavorNotes } from '@/components/storefront/catalog/flavor-notes';
import { ProductCard } from '@/components/storefront/catalog/product-card';
import { RoastScale } from '@/components/storefront/catalog/roast-scale';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { ProductGallery } from '@/components/storefront/product/gallery';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type {
    FoodInfo,
    ProductCardData,
    ProductDetails,
    VariantData,
} from '@/types';

type ProductPageProps = {
    product: ProductDetails;
    breadcrumbs: Crumb[];
    /** Deferred: loaded right after the page renders. */
    recommendations?: {
        crossSell: ProductCardData[];
        similar: ProductCardData[];
    };
};

export default function ProductPage({
    product,
    breadcrumbs,
    recommendations,
}: ProductPageProps) {
    const { t } = useTrans();
    const { addItem } = useCart();
    const [variantId, setVariantId] = useState(
        product.defaultVariantId ?? product.variants[0]?.id ?? null,
    );
    const [grindId, setGrindId] = useState(product.grindOptions[0]?.id ?? null);
    const [quantity, setQuantity] = useState(1);
    const [isAdded, setIsAdded] = useState(false);
    const buyButtonRef = useRef<HTMLButtonElement>(null);
    const buyButtonVisible = useIsVisible(buyButtonRef);

    const variant =
        product.variants.find((candidate) => candidate.id === variantId) ??
        null;
    const grind =
        product.grindOptions.find((candidate) => candidate.id === grindId) ??
        null;
    const canBuy =
        variant !== null && variant.availability.value !== 'out_of_stock';

    const addToCart = () => {
        if (!canBuy || variant === null) {
            return;
        }

        addItem(
            { variantId: variant.id, grindId: grind?.id ?? null, quantity },
            {
                onSuccess: () => {
                    setIsAdded(true);
                    setTimeout(() => setIsAdded(false), 2000);
                },
            },
        );
    };

    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <Breadcrumbs items={breadcrumbs} />

                    <div className="mt-8 grid gap-12 lg:grid-cols-2 lg:gap-16">
                        <ProductGallery
                            images={product.images}
                            name={product.name}
                        />

                        <div className="flex flex-col">
                            <h1 className="mb-3 font-serif text-4xl text-balance text-foreground md:text-5xl">
                                {product.name}
                            </h1>

                            {product.profile?.flavorNotes.length ? (
                                <FlavorNotes
                                    notes={product.profile.flavorNotes}
                                    className="mb-5"
                                />
                            ) : null}

                            {product.shortDescription && (
                                <p className="mb-6 leading-relaxed text-foreground/80">
                                    {product.shortDescription}
                                </p>
                            )}

                            {variant !== null && (
                                <PriceBlock variant={variant} />
                            )}

                            {product.variants.length > 1 && (
                                <fieldset className="mb-6">
                                    <legend className="mb-3 text-sm font-medium text-foreground">
                                        {t(
                                            product.unit === 'ml'
                                                ? 'storefront.product.volume'
                                                : 'storefront.product.weight',
                                        )}
                                    </legend>
                                    <div className="flex flex-wrap gap-3">
                                        {product.variants.map((option) => (
                                            <button
                                                key={option.id}
                                                type="button"
                                                onClick={() =>
                                                    setVariantId(option.id)
                                                }
                                                aria-pressed={
                                                    option.id === variantId
                                                }
                                                className={cn(
                                                    'vio-transition vio-shadow rounded-full px-6 py-3 text-sm',
                                                    option.id === variantId
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'bg-card text-foreground hover:bg-secondary',
                                                    option.availability
                                                        .value ===
                                                        'out_of_stock' &&
                                                        'line-through opacity-60',
                                                )}
                                            >
                                                {option.label ?? option.sku}
                                            </button>
                                        ))}
                                    </div>
                                </fieldset>
                            )}

                            {product.grindOptions.length > 0 && (
                                <GrindSelect
                                    options={product.grindOptions}
                                    value={grindId}
                                    onChange={setGrindId}
                                />
                            )}

                            <div className="mb-6">
                                <p className="mb-3 text-sm font-medium text-foreground">
                                    {t('storefront.product.quantity')}
                                </p>
                                <div className="vio-shadow inline-flex items-center gap-4 rounded-full bg-card p-2">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setQuantity(
                                                Math.max(1, quantity - 1),
                                            )
                                        }
                                        className="vio-transition flex h-10 w-10 items-center justify-center rounded-full bg-background text-foreground/60 hover:text-foreground"
                                        aria-label={t(
                                            'storefront.cart.decrease',
                                        )}
                                    >
                                        <Minus className="h-4 w-4" />
                                    </button>
                                    <span
                                        className="w-8 text-center font-medium text-foreground"
                                        aria-live="polite"
                                    >
                                        {quantity}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setQuantity(
                                                Math.min(99, quantity + 1),
                                            )
                                        }
                                        className="vio-transition flex h-10 w-10 items-center justify-center rounded-full bg-background text-foreground/60 hover:text-foreground"
                                        aria-label={t(
                                            'storefront.cart.increase',
                                        )}
                                    >
                                        <Plus className="h-4 w-4" />
                                    </button>
                                </div>
                            </div>

                            <button
                                ref={buyButtonRef}
                                type="button"
                                onClick={addToCart}
                                disabled={!canBuy}
                                className={cn(
                                    'vio-transition vio-shadow mb-4 inline-flex w-full items-center justify-center gap-2 rounded-full px-8 py-4 text-sm tracking-wide text-primary-foreground disabled:cursor-not-allowed disabled:bg-muted-foreground/40',
                                    isAdded
                                        ? 'bg-primary/80'
                                        : 'bg-primary hover:bg-primary/90',
                                )}
                            >
                                {isAdded && <Check className="h-4 w-4" />}
                                {!canBuy
                                    ? t('storefront.catalog.out_of_stock')
                                    : isAdded
                                      ? t('storefront.product.added')
                                      : t('storefront.product.add_to_cart')}
                            </button>

                            {variant !== null && (
                                <p className="mb-8 text-xs text-muted-foreground">
                                    {t('storefront.product.sku', {
                                        sku: variant.sku,
                                    })}
                                </p>
                            )}

                            <DeliveryInfo isCoffee={product.profile !== null} />
                        </div>
                    </div>

                    <div className="mt-20 grid gap-12 lg:grid-cols-[1fr_380px] lg:gap-16">
                        <div className="space-y-12">
                            {product.description && (
                                <section>
                                    <h2 className="mb-5 font-serif text-3xl text-foreground">
                                        {t('storefront.product.description')}
                                    </h2>
                                    <div
                                        className="vio-prose"
                                        dangerouslySetInnerHTML={{
                                            __html: product.description,
                                        }}
                                    />
                                </section>
                            )}

                            {product.food !== null && (
                                <FoodInfoSection food={product.food} />
                            )}

                            {product.brewMethods.length > 0 && (
                                <section>
                                    <h2 className="mb-5 font-serif text-3xl text-foreground">
                                        {t('storefront.product.brew_methods')}
                                    </h2>
                                    <ul className="flex flex-wrap gap-2">
                                        {product.brewMethods.map((method) => (
                                            <li
                                                key={method}
                                                className="rounded-full bg-card px-4 py-2 text-sm text-foreground/80"
                                            >
                                                {method}
                                            </li>
                                        ))}
                                    </ul>
                                </section>
                            )}
                        </div>

                        <div className="space-y-8">
                            {product.profile !== null && (
                                <TasteProfile profile={product.profile} />
                            )}
                            {product.facts.length > 0 && (
                                <Facts
                                    title={t(
                                        product.profile !== null
                                            ? 'storefront.product.origin'
                                            : 'storefront.product.details',
                                    )}
                                    facts={product.facts}
                                />
                            )}
                        </div>
                    </div>

                    <Deferred
                        data="recommendations"
                        fallback={<RecommendationsSkeleton />}
                    >
                        <Recommendations
                            title={t('storefront.product.cross_sell')}
                            products={recommendations?.crossSell ?? []}
                        />
                        <Recommendations
                            title={t('storefront.product.similar')}
                            products={recommendations?.similar ?? []}
                        />
                    </Deferred>
                </div>
            </main>

            {/* Mobile: the buy button stays at hand once the main one scrolls away. */}
            {variant !== null && canBuy && (
                <div
                    className={cn(
                        'vio-transition fixed inset-x-0 bottom-0 z-40 border-t border-border/50 bg-background/95 px-4 py-3 backdrop-blur-md lg:hidden',
                        buyButtonVisible
                            ? 'pointer-events-none translate-y-full opacity-0'
                            : 'translate-y-0 opacity-100',
                    )}
                    aria-hidden={buyButtonVisible}
                >
                    <div className="flex items-center justify-between gap-4">
                        <div className="min-w-0">
                            <p className="truncate text-sm text-foreground">
                                {product.name}
                            </p>
                            <p className="text-sm font-medium text-foreground">
                                {formatMoney(variant.price)}
                                {variant.label && (
                                    <span className="font-normal text-muted-foreground">
                                        {' '}
                                        · {variant.label}
                                    </span>
                                )}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={addToCart}
                            tabIndex={buyButtonVisible ? -1 : undefined}
                            className="vio-transition shrink-0 rounded-full bg-primary px-6 py-3 text-sm text-primary-foreground hover:bg-primary/90"
                        >
                            {t('storefront.product.add_to_cart')}
                        </button>
                    </div>
                </div>
            )}

            <Footer />
        </>
    );
}

/** Whether the element is on screen or below it; true until measured (SSR). */
function useIsVisible(ref: RefObject<Element | null>): boolean {
    const [isVisible, setIsVisible] = useState(true);

    useEffect(() => {
        const element = ref.current;

        if (!element) {
            return;
        }

        const observer = new IntersectionObserver(([entry]) =>
            setIsVisible(
                entry.isIntersecting || entry.boundingClientRect.top > 0,
            ),
        );

        observer.observe(element);

        return () => observer.disconnect();
    }, [ref]);

    return isVisible;
}

function PriceBlock({ variant }: { variant: VariantData }) {
    const { t, tc } = useTrans();
    const availability = variant.availability;
    const onOrder = variant.onOrder;

    return (
        <div className="mb-8">
            <div className="flex flex-wrap items-baseline gap-3">
                <span className="text-3xl font-medium text-foreground">
                    {formatMoney(variant.price)}
                </span>
                {variant.compareAtPrice !== null && (
                    <span className="text-xl text-muted-foreground line-through">
                        {formatMoney(variant.compareAtPrice)}
                    </span>
                )}
                {variant.discountPercent !== null && (
                    <span className="rounded-full bg-destructive/10 px-2.5 py-1 text-xs text-destructive">
                        −{variant.discountPercent}%
                    </span>
                )}
            </div>

            <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <span
                    className={cn(
                        'inline-flex items-center gap-1.5',
                        availability.value === 'in_stock' && 'text-primary',
                        (availability.value === 'roast_to_order' ||
                            availability.value === 'on_order') &&
                            'text-amber-700',
                        availability.value === 'out_of_stock' &&
                            'text-muted-foreground',
                    )}
                >
                    <span
                        aria-hidden="true"
                        className="h-1.5 w-1.5 rounded-full bg-current"
                    />
                    {availability.label}
                </span>
                {variant.unitPrice !== null && (
                    <span className="text-muted-foreground">
                        {t('storefront.product.unit_price', {
                            price: formatMoney(variant.unitPrice.price),
                            per: variant.unitPrice.per,
                        })}
                    </span>
                )}
            </div>

            {onOrder !== null && (
                <p className="mt-3 flex items-start gap-2 rounded-2xl bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900">
                    <Clock
                        className="mt-0.5 h-4 w-4 shrink-0"
                        aria-hidden="true"
                    />
                    <span>
                        {onOrder.inStock !== null &&
                            `${t('storefront.on_order.beyond_stock', { count: onOrder.inStock })} `}
                        {tc(
                            'storefront.on_order.ships_within',
                            onOrder.days.max,
                            { ...onOrder.days },
                        )}{' '}
                        {t('storefront.on_order.call_note')}
                    </span>
                </p>
            )}
        </div>
    );
}

function GrindSelect({
    options,
    value,
    onChange,
}: {
    options: ProductDetails['grindOptions'];
    value: number | null;
    onChange: (value: number) => void;
}) {
    const { t } = useTrans();
    const id = useId();

    return (
        <div className="mb-6">
            <label
                htmlFor={id}
                className="mb-3 block text-sm font-medium text-foreground"
            >
                {t('storefront.product.grind')}
            </label>
            <div className="relative max-w-sm">
                <select
                    id={id}
                    value={value ?? undefined}
                    onChange={(event) => onChange(Number(event.target.value))}
                    className="vio-transition vio-shadow w-full cursor-pointer appearance-none rounded-full bg-card py-3 pr-10 pl-5 text-sm text-foreground outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                >
                    {options.map((option) => (
                        <option key={option.id} value={option.id}>
                            {option.name}
                        </option>
                    ))}
                </select>
                <ChevronDown className="pointer-events-none absolute top-1/2 right-4 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            </div>
            <p className="mt-2 text-xs text-muted-foreground">
                {t('storefront.product.grind_hint')}
            </p>
        </div>
    );
}

function DeliveryInfo({ isCoffee }: { isCoffee: boolean }) {
    const { t } = useTrans();
    const rows = [
        { icon: Truck, text: t('storefront.product.delivery.shipping') },
        ...(isCoffee
            ? [{ icon: Flame, text: t('storefront.product.delivery.roast') }]
            : []),
        { icon: CreditCard, text: t('storefront.product.delivery.payment') },
    ];

    return (
        <section className="rounded-3xl bg-card p-6">
            <h2 className="mb-4 text-sm font-medium text-foreground">
                {t('storefront.product.delivery.title')}
            </h2>
            <ul className="space-y-3">
                {rows.map((row) => (
                    <li
                        key={row.text}
                        className="flex items-start gap-3 text-sm text-foreground/80"
                    >
                        <row.icon className="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                        {row.text}
                    </li>
                ))}
            </ul>
        </section>
    );
}

function TasteProfile({
    profile,
}: {
    profile: NonNullable<ProductDetails['profile']>;
}) {
    const { t } = useTrans();

    return (
        <section className="vio-shadow rounded-3xl bg-background p-6">
            <h2 className="mb-5 font-serif text-2xl text-foreground">
                {t('storefront.product.profile')}
            </h2>

            <dl className="space-y-4 text-sm">
                {profile.roast !== null && (
                    <div className="flex items-center justify-between gap-4">
                        <dt className="text-muted-foreground">
                            {t('storefront.product.roast')}
                        </dt>
                        <dd className="flex items-center gap-3 text-foreground">
                            {profile.roast.label}
                            <RoastScale roast={profile.roast} />
                        </dd>
                    </div>
                )}

                {profile.scaScore !== null && (
                    <div className="flex items-center justify-between gap-4">
                        <dt className="text-muted-foreground">
                            {t('storefront.product.sca')}
                        </dt>
                        <dd className="font-medium text-foreground">
                            {profile.scaScore}
                        </dd>
                    </div>
                )}

                {profile.scales.map((scale) => (
                    <div
                        key={scale.key}
                        className="flex items-center justify-between gap-4"
                    >
                        <dt className="text-muted-foreground">
                            {t(`storefront.product.scales.${scale.key}`)}
                        </dt>
                        <dd className="flex items-center gap-1">
                            <span className="sr-only">{scale.value} / 5</span>
                            {[1, 2, 3, 4, 5].map((step) => (
                                <span
                                    key={step}
                                    aria-hidden="true"
                                    className={cn(
                                        'h-2 w-2 rounded-full',
                                        step <= scale.value
                                            ? 'bg-primary'
                                            : 'bg-border',
                                    )}
                                />
                            ))}
                        </dd>
                    </div>
                ))}
            </dl>
        </section>
    );
}

function FoodInfoSection({ food }: { food: FoodInfo }) {
    const { t } = useTrans();
    const details = [
        { key: 'storage_conditions', value: food.storageConditions },
        { key: 'shelf_life', value: food.shelfLife },
        { key: 'manufacturer', value: food.manufacturer },
    ].filter(
        (row): row is { key: string; value: string } => row.value !== null,
    );

    return (
        <section>
            <h2 className="mb-5 font-serif text-3xl text-foreground">
                {t('storefront.product.food.title')}
            </h2>

            <div className="space-y-5 leading-relaxed text-foreground/80">
                {food.ingredients !== null && (
                    <p>
                        <span className="font-medium text-foreground">
                            {t('storefront.product.food.ingredients')}:
                        </span>{' '}
                        {food.ingredients}
                    </p>
                )}
                {food.allergens !== null && (
                    <p>
                        <span className="font-medium text-foreground">
                            {t('storefront.product.food.allergens')}:
                        </span>{' '}
                        {food.allergens}
                    </p>
                )}

                {food.nutrition.length > 0 && (
                    <table className="w-full max-w-md text-sm">
                        <caption className="mb-2 text-left font-medium text-foreground">
                            {t('storefront.product.food.nutrition', {
                                per: food.nutritionPer,
                            })}
                        </caption>
                        <tbody className="divide-y divide-border/50">
                            {food.nutrition.map((row) => (
                                <tr key={row.key}>
                                    <th
                                        scope="row"
                                        className={cn(
                                            'py-2 text-left font-normal text-muted-foreground',
                                            (row.key === 'saturated_fat' ||
                                                row.key === 'sugars') &&
                                                'pl-4',
                                        )}
                                    >
                                        {t(
                                            `storefront.product.food.nutrients.${row.key}`,
                                        )}
                                    </th>
                                    <td className="py-2 text-right text-foreground">
                                        {row.value}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}

                {details.length > 0 && (
                    <dl className="space-y-2 text-sm">
                        {details.map((row) => (
                            <div key={row.key}>
                                <dt className="inline font-medium text-foreground">
                                    {t(`storefront.product.food.${row.key}`)}:
                                </dt>{' '}
                                <dd className="inline whitespace-pre-line">
                                    {row.value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                )}
            </div>
        </section>
    );
}

function Facts({
    title,
    facts,
}: {
    title: string;
    facts: ProductDetails['facts'];
}) {
    const { t } = useTrans();

    return (
        <section className="rounded-3xl bg-card p-6">
            <h2 className="mb-5 font-serif text-2xl text-foreground">
                {title}
            </h2>
            <dl className="divide-y divide-border/50 text-sm">
                {facts.map((fact) => (
                    <div
                        key={fact.key}
                        className="flex justify-between gap-4 py-2.5"
                    >
                        <dt className="text-muted-foreground">
                            {t(`storefront.product.facts.${fact.key}`)}
                        </dt>
                        <dd className="text-right text-foreground">
                            {fact.value}
                        </dd>
                    </div>
                ))}
            </dl>
        </section>
    );
}

function Recommendations({
    title,
    products,
}: {
    title: string;
    products: ProductCardData[];
}) {
    if (products.length === 0) {
        return null;
    }

    return (
        <section className="mt-20">
            <h2 className="mb-8 font-serif text-3xl text-foreground">
                {title}
            </h2>
            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                {products.map((product) => (
                    <ProductCard key={product.id} product={product} />
                ))}
            </div>
        </section>
    );
}

function RecommendationsSkeleton() {
    return (
        <div className="mt-20 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {[1, 2, 3, 4].map((item) => (
                <div
                    key={item}
                    className="aspect-[3/4] animate-pulse rounded-3xl bg-card"
                />
            ))}
        </div>
    );
}
