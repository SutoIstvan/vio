import { Link } from '@inertiajs/react';
import { Check, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import type { ProductCardData } from '@/types';
import { useCart } from '../cart-context';
import { ProductImage } from '../picture';

/** A product inside an answer: the catalog card in one compact row. */
export function ChatProduct({
    product,
    onNavigate,
}: {
    product: ProductCardData;
    onNavigate: () => void;
}) {
    const { t } = useTrans();
    const { addItem, processing } = useCart();
    const [added, setAdded] = useState(false);
    const variant = product.defaultVariant;
    const price = formatMoney(product.price);

    return (
        <div className="vio-shadow flex items-center gap-3 rounded-2xl bg-background p-2.5">
            <Link
                href={product.url}
                onClick={onNavigate}
                className="group flex min-w-0 flex-1 items-center gap-3"
            >
                <span className="relative block h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-muted">
                    <ProductImage
                        image={product.image}
                        name={product.name}
                        sizes="64px"
                        className="absolute inset-0 h-full w-full object-cover"
                    />
                </span>
                <span className="min-w-0">
                    <span className="line-clamp-2 font-serif text-[15px] leading-snug text-foreground group-hover:text-primary">
                        {product.name}
                    </span>
                    <span className="mt-0.5 block text-sm text-muted-foreground">
                        {product.available
                            ? product.hasPriceRange
                                ? t('storefront.catalog.price_from', { price })
                                : price
                            : t('storefront.catalog.out_of_stock')}
                        {product.available && product.onOrder && (
                            <span className="block text-xs text-amber-700">
                                {t('storefront.on_order.badge')}
                            </span>
                        )}
                    </span>
                </span>
            </Link>

            {product.available && variant !== null && (
                <button
                    type="button"
                    disabled={processing}
                    onClick={() =>
                        addItem(
                            { variantId: variant.id, grindId: variant.grindId },
                            {
                                opensDrawer: false,
                                onSuccess: () => setAdded(true),
                            },
                        )
                    }
                    aria-label={`${t(added ? 'storefront.product.added' : 'storefront.catalog.add_to_cart')}: ${product.name}`}
                    className="vio-transition flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground hover:bg-primary/90 disabled:opacity-60"
                >
                    {added ? (
                        <Check className="h-4 w-4" />
                    ) : (
                        <ShoppingBag className="h-4 w-4" />
                    )}
                </button>
            )}
        </div>
    );
}
