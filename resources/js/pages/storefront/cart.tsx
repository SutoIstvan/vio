import { Deferred, Link } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import { CartLineItem } from '@/components/storefront/cart/cart-line';
import {
    CartTotals,
    CheckoutButton,
    MinOrderProgress,
} from '@/components/storefront/cart/cart-summary';
import { PromoCodeForm } from '@/components/storefront/cart/promo-code-form';
import { useCart } from '@/components/storefront/cart-context';
import { ProductCard } from '@/components/storefront/catalog/product-card';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { shop } from '@/routes';
import type { ProductCardData } from '@/types';

type CartPageProps = {
    /** Deferred: goods bought together with the cart's, then bestsellers. */
    suggestions?: ProductCardData[];
};

/** The full cart (noindex); the cart itself is the shared `cart` prop. */
export default function CartPage({ suggestions }: CartPageProps) {
    const { t, tc } = useTrans();
    const { cart } = useCart();
    const localized = useLocalizedRoute();
    const isEmpty = cart.lines.length === 0;

    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <div className="mt-8 mb-10 flex flex-wrap items-baseline gap-x-4 gap-y-2">
                        <h1 className="font-serif text-4xl text-foreground md:text-5xl">
                            {t('storefront.cart.title')}
                        </h1>
                        {!isEmpty && (
                            <span className="text-muted-foreground">
                                {tc('storefront.cart.items_count', cart.count)}
                            </span>
                        )}
                    </div>

                    {isEmpty ? (
                        <div className="rounded-3xl bg-card px-6 py-16 text-center">
                            <ShoppingBag className="mx-auto mb-4 h-12 w-12 text-muted-foreground/50" />
                            <p className="mb-6 text-muted-foreground">
                                {t('storefront.cart.empty')}
                            </p>
                            <Link
                                href={localized(shop())}
                                className="vio-transition inline-block rounded-full bg-primary px-6 py-3 text-sm text-primary-foreground hover:bg-primary/90"
                            >
                                {t('storefront.cart.continue_shopping')}
                            </Link>
                        </div>
                    ) : (
                        <div className="grid gap-10 lg:grid-cols-[1fr_400px] lg:items-start">
                            <div className="vio-shadow divide-y divide-border/50 rounded-3xl bg-card px-6">
                                {cart.lines.map((line) => (
                                    <div key={line.id} className="py-6">
                                        <CartLineItem line={line} size="lg" />
                                    </div>
                                ))}
                            </div>

                            <aside className="vio-shadow space-y-6 rounded-3xl bg-card p-6 lg:sticky lg:top-28">
                                <MinOrderProgress cart={cart} />
                                <PromoCodeForm />
                                <CartTotals cart={cart} />

                                <CheckoutButton cart={cart} />

                                <p className="text-center text-xs text-muted-foreground">
                                    {t('storefront.cart.min_order.note', {
                                        amount: formatMoney(
                                            cart.minOrder.total,
                                        ),
                                    })}
                                </p>

                                <Link
                                    href={localized(shop())}
                                    className="vio-transition block text-center text-sm text-primary hover:underline"
                                >
                                    {t('storefront.cart.continue_shopping')}
                                </Link>
                            </aside>
                        </div>
                    )}

                    <Deferred
                        data="suggestions"
                        fallback={<SuggestionsSkeleton />}
                    >
                        <Suggestions
                            title={t(
                                isEmpty
                                    ? 'storefront.cart.bestsellers'
                                    : 'storefront.cart.suggestions',
                            )}
                            products={suggestions ?? []}
                        />
                    </Deferred>
                </div>
            </main>

            <Footer />
        </>
    );
}

function Suggestions({
    title,
    products,
}: {
    title: string;
    products: ProductCardData[];
}) {
    if (products.length === 0) {
        return null;
    }

    return (
        <section className="mt-20">
            <h2 className="mb-8 font-serif text-3xl text-foreground">
                {title}
            </h2>
            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                {products.map((product) => (
                    <ProductCard key={product.id} product={product} />
                ))}
            </div>
        </section>
    );
}

function SuggestionsSkeleton() {
    return (
        <div className="mt-20 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {[1, 2, 3, 4].map((item) => (
                <div
                    key={item}
                    className="aspect-[3/4] animate-pulse rounded-3xl bg-card"
                />
            ))}
        </div>
    );
}
