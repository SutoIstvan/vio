import { Link } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import type { CSSProperties } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ProductCardData } from '@/types';
import { useCart } from '../cart-context';
import { ProductImage } from '../picture';
import { FlavorNotes } from './flavor-notes';
import { RoastScale } from './roast-scale';

/** Rendered width of a card in the 2 / 3 / 4-column grids. */
export const PRODUCT_CARD_SIZES =
    '(min-width: 1280px) 300px, (min-width: 1024px) 30vw, (min-width: 640px) 45vw, 90vw';

const badgeClasses = {
    sale: 'text-destructive',
    hit: 'text-primary',
    sca: 'text-foreground',
};

type ProductCardProps = {
    product: ProductCardData;
    /** h2 directly under the page H1 (catalog), h3 under a section H2. */
    headingAs?: 'h2' | 'h3';
    className?: string;
    style?: CSSProperties;
};

export function ProductCard({
    product,
    headingAs: Heading = 'h3',
    className,
    style,
}: ProductCardProps) {
    const { t } = useTrans();
    const { addItem } = useCart();
    const variant = product.defaultVariant;
    const canQuickAdd = product.available && variant !== null;

    return (
        <div className={cn('group relative h-full', className)} style={style}>
            <Link href={product.url} prefetch className="block h-full">
                <article className="vio-shadow vio-transition flex h-full flex-col overflow-hidden rounded-3xl bg-background">
                    <div className="relative aspect-square overflow-hidden bg-muted">
                        <ProductImage
                            image={product.image}
                            name={product.name}
                            sizes={PRODUCT_CARD_SIZES}
                            className="vio-transition absolute inset-0 h-full w-full object-cover group-hover:scale-105"
                        />

                        {product.badges.length > 0 && (
                            <div className="absolute top-4 left-4 flex flex-wrap gap-1.5">
                                {product.badges.map((badge) => (
                                    <span
                                        key={badge.type}
                                        className={cn(
                                            'rounded-full bg-white px-3 py-1 text-xs tracking-wide',
                                            badgeClasses[badge.type],
                                        )}
                                    >
                                        {badge.type === 'hit'
                                            ? t('storefront.catalog.badges.hit')
                                            : badge.label}
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="flex flex-1 flex-col p-5">
                        <Heading className="mb-3 font-serif text-lg leading-snug text-foreground">
                            {product.name}
                        </Heading>

                        <FlavorNotes
                            notes={product.flavorNotes}
                            className="mb-3"
                        />

                        <div className="mt-auto flex items-end justify-between gap-3">
                            <div>
                                {product.available ? (
                                    <div className="flex flex-wrap items-baseline gap-x-2">
                                        <span className="font-medium text-foreground">
                                            {product.hasPriceRange
                                                ? t(
                                                      'storefront.catalog.price_from',
                                                      {
                                                          price: formatMoney(
                                                              product.price,
                                                          ),
                                                      },
                                                  )
                                                : formatMoney(product.price)}
                                        </span>
                                        {product.compareAtPrice !== null && (
                                            <span className="text-sm text-muted-foreground line-through">
                                                {formatMoney(
                                                    product.compareAtPrice,
                                                )}
                                            </span>
                                        )}
                                        {product.onOrder && (
                                            <span className="w-full text-xs text-amber-700">
                                                {t('storefront.on_order.badge')}
                                            </span>
                                        )}
                                    </div>
                                ) : (
                                    <span className="text-sm text-muted-foreground">
                                        {t('storefront.catalog.out_of_stock')}
                                    </span>
                                )}
                            </div>

                            {product.roast !== null && (
                                <RoastScale roast={product.roast} />
                            )}
                        </div>
                    </div>
                </article>
            </Link>

            {/* Outside the link: a button may not sit inside an <a>. Overlays the photo. */}
            {canQuickAdd && (
                <div className="pointer-events-none absolute inset-x-0 top-0 aspect-square">
                    <button
                        type="button"
                        className="vio-transition vio-shadow pointer-events-auto absolute right-4 bottom-4 flex h-10 w-10 items-center justify-center rounded-full bg-background/90 backdrop-blur-sm lg:translate-y-2 lg:opacity-0 lg:group-hover:translate-y-0 lg:group-hover:opacity-100 lg:focus-visible:translate-y-0 lg:focus-visible:opacity-100"
                        onClick={() =>
                            addItem({
                                variantId: variant.id,
                                grindId: variant.grindId,
                            })
                        }
                        aria-label={`${t('storefront.catalog.add_to_cart')}: ${product.name}`}
                    >
                        <ShoppingBag className="h-4 w-4 text-foreground" />
                    </button>
                </div>
            )}
        </div>
    );
}
