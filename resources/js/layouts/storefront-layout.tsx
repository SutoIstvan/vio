import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { CartProvider } from '@/components/storefront/cart-context';

/**
 * Persistent layout for the public storefront pages. Because Inertia keeps
 * this mounted between visits, the cart state survives page navigation.
 */
export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <CartProvider>
            <Head>
                <meta
                    name="description"
                    content="Premium natural skincare and body care products. Glow gently with Vio."
                />
                <meta name="theme-color" content="#F7F4EF" />
            </Head>
            <div className="storefront-theme min-h-screen bg-background font-sans text-foreground antialiased">
                {children}
            </div>
        </CartProvider>
    );
}
