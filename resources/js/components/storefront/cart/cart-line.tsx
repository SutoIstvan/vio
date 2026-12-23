import { Link } from '@inertiajs/react';
import { Minus, Plus, Trash2 } from 'lucide-react';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { CartLine } from '@/types';
import { useCart } from '../cart-context';
import { ProductImage } from '../picture';
import { OnOrderNote } from './on-order-note';

type CartLineItemProps = {
    line: CartLine;
    /** Larger image on the cart page. */
    size?: 'sm' | 'lg';
    /** Called when the buyer follows the product link (closes the drawer). */
    onNavigate?: () => void;
};

export function CartLineItem({
    line,
    size = 'sm',
    onNavigate,
}: CartLineItemProps) {
    const { t } = useTrans();
    const { updateQuantity, removeLine } = useCart();
    const purchasable =
        line.problem !== 'unavailable' && line.problem !== 'out_of_stock';
    const details = [line.size, line.grind].filter(Boolean).join(' · ');

    const image = (
        <ProductImage
            image={line.image}
            name={line.name}
            sizes={size === 'lg' ? '128px' : '96px'}
            className={cn(
                'absolute inset-0 h-full w-full object-cover',
                !purchasable && 'opacity-50 grayscale',
            )}
        />
    );

    return (
        <div className="flex gap-4">
            <div
                className={cn(
                    'relative flex-shrink-0 overflow-hidden rounded-lg bg-muted',
                    size === 'lg' ? 'h-28 w-28 sm:h-32 sm:w-32' : 'h-24 w-24',
                )}
            >
                {line.url === null ? (
                    image
                ) : (
                    <Link href={line.url} onClick={onNavigate} tabIndex={-1}>
                        {image}
                    </Link>
                )}
            </div>

            <div className="min-w-0 flex-1">
                <h3 className="mb-1 font-serif text-base leading-snug font-semibold text-foreground">
                    {line.url === null ? (
                        line.name
                    ) : (
                        <Link
                            href={line.url}
                            onClick={onNavigate}
                            className="vio-transition hover:text-primary"
                        >
                            {line.name}
                        </Link>
                    )}
                </h3>
                {details !== '' && (
                    <p className="text-sm text-muted-foreground">{details}</p>
                )}
                <OnOrderNote line={line} className="mt-1" />
                {line.problem !== null && (
                    <p className="mt-1 text-sm text-destructive">
                        {t(`storefront.cart.problems.${line.problem}`, {
                            count: line.maxQuantity,
                        })}
                    </p>
                )}

                <div className="mt-3 flex items-center gap-3">
                    {purchasable && (
                        <div className="flex items-center rounded-full border border-border">
                            <button
                                type="button"
                                onClick={() =>
                                    updateQuantity(line.id, line.quantity - 1)
                                }
                                disabled={line.quantity <= 1}
                                className="vio-transition rounded-l-full p-1.5 hover:bg-muted disabled:opacity-40 disabled:hover:bg-transparent"
                                aria-label={t('storefront.cart.decrease')}
                            >
                                <Minus className="h-3 w-3" />
                            </button>
                            <span className="min-w-8 px-2 text-center text-sm font-medium tabular-nums">
                                {line.quantity}
                            </span>
                            <button
                                type="button"
                                onClick={() =>
                                    updateQuantity(line.id, line.quantity + 1)
                                }
                                disabled={line.quantity >= line.maxQuantity}
                                className="vio-transition rounded-r-full p-1.5 hover:bg-muted disabled:opacity-40 disabled:hover:bg-transparent"
                                aria-label={t('storefront.cart.increase')}
                            >
                                <Plus className="h-3 w-3" />
                            </button>
                        </div>
                    )}

                    <button
                        type="button"
                        onClick={() => removeLine(line.id)}
                        className="vio-transition p-1.5 text-muted-foreground hover:text-destructive"
                        aria-label={`${t('storefront.cart.remove')}: ${line.name}`}
                    >
                        <Trash2 className="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div className="text-right">
                {purchasable && (
                    <>
                        <p className="font-medium whitespace-nowrap text-foreground">
                            {formatMoney(line.total)}
                        </p>
                        {line.quantity > 1 && (
                            <p className="text-xs whitespace-nowrap text-muted-foreground">
                                {line.quantity} × {formatMoney(line.unitPrice)}
                            </p>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}
