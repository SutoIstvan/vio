import { Link } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useInView } from '@/hooks/use-in-view';
import { shop } from '@/routes';
import { show as showProduct } from '@/routes/product';
import { blurIn } from './blur-in';
import { useCart } from './cart-context';

type Category = 'cream' | 'oil' | 'serum';

type Product = {
    id: string;
    name: string;
    description: string;
    price: number;
    originalPrice: number | null;
    image: string;
    badge: string | null;
    category: Category;
};

const products: Product[] = [
    // Serums
    {
        id: 'radiance-serum',
        name: 'Radiance Serum',
        description: 'Vitamin C brightening formula',
        price: 68,
        originalPrice: null,
        image: '/images/products/serum-bottles-1.png',
        badge: 'Bestseller',
        category: 'serum',
    },
    {
        id: 'hydrating-serum',
        name: 'Hydrating Serum',
        description: 'Hyaluronic acid moisture boost',
        price: 62,
        originalPrice: null,
        image: '/images/products/eye-serum-bottles.png',
        badge: null,
        category: 'serum',
    },
    {
        id: 'age-defense-serum',
        name: 'Age Defense Serum',
        description: 'Retinol & peptide complex',
        price: 78,
        originalPrice: null,
        image: '/images/products/amber-dropper-bottles.png',
        badge: 'New',
        category: 'serum',
    },
    {
        id: 'glow-serum',
        name: 'Glow Serum',
        description: 'Niacinamide brightening boost',
        price: 58,
        originalPrice: 68,
        image: '/images/products/spray-bottles.png',
        badge: 'Sale',
        category: 'serum',
    },
    // Creams
    {
        id: 'hydra-cream',
        name: 'Hydra Cream',
        description: 'Deep moisture with hyaluronic acid',
        price: 54,
        originalPrice: null,
        image: '/images/products/cream-jars-colored.png',
        badge: null,
        category: 'cream',
    },
    {
        id: 'gentle-cleanser',
        name: 'Gentle Cleanser',
        description: 'Soothing botanical wash',
        price: 38,
        originalPrice: 48,
        image: '/images/products/tube-bottles.png',
        badge: 'Sale',
        category: 'cream',
    },
    {
        id: 'night-cream',
        name: 'Night Cream',
        description: 'Restorative overnight treatment',
        price: 64,
        originalPrice: null,
        image: '/images/products/jars-wooden-lid.png',
        badge: 'Bestseller',
        category: 'cream',
    },
    {
        id: 'day-cream-spf',
        name: 'Day Cream SPF 30',
        description: 'Protection & hydration',
        price: 58,
        originalPrice: null,
        image: '/images/products/pump-bottles-lavender.png',
        badge: null,
        category: 'cream',
    },
    // Oils
    {
        id: 'renewal-oil',
        name: 'Renewal Oil',
        description: 'Nourishing facial oil blend',
        price: 72,
        originalPrice: null,
        image: '/images/products/amber-dropper-bottles.png',
        badge: 'New',
        category: 'oil',
    },
    {
        id: 'rosehip-oil',
        name: 'Rosehip Oil',
        description: 'Pure organic rosehip extract',
        price: 48,
        originalPrice: null,
        image: '/images/products/serum-bottles-1.png',
        badge: null,
        category: 'oil',
    },
    {
        id: 'jojoba-oil',
        name: 'Jojoba Oil',
        description: 'Balancing & lightweight',
        price: 42,
        originalPrice: null,
        image: '/images/products/spray-bottles.png',
        badge: null,
        category: 'oil',
    },
    {
        id: 'argan-oil',
        name: 'Argan Oil',
        description: 'Moroccan beauty elixir',
        price: 56,
        originalPrice: null,
        image: '/images/products/pump-bottles-cream.png',
        badge: 'Bestseller',
        category: 'oil',
    },
];

const categories: { value: Category; label: string }[] = [
    { value: 'cream', label: 'Cream' },
    { value: 'oil', label: 'Oil' },
    { value: 'serum', label: 'Serum' },
];

const sliderLeft: Record<Category, string> = {
    cream: '4px',
    oil: 'calc(33.333% + 2px)',
    serum: 'calc(66.666%)',
};

function badgeTextClass(badge: string) {
    if (badge === 'Sale') {
        return 'text-destructive';
    }

    if (badge === 'New') {
        return 'text-primary';
    }

    return 'text-black';
}

