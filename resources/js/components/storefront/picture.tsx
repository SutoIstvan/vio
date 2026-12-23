import { ShoppingBasket } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { PictureData } from '@/types';

type PictureProps = {
    image: PictureData;
    /** The rendered width, for picking a source: "(min-width: 1024px) 25vw, 50vw". */
    sizes: string;
    className?: string;
    /** The LCP image of the page: loaded eagerly with high priority. */
    priority?: boolean;
};

/**
 * A responsive image: AVIF, then WebP, then the fallback URL. The parent
 * sets the aspect ratio, so the page doesn't jump while it loads.
 */
export function Picture({
    image,
    sizes,
    className,
    priority = false,
}: PictureProps) {
    return (
        <picture>
            {image.sources.map((source) => (
                <source
                    key={source.type}
                    type={source.type}
                    srcSet={source.srcset}
                    sizes={sizes}
                />
            ))}
            <img
                src={image.src}
                alt={image.alt}
                loading={priority ? 'eager' : 'lazy'}
                fetchPriority={priority ? 'high' : 'auto'}
                decoding="async"
                className={className}
            />
        </picture>
    );
}

type ProductImageProps = Omit<PictureProps, 'image'> & {
    image: PictureData | null;
    name: string;
};

/** A product photo, or a calm placeholder until photos are uploaded. */
export function ProductImage({ image, name, ...props }: ProductImageProps) {
    if (image !== null) {
        return <Picture image={image} {...props} />;
    }

    return (
        <div
            role="img"
            aria-label={name}
            className={cn(
                'flex items-center justify-center bg-gradient-to-br from-secondary via-card to-accent/40',
                props.className,
            )}
        >
            <ShoppingBasket
                className="h-1/4 w-1/4 text-primary/35"
                strokeWidth={1}
            />
        </div>
    );
}
