import { createContext, useContext, useState } from 'react';
import type { ReactNode } from 'react';
import type { PictureData } from '@/types';

/**
 * A cart line. Browser-only until the server-side cart (stage 3) replaces
 * this context; prices are in kopecks like everywhere else.
 */
export interface CartItem {
    /** Variant and grind: the same coffee in two grinds is two lines. */
    id: string;
    variantId: number;
    grindId: number | null;
    name: string;
    /** "250 г · Під еспресо" */
    description: string;
    price: number;
    quantity: number;
    image: PictureData | null;
    url: string;
}

interface CartContextType {
    items: CartItem[];
    addItem: (
        item: Omit<CartItem, 'id' | 'quantity'>,
        quantity?: number,
    ) => void;
    removeItem: (id: string) => void;
    updateQuantity: (id: string, quantity: number) => void;
    clearCart: () => void;
    isOpen: boolean;
    setIsOpen: (open: boolean) => void;
    itemCount: number;
    subtotal: number;
}

const CartContext = createContext<CartContextType | undefined>(undefined);

export function CartProvider({ children }: { children: ReactNode }) {
    const [items, setItems] = useState<CartItem[]>([]);
    const [isOpen, setIsOpen] = useState(false);

    const addItem = (
        newItem: Omit<CartItem, 'id' | 'quantity'>,
        quantity = 1,
    ) => {
        const id = `${newItem.variantId}:${newItem.grindId ?? 0}`;

        setItems((currentItems) => {
            const existingItem = currentItems.find((item) => item.id === id);

            if (existingItem) {
                return currentItems.map((item) =>
                    item.id === id
                        ? { ...item, quantity: item.quantity + quantity }
                        : item,
                );
            }

            return [...currentItems, { ...newItem, id, quantity }];
        });
        setIsOpen(true);
    };

    const removeItem = (id: string) => {
        setItems((currentItems) =>
            currentItems.filter((item) => item.id !== id),
        );
    };

    const updateQuantity = (id: string, quantity: number) => {
        if (quantity < 1) {
            removeItem(id);

            return;
        }

        setItems((currentItems) =>
            currentItems.map((item) =>
                item.id === id ? { ...item, quantity } : item,
            ),
        );
    };

    const clearCart = () => {
        setItems([]);
    };

    const itemCount = items.reduce((sum, item) => sum + item.quantity, 0);
    const subtotal = items.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0,
    );

    return (
        <CartContext.Provider
            value={{
                items,
                addItem,
                removeItem,
                updateQuantity,
                clearCart,
                isOpen,
                setIsOpen,
                itemCount,
                subtotal,
            }}
        >
            {children}
        </CartContext.Provider>
    );
}

export function useCart() {
    const context = useContext(CartContext);

    if (context === undefined) {
        throw new Error('useCart must be used within a CartProvider');
    }

    return context;
}
