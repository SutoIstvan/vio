import { router, usePage } from '@inertiajs/react';
import { createContext, useContext, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { localizePath } from '@/lib/i18n';
import cartRoutes from '@/routes/cart';
import type { Cart } from '@/types';

/**
 * The cart lives on the server (shared `cart` prop). Every change is a
 * request that comes back with only the re-priced cart, so prices, stock
 * and the minimum order are never computed in the browser.
 */
type CartContextType = {
    cart: Cart;
    isOpen: boolean;
    setIsOpen: (open: boolean) => void;
    /** A change is on its way to the server. */
    processing: boolean;
    addItem: (
        item: { variantId: number; grindId: number | null; quantity?: number },
        options?: AddOptions,
    ) => void;
    updateQuantity: (
        lineId: number,
        quantity: number,
        options?: VisitOptions,
    ) => void;
    removeLine: (lineId: number, options?: VisitOptions) => void;
    applyPromoCode: (code: string, options?: VisitOptions) => void;
    removePromoCode: () => void;
};

type VisitOptions = {
    onSuccess?: () => void;
    /** Field errors; by default they are shown as a toast. */
    onError?: (errors: Record<string, string>) => void;
    /** The request has ended, whatever came of it. */
    onFinish?: () => void;
};

type AddOptions = VisitOptions & {
    /** Show the cart drawer once the item is in the cart (the default). */
    opensDrawer?: boolean;
};

/** Validation errors of cart requests, kept apart from the page's forms. */
const ERROR_BAG = 'cart';

const CART_PAGE = 'storefront/cart';

const CartContext = createContext<CartContextType | undefined>(undefined);

export function CartProvider({ children }: { children: ReactNode }) {
    const { props, component } = usePage();
    const { cart, locale } = props;
    // The cart page shows the cart itself: no drawer there, and its
    // suggestions must drop what was just added.
    const onCartPage = component === CART_PAGE;
    const [isOpen, setIsOpen] = useState(false);
    const [pending, setPending] = useState(0);

    const send = (
        method: 'post' | 'patch' | 'delete',
        url: string,
        data: Record<string, string | number | null>,
        options: VisitOptions = {},
    ) => {
        router.visit(localizePath(url, locale), {
            method,
            data,
            errorBag: ERROR_BAG,
            only: onCartPage ? ['cart', 'suggestions'] : ['cart'],
            preserveScroll: true,
            preserveState: true,
            // Quick taps on "+" must not cancel each other.
            async: true,
            onStart: () => setPending((count) => count + 1),
            onFinish: () => {
                setPending((count) => count - 1);
                options.onFinish?.();
            },
            onSuccess: () => options.onSuccess?.(),
            onError: (errors) => {
                if (options.onError) {
                    options.onError(errors);

                    return;
                }

                Object.values(errors).forEach((message) =>
                    toast.error(message),
                );
            },
        });
    };

    const value: CartContextType = {
        cart,
        isOpen,
        setIsOpen,
        processing: pending > 0,
        addItem: (
            { variantId, grindId, quantity = 1 },
            { opensDrawer = true, ...options } = {},
        ) =>
            send(
                'post',
                cartRoutes.items.store().url,
                {
                    variant_id: variantId,
                    grind_option_id: grindId,
                    quantity,
                },
                {
                    ...options,
                    onSuccess: () => {
                        if (opensDrawer) {
                            setIsOpen(!onCartPage);
                        }

                        options.onSuccess?.();
                    },
                },
            ),
        updateQuantity: (lineId, quantity, options) =>
            send(
                'patch',
                cartRoutes.items.update(lineId).url,
                { quantity },
                options,
            ),
        removeLine: (lineId, options) =>
            send('delete', cartRoutes.items.destroy(lineId).url, {}, options),
        applyPromoCode: (code, options) =>
            send('post', cartRoutes.promoCode.store().url, { code }, options),
        removePromoCode: () =>
            send('delete', cartRoutes.promoCode.destroy().url, {}),
    };

    return (
        <CartContext.Provider value={value}>{children}</CartContext.Provider>
    );
}

export function useCart() {
    const context = useContext(CartContext);

    if (context === undefined) {
        throw new Error('useCart must be used within a CartProvider');
    }

    return context;
}
