import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { checkout } from '@/routes';
import type { Cart } from '@/types';
import { useCart } from '../cart-context';

/**
 * How far the goods are from the minimum order; hidden once it is reached.
 */
export function MinOrderProgress({ cart }: { cart: Cart }) {
    const { t } = useTrans();

    if (cart.minOrder.remaining === 0 || cart.minOrder.total === 0) {
        return null;
    }

    const percent = Math.min(
        100,
        Math.round((cart.total / cart.minOrder.total) * 100),
    );

    return (
        <div className="rounded-2xl bg-muted/60 p-4">
            <p className="mb-3 text-sm text-foreground">
                {t('storefront.cart.min_order.remaining', {
                    amount: formatMoney(cart.minOrder.remaining),
                })}
            </p>
            <div
                className="h-1.5 overflow-hidden rounded-full bg-border"
                role="progressbar"
                aria-valuemin={0}
                aria-valuemax={cart.minOrder.total}
                aria-valuenow={cart.total}
                aria-label={t('storefront.cart.min_order.note', {
                    amount: formatMoney(cart.minOrder.total),
                })}
            >
                <div
                    className="vio-transition h-full rounded-full bg-primary"
                    style={{ width: `${percent}%` }}
                />
            </div>
        </div>
    );
}

/**
 * Goods, promo discount and total. Delivery is paid to the carrier on
 * receipt, so it is a note rather than a sum.
 */
export function CartTotals({ cart }: { cart: Cart }) {
    const { t, tc } = useTrans();
    const { removePromoCode } = useCart();

    return (
        <div className="space-y-2 text-sm">
            <div className="flex justify-between text-muted-foreground">
                <span>{t('storefront.cart.subtotal')}</span>
                <span>{formatMoney(cart.subtotal)}</span>
            </div>

            {cart.promo !== null && (
                <div className="flex items-start justify-between gap-4 text-muted-foreground">
                    <span className="flex items-center gap-1.5">
                        {t('storefront.cart.discount')}
                        <span className="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-foreground">
                            {cart.promo.code}
                        </span>
                        <button
                            type="button"
                            onClick={removePromoCode}
                            className="vio-transition rounded-full p-0.5 hover:text-destructive"
                            aria-label={t('storefront.cart.promo.remove')}
                        >
                            <X className="h-3.5 w-3.5" />
                        </button>
                    </span>
                    <span className="text-right">
                        {cart.promo.error === null ? (
                            `−${formatMoney(cart.discount)}`
                        ) : (
                            <span className="text-destructive">
                                {cart.promo.error}
                            </span>
                        )}
                    </span>
                </div>
            )}

            <div className="flex justify-between gap-4 text-muted-foreground">
                <span>{t('storefront.cart.shipping')}</span>
                <span className="text-right">
                    {t('storefront.cart.shipping_note')}
                </span>
            </div>

            <div className="flex justify-between border-t border-border/50 pt-2 text-base font-medium text-foreground">
                <span>
                    {t(
                        cart.onOrder === null
                            ? 'storefront.cart.total'
                            : 'storefront.on_order.estimated_total',
                    )}
                </span>
                <span>{formatMoney(cart.total)}</span>
            </div>

            {cart.onOrder !== null && (
                <p className="rounded-2xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-900">
                    {tc('storefront.on_order.summary', cart.onOrder.days.max, {
                        ...cart.onOrder.days,
                    })}
                </p>
            )}
        </div>
    );
}

const checkoutButtonClass =
    'vio-transition block w-full rounded-full bg-primary py-4 text-center font-medium text-primary-foreground hover:bg-primary/90';

/**
 * "Checkout": a link once the cart can be ordered, a disabled button before.
 */
export function CheckoutButton({
    cart,
    onNavigate,
}: {
    cart: Cart;
    onNavigate?: () => void;
}) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();

    if (!cart.canCheckOut) {
        return (
            <button
                type="button"
                disabled
                className={`${checkoutButtonClass} cursor-not-allowed opacity-50`}
            >
                {t('storefront.cart.checkout')}
            </button>
        );
    }

    return (
        <Link
            href={localized(checkout())}
            onClick={onNavigate}
            className={checkoutButtonClass}
        >
            {t('storefront.cart.checkout')}
        </Link>
    );
}
