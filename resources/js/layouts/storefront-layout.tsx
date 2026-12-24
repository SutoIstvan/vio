import type { ReactNode } from 'react';
import { CartProvider } from '@/components/storefront/cart-context';
import { ChatWidget } from '@/components/storefront/chat/chat-widget';
import { LocaleHint } from '@/components/storefront/locale-hint';

/**
 * Persistent layout for the public storefront pages. Because Inertia keeps
 * this mounted between visits, the cart state survives page navigation.
 *
 * Meta tags come from the server (laravel/head), not from <Head>.
 */
export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <CartProvider>
            <div className="storefront-theme min-h-screen bg-background font-sans text-foreground antialiased">
                {children}
                <LocaleHint />
                <ChatWidget />
            </div>
        </CartProvider>
    );
}