export function ProductGrid() {
    const [selectedCategory, setSelectedCategory] = useState<Category>('cream');
    const [isTransitioning, setIsTransitioning] = useState(false);
    const [gridRef, isVisible] = useInView();
    const [headerRef, headerVisible] = useInView();
    const { addItem } = useCart();

    const filteredProducts = products.filter(
        (product) => product.category === selectedCategory,
    );

    const handleCategoryChange = (category: Category) => {
        if (category !== selectedCategory) {
            setIsTransitioning(true);
            setTimeout(() => {
                setSelectedCategory(category);
                setTimeout(() => {
                    setIsTransitioning(false);
                }, 50);
            }, 300);
        }
    };

    // Preload all product images on mount
    useEffect(() => {
        products.forEach((product) => {
            const img = new window.Image();
            img.src = product.image;
        });
    }, []);

    return (
        <section className="bg-card py-24">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                {/* Header */}
                <div ref={headerRef} className="mb-16 text-center">
                    <span
                        {...blurIn(
                            headerVisible,
                            '0.2s',
                            'mb-4 block text-sm tracking-[0.3em] text-primary uppercase',
                        )}
                    >
                        Our Collection
                    </span>
                    <h2
                        {...blurIn(
                            headerVisible,
                            '0.4s',
                            'mb-4 font-serif text-7xl leading-tight text-balance text-foreground',
                        )}
                    >
                        Gentle essentials
                    </h2>
                    <p
                        {...blurIn(
                            headerVisible,
                            '0.6s',
                            'mx-auto max-w-md text-lg text-muted-foreground',
                        )}
                    >
                        Thoughtfully crafted products for your daily skincare
                        ritual
                    </p>
                </div>

                {/* Segmented Control */}
                <div className="mb-12 flex justify-center">
                    <div className="relative inline-flex gap-1 rounded-full bg-background p-1">
                        {/* Animated background slide */}
                        <div
                            className="absolute top-1 bottom-1 rounded-full bg-foreground shadow-sm transition-all duration-300 ease-out"
                            style={{
                                left: sliderLeft[selectedCategory],
                                width: 'calc(33.333% - 4px)',
                            }}
                        />
                        {categories.map((category) => (
                            <button
                                key={category.value}
                                type="button"
                                onClick={() =>
                                    handleCategoryChange(category.value)
                                }
                                className={`relative z-10 rounded-full px-6 py-2.5 text-sm font-medium transition-all duration-300 ${
                                    selectedCategory === category.value
                                        ? 'text-background'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {category.label}
                            </button>
                        ))}
                    </div>
                </div>

                {/* Product Grid */}
                <div
                    ref={gridRef}
                    className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4"
                >
                    {filteredProducts.map((product, index) => (
                        <Link
                            key={`${selectedCategory}-${product.id}`}
                            href={showProduct(product.id)}
                            className={`group transition-all duration-500 ease-out ${
                                isVisible && !isTransitioning
                                    ? 'scale-100 opacity-100'
                                    : 'scale-95 opacity-0'
                            }`}
                            style={{
                                transitionDelay: isTransitioning
                                    ? '0ms'
                                    : `${index * 80}ms`,
                            }}
                        >
                            <div className="vio-shadow vio-transition overflow-hidden rounded-3xl bg-background group-hover:scale-[1.02]">
                                {/* Image */}
                                <div className="relative aspect-square overflow-hidden bg-muted">
                                    <img
                                        src={product.image}
                                        alt={product.name}
                                        loading="lazy"
                                        className="vio-transition absolute inset-0 h-full w-full object-cover group-hover:scale-105"
                                    />
                                    {/* Badge */}
                                    {product.badge && (
                                        <span
                                            className={`absolute top-4 left-4 rounded-full bg-white px-3 py-1 text-xs tracking-wide ${badgeTextClass(product.badge)}`}
                                        >
                                            {product.badge}
                                        </span>
                                    )}
                                    {/* Quick add button */}
                                    <button
                                        type="button"
                                        className="vio-transition vio-shadow absolute right-4 bottom-4 flex h-10 w-10 translate-y-2 items-center justify-center rounded-full bg-background/90 opacity-0 backdrop-blur-sm group-hover:translate-y-0 group-hover:opacity-100"
                                        onClick={(e) => {
                                            e.preventDefault();
                                            e.stopPropagation();
                                            addItem({
                                                id: product.id,
                                                name: product.name,
                                                description:
                                                    product.description,
                                                price: product.price,
                                                image: product.image,
                                            });
                                        }}
                                        aria-label="Add to cart"
                                    >
                                        <ShoppingBag className="h-4 w-4 text-foreground" />
                                    </button>
                                </div>

                                {/* Info */}
                                <div className="p-5">
                                    <h3 className="mb-1 font-serif text-lg text-foreground">
                                        {product.name}
                                    </h3>
                                    <p className="mb-3 text-sm text-muted-foreground">
                                        {product.description}
                                    </p>
                                    <div className="flex items-center gap-2">
                                        <span className="font-medium text-foreground">
                                            ${product.price}
                                        </span>
                                        {product.originalPrice && (
                                            <span className="text-sm text-muted-foreground line-through">
                                                ${product.originalPrice}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </Link>
                    ))}
                </div>

                {/* View All Button */}
                <div className="mt-12 text-center">
                    <Link
                        href={shop()}
                        className="vio-transition inline-flex items-center justify-center gap-2 rounded-full border border-foreground/20 bg-transparent px-8 py-4 text-sm tracking-wide text-foreground hover:bg-foreground/5"
                    >
                        View All Products
                    </Link>
                </div>
            </div>
        </section>
    );
}
