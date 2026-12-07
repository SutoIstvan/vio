import { useState } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { PictureData } from '@/types';
import { Picture, ProductImage } from '../picture';

/** The main photo is the LCP element: loaded eagerly, the rest lazily. */
export function ProductGallery({
    images,
    name,
}: {
    images: PictureData[];
    name: string;
}) {
    const { t } = useTrans();
    const [activeIndex, setActiveIndex] = useState(0);
    const active = images[activeIndex] ?? null;

    return (
        <div className="flex flex-col gap-4">
            <div className="vio-shadow relative aspect-square overflow-hidden rounded-3xl bg-card">
                <ProductImage
                    key={activeIndex}
                    image={active}
                    name={name}
                    sizes="(min-width: 1280px) 600px, (min-width: 1024px) 48vw, 92vw"
                    priority={activeIndex === 0}
                    className="absolute inset-0 h-full w-full object-cover"
                />
            </div>

            {images.length > 1 && (
                <ul className="grid grid-cols-5 gap-3">
                    {images.map((image, index) => (
                        <li key={image.src}>
                            <button
                                type="button"
                                onClick={() => setActiveIndex(index)}
                                aria-label={t('storefront.product.gallery', {
                                    number: index + 1,
                                    total: images.length,
                                })}
                                aria-current={index === activeIndex}
                                className={cn(
                                    'vio-transition relative block aspect-square w-full overflow-hidden rounded-2xl bg-card ring-offset-2 ring-offset-background',
                                    index === activeIndex
                                        ? 'ring-2 ring-primary'
                                        : 'opacity-70 hover:opacity-100',
                                )}
                            >
                                <Picture
                                    image={image}
                                    sizes="120px"
                                    className="absolute inset-0 h-full w-full object-cover"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
