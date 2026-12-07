import { Minus, Plus, ShoppingBag, Trash2 } from 'lucide-react';
import {
    Drawer,
    DrawerClose,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
} from '@/components/ui/drawer';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { useCart } from './cart-context';
import { ProductImage } from './picture';

export function CartDrawer() {
    const {
        items,
        removeItem,
        updateQuantity,
        isOpen,
        setIsOpen,
        itemCount,
        subtotal,
    } = useCart();
    const { t, tc } = useTrans();

    // Placeholder until real shipping rates exist.
    const shipping: number = 0;
    const total = subtotal + shipping;

    return (
        <Drawer open={isOpen} onOpenChange={setIsOpen} direction="right">
            {/* The drawer is portaled to <body>, outside the storefront layout, so it re-applies the theme itself. */}
            <DrawerContent className="storefront-theme h-full w-full font-sans text-foreground sm:max-w-[440px]">
                <DrawerHeader className="border-b border-border/50 p-6 py-2.5">
                    <DrawerTitle className="font-serif text-2xl">
                        {t('storefront.cart.title')}
                    </DrawerTitle>
                    <DrawerDescription>
                        {tc('storefront.cart.items_count', itemCount)}
                    </DrawerDescription>
                </DrawerHeader>

                {/* Cart Items */}
                <div className="flex-1 overflow-y-auto p-6">
                    {items.length === 0 ? (
                        <div className="flex h-full flex-col items-center justify-center text-center">
                            <ShoppingBag className="mb-4 h-12 w-12 text-muted-foreground/50" />
                            <p className="text-muted-foreground">
                                {t('storefront.cart.empty')}
                            </p>
                            <DrawerClose asChild>
                                <button
                                    type="button"
                                    className="mt-4 text-sm text-primary hover:underline"
                                >
                                    {t('storefront.cart.continue_shopping')}
                                </button>
                            </DrawerClose>
                        </div>
                    ) : (
                        <div className="space-y-6">
                            {items.map((item) => (
                                <div key={item.id} className="flex gap-4">
                                    {/* Product Image */}
                                    <div className="relative h-24 w-24 flex-shrink-0 overflow-hidden rounded-lg bg-muted">
                                        <ProductImage
                                            image={item.image}
                                            name={item.name}
                                            sizes="96px"
                                            className="absolute inset-0 h-full w-full object-cover"
                                        />
                                    </div>

                                    {/* Product Details */}
                                    <div className="min-w-0 flex-1">
                                        <h3 className="mb-1 font-serif text-base font-semibold text-foreground">
                                            {item.name}
                                        </h3>
                                        <p className="mb-3 text-sm text-muted-foreground">
                                            {item.description}
                                        </p>

                                        {/* Quantity Controls */}
                                        <div className="flex items-center gap-3">
                                            <div className="flex items-center rounded-full border border-border">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        updateQuantity(
                                                            item.id,
                                                            item.quantity - 1,
                                                        )
                                                    }
                                                    className="vio-transition rounded-l-full p-1.5 hover:bg-muted"
                                                    aria-label={t(
                                                        'storefront.cart.decrease',
                                                    )}
                                                >
                                                    <Minus className="h-3 w-3" />
                                                </button>
                                                <span className="px-3 text-sm font-medium">
                                                    {item.quantity}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        updateQuantity(
                                                            item.id,
                                                            item.quantity + 1,
                                                        )
                                                    }
                                                    className="vio-transition rounded-r-full p-1.5 hover:bg-muted"
                                                    aria-label={t(
                                                        'storefront.cart.increase',
                                                    )}
                                                >
                                                    <Plus className="h-3 w-3" />
                                                </button>
                                            </div>

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    removeItem(item.id)
                                                }
                                                className="vio-transition p-1.5 text-muted-foreground hover:text-destructive"
                                                aria-label={t(
                                                    'storefront.cart.remove',
                                                )}
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </div>
                                    </div>

                                    {/* Price */}
                                    <div className="text-right">
                                        <p className="font-medium text-foreground">
                                            {formatMoney(
                                                item.price * item.quantity,
                                            )}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                {items.length > 0 && (
                    <DrawerFooter className="gap-4 border-t border-border/50 p-6">
                        {/* Summary */}
                        <div className="space-y-2 text-sm">
                            <div className="flex justify-between text-muted-foreground">
                                <span>{t('storefront.cart.subtotal')}</span>
                                <span>{formatMoney(subtotal)}</span>
                            </div>
                            <div className="flex justify-between text-muted-foreground">
                                <span>{t('storefront.cart.shipping')}</span>
                                <span>
                                    {shipping === 0
                                        ? t('storefront.cart.shipping_free')
                                        : formatMoney(shipping)}
                                </span>
                            </div>
                            <div className="flex justify-between border-t border-border/50 pt-2 text-base font-medium text-foreground">
                                <span>{t('storefront.cart.total')}</span>
                                <span>{formatMoney(total)}</span>
                            </div>
                        </div>

                        {/* Checkout Button */}
                        <button
                            type="button"
                            className="vio-transition w-full rounded-full bg-primary py-4 font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            {t('storefront.cart.checkout')}
                        </button>

                        <DrawerClose asChild>
                            <button
                                type="button"
                                className="vio-transition w-full rounded-full border border-border py-4 font-medium text-foreground hover:bg-muted"
                            >
                                {t('storefront.cart.continue_shopping')}
                            </button>
                        </DrawerClose>
                    </DrawerFooter>
                )}
            </DrawerContent>
        </Drawer>
    );
}
