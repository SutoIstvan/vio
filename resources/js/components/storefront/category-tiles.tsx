import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { useInView } from '@/hooks/use-in-view';
import { useTrans } from '@/hooks/use-trans';
import type { PictureData } from '@/types';
import { blurIn } from './blur-in';
import { ProductImage } from './picture';

export type CategoryTile = {
    name: string;
    url: string;
    image: PictureData | null;
};

/** The top-level catalog categories as photo tiles. */
export function CategoryTiles({ categories }: { categories: CategoryTile[] }) {
    const { t } = useTrans();
    const [ref, isVisible] = useInView();

    if (categories.length === 0) {
        return null;
    }

    return (
        <section className="bg-background py-24">
            <div ref={ref} className="mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mb-12 text-center">
                    <span
                        {...blurIn(
                            isVisible,
                            '0.2s',
                            'mb-4 block text-sm tracking-[0.3em] text-primary uppercase',
                        )}
                    >
                        {t('storefront.home.categories.eyebrow')}
                    </span>
                    <h2
                        {...blurIn(
                            isVisible,
                            '0.4s',
                            'font-serif text-5xl leading-tight text-balance text-foreground md:text-6xl',
                        )}
                    >
                        {t('storefront.home.categories.title')}
                    </h2>
                </div>

                <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {categories.map((category, index) => (
                        <li
                            key={category.url}
                            className={`transition-all duration-700 ease-out ${
                                isVisible
                                    ? 'translate-y-0 opacity-100'
                                    : 'translate-y-8 opacity-0'
                            }`}
                            style={{ transitionDelay: `${index * 120}ms` }}
                        >
                            <Link
                                href={category.url}
                                className="group vio-shadow relative block aspect-[4/5] overflow-hidden rounded-3xl bg-card"
                            >
                                <ProductImage
                                    image={category.image}
                                    name={category.name}
                                    sizes="(min-width: 1024px) 25vw, (min-width: 640px) 45vw, 90vw"
                                    className="vio-transition absolute inset-0 h-full w-full object-cover group-hover:scale-105"
                                />
                                <div className="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-foreground/55 to-transparent" />
                                <span className="absolute inset-x-5 bottom-5 flex items-end justify-between gap-3 font-serif text-2xl text-white">
                                    {category.name}
                                    <ArrowUpRight className="vio-transition h-5 w-5 shrink-0 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
