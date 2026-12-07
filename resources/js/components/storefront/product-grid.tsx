import { Link } from '@inertiajs/react';
import { useInView } from '@/hooks/use-in-view';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { shop } from '@/routes';
import type { ProductCardData } from '@/types';
import { blurIn } from './blur-in';
import { ProductCard } from './catalog/product-card';

/** "Хіти продажів": the featured products of the home page. */
export function ProductGrid({ products }: { products: ProductCardData[] }) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();
    const [gridRef, isVisible] = useInView();
    const [headerRef, headerVisible] = useInView();

    if (products.length === 0) {
        return null;
    }

    return (
        <section className="bg-card py-24">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div ref={headerRef} className="mb-16 text-center">
                    <span
                        {...blurIn(
                            headerVisible,
                            '0.2s',
                            'mb-4 block text-sm tracking-[0.3em] text-primary uppercase',
                        )}
                    >
                        {t('storefront.home.featured.eyebrow')}
                    </span>
                    <h2
                        {...blurIn(
                            headerVisible,
                            '0.4s',
                            'mb-4 font-serif text-5xl leading-tight text-balance text-foreground md:text-7xl',
                        )}
                    >
                        {t('storefront.home.featured.title')}
                    </h2>
                    <p
                        {...blurIn(
                            headerVisible,
                            '0.6s',
                            'mx-auto max-w-md text-lg text-muted-foreground',
                        )}
                    >
                        {t('storefront.home.featured.text')}
                    </p>
                </div>

                <div
                    ref={gridRef}
                    className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4"
                >
                    {products.map((product, index) => (
                        <ProductCard
                            key={product.id}
                            product={product}
                            className={`transition-all duration-500 ease-out ${
                                isVisible
                                    ? 'scale-100 opacity-100'
                                    : 'scale-95 opacity-0'
                            }`}
                            style={{ transitionDelay: `${index * 80}ms` }}
                        />
                    ))}
                </div>

                <div className="mt-12 text-center">
                    <Link
                        href={localized(shop())}
                        className="vio-transition inline-flex items-center justify-center gap-2 rounded-full border border-foreground/20 bg-transparent px-8 py-4 text-sm tracking-wide text-foreground hover:bg-foreground/5"
                    >
                        {t('storefront.home.featured.all')}
                    </Link>
                </div>
            </div>
        </section>
    );
}
