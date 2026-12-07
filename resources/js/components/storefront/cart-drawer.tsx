import { Link } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import {
    Drawer,
    DrawerClose,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
} from '@/components/ui/drawer';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { cart as cartPage } from '@/routes';
import { CartLineItem } from './cart/cart-line';
import {
    CartTotals,
    CheckoutButton,
    MinOrderProgress,
} from './cart/cart-summary';
import { useCart } from './cart-context';

export function CartDrawer() {
    const { cart, isOpen, setIsOpen } = useCart();
    const { t, tc } = useTrans();
    const localized = useLocalizedRoute();
    const close = () => setIsOpen(false);

    return (
        <Drawer open={isOpen} onOpenChange={setIsOpen} direction="right">
            {/* The drawer is portaled to <body>, outside the storefront layout, so it re-applies the theme itself. */}
            <DrawerContent className="storefront-theme h-full w-full font-sans text-foreground sm:max-w-[440px]">
                <DrawerHeader className="border-b border-border/50 p-6 py-2.5">
                    <DrawerTitle className="font-serif text-2xl">
                        {t('storefront.cart.title')}
                    </DrawerTitle>
                    <DrawerDescription>
                        {tc('storefront.cart.items_count', cart.count)}
                    </DrawerDescription>
                </DrawerHeader>

                <div className="flex-1 overflow-y-auto p-6">
                    {cart.lines.length === 0 ? (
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
                            {cart.lines.map((line) => (
                                <CartLineItem
                                    key={line.id}
                                    line={line}
                                    onNavigate={close}
                                />
                            ))}
                        </div>
                    )}
                </div>

                {cart.lines.length > 0 && (
                    <DrawerFooter className="gap-4 border-t border-border/50 p-6">
                        <MinOrderProgress cart={cart} />
                        <CartTotals cart={cart} />

                        <CheckoutButton cart={cart} onNavigate={close} />

                        <Link
                            href={localized(cartPage())}
                            onClick={close}
                            className="vio-transition w-full rounded-full border border-border py-4 text-center font-medium text-foreground hover:bg-muted"
                        >
                            {t('storefront.cart.view_cart')}
                        </Link>
                    </DrawerFooter>
                )}
            </DrawerContent>
        </Drawer>
    );
}
