import { Head, Link } from '@inertiajs/react';
import { ShoppingBag, SlidersHorizontal, X } from 'lucide-react';
import { useState } from 'react';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { useInView } from '@/hooks/use-in-view';
import { show as showProduct } from '@/routes/product';

type Product = {
    id: string;
    name: string;
    description: string;
    price: number;
    originalPrice: number | null;
    image: string;
    badge: string | null;
    category: string;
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
        category: 'serums',
    },
    {
        id: 'hydrating-serum',
        name: 'Hydrating Serum',
        description: 'Hyaluronic acid moisture boost',
        price: 62,
        originalPrice: null,
        image: '/images/products/eye-serum-bottles.png',
        badge: null,
        category: 'serums',
    },
    {
        id: 'age-defense-serum',
        name: 'Age Defense Serum',
        description: 'Retinol & peptide complex',
        price: 78,
        originalPrice: null,
        image: '/images/products/amber-dropper-bottles.png',
        badge: 'New',
        category: 'serums',
    },
    {
        id: 'glow-serum',
        name: 'Glow Serum',
        description: 'Niacinamide brightening boost',
        price: 58,
        originalPrice: 68,
        image: '/images/products/spray-bottles.png',
        badge: 'Sale',
        category: 'serums',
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
        category: 'moisturizers',
    },
    {
        id: 'gentle-cleanser',
        name: 'Gentle Cleanser',
        description: 'Soothing botanical wash',
        price: 38,
        originalPrice: 48,
        image: '/images/products/tube-bottles.png',
        badge: 'Sale',
        category: 'cleansers',
    },
    {
        id: 'night-cream',
        name: 'Night Cream',
        description: 'Restorative overnight treatment',
        price: 64,
        originalPrice: null,
        image: '/images/products/jars-wooden-lid.png',
        badge: 'Bestseller',
        category: 'moisturizers',
    },
    {
        id: 'day-cream-spf',
        name: 'Day Cream SPF 30',
        description: 'Protection & hydration',
        price: 58,
        originalPrice: null,
        image: '/images/products/pump-bottles-lavender.png',
        badge: null,
        category: 'moisturizers',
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
        category: 'oils',
    },
    {
        id: 'rosehip-oil',
        name: 'Rosehip Oil',
        description: 'Pure organic rosehip extract',
        price: 48,
        originalPrice: null,
        image: '/images/products/serum-bottles-1.png',
        badge: null,
        category: 'oils',
    },
    {
        id: 'jojoba-oil',
        name: 'Jojoba Oil',
        description: 'Balancing & lightweight',
        price: 42,
        originalPrice: null,
        image: '/images/products/spray-bottles.png',
        badge: null,
        category: 'oils',
    },
    {
        id: 'argan-oil',
        name: 'Argan Oil',
        description: 'Moroccan beauty elixir',
        price: 56,
        originalPrice: null,
        image: '/images/products/pump-bottles-cream.png',
        badge: 'Bestseller',
        category: 'oils',
    },
    // Masks & Toners
    {
        id: 'glow-mask',
        name: 'Glow Mask',
        description: 'Weekly brightening treatment',
        price: 45,
        originalPrice: null,
        image: '/images/products/mask.jpg',
        badge: null,
        category: 'masks',
    },
    {
        id: 'balance-toner',
        name: 'Balance Toner',
        description: 'pH restoring mist',
        price: 32,
        originalPrice: null,
        image: '/images/products/toner.jpg',
        badge: 'New',
        category: 'toners',
    },
];

const categories = [
    'all',
    'serums',
    'moisturizers',
    'cleansers',
    'oils',
    'masks',
    'toners',
];

export default function Shop() {
    const [selectedCategory, setSelectedCategory] = useState('all');
    const [showFilters, setShowFilters] = useState(false);
    const [gridRef, isInView] = useInView();
    // Briefly hides the grid so the cards re-animate when the category changes.
    const [isResetting, setIsResetting] = useState(false);

    const filteredProducts =
        selectedCategory === 'all'
            ? products
            : products.filter((p) => p.category === selectedCategory);

    const selectCategory = (category: string) => {
        setSelectedCategory(category);
        setIsResetting(true);
        setTimeout(() => setIsResetting(false), 50);
    };

    return (
        <>
            <Head title="Shop" />
            <main className="min-h-screen">
                <Header />

                <div className="pt-28 pb-20">
                    <div className="mx-auto max-w-7xl px-6 lg:px-8">
                        {/* Header */}
                        <div className="mb-12 text-center">
                            <span className="mb-4 block text-sm tracking-[0.3em] text-primary uppercase">
                                Our Collection
                            </span>
                            <h1 className="mb-4 font-serif text-4xl text-balance text-foreground md:text-5xl lg:text-6xl">
                                Shop All Products
                            </h1>
                            <p className="mx-auto max-w-md text-lg text-muted-foreground">
                                Discover our complete range of natural skincare
                                essentials
                            </p>
                        </div>

                        {/* Filter Bar */}
                        <div className="mb-10 flex items-center justify-between border-b border-border/50 pb-6">
                            <button
                                type="button"
                                onClick={() => setShowFilters(!showFilters)}
                                className="inline-flex items-center gap-2 text-sm text-foreground lg:hidden"
                            >
                                <SlidersHorizontal className="h-4 w-4" />
                                Filters
                            </button>

                            {/* Desktop Categories */}
                            <div className="hidden items-center gap-2 lg:flex">
                                {categories.map((category) => (
                                    <button
                                        key={category}
                                        type="button"
                                        onClick={() => selectCategory(category)}
                                        className={`vio-transition rounded-full px-4 py-2 text-sm capitalize ${
                                            selectedCategory === category
                                                ? 'bg-primary text-primary-foreground'
                                                : 'vio-shadow bg-popover text-foreground/70 hover:text-foreground'
                                        }`}
                                    >
                                        {category}
                                    </button>
                                ))}
                            </div>

                            <span className="text-sm text-muted-foreground">
                                {filteredProducts.length}{' '}
                                {filteredProducts.length === 1
                                    ? 'product'
                                    : 'products'}
                            </span>
                        </div>

                        {/* Mobile Filters */}
                        {showFilters && (
                            <div className="fixed inset-0 z-50 bg-background lg:hidden">
                                <div className="p-6">
                                    <div className="mb-8 flex items-center justify-between">
                                        <h2 className="font-serif text-2xl text-foreground">
                                            Filters
                                        </h2>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setShowFilters(false)
                                            }
                                            className="p-2 text-foreground/70 hover:text-foreground"
                                            aria-label="Close filters"
                                        >
                                            <X className="h-5 w-5" />
                                        </button>
                                    </div>
                                    <div className="space-y-3">
                                        {categories.map((category) => (
                                            <button
                                                key={category}
                                                type="button"
                                                onClick={() => {
                                                    selectCategory(category);
                                                    setShowFilters(false);
                                                }}
                                                className={`vio-transition w-full rounded-2xl px-6 py-4 text-left capitalize ${
                                                    selectedCategory ===
                                                    category
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'vio-shadow bg-card text-foreground'
                                                }`}
                                            >
                                                {category}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        )}

                        {/* Product Grid */}
                        <div
                            ref={gridRef}
                            className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            {filteredProducts.map((product, index) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                    index={index}
                                    isVisible={isInView && !isResetting}
                                />
                            ))}
                        </div>
                    </div>
                </div>

                <Footer />
            </main>
        </>
    );
}

function badgeClass(badge: string) {
    if (badge === 'Sale') {
        return 'bg-destructive/10 text-destructive';
    }

    if (badge === 'New') {
        return 'bg-primary/10 text-primary';
    }

    return 'bg-accent text-accent-foreground';
}

function ProductCard({
    product,
    index,
    isVisible,
}: {
    product: Product;
    index: number;
    isVisible: boolean;
}) {
    const [imageLoaded, setImageLoaded] = useState(false);

    return (
        <Link
            href={showProduct(product.id)}
            className={`group transition-all duration-700 ease-out ${
                isVisible ? 'scale-100 opacity-100' : 'scale-95 opacity-0'
            }`}
            style={{ transitionDelay: `${index * 80}ms` }}
        >
            <div className="vio-shadow vio-transition overflow-hidden rounded-3xl bg-card group-hover:scale-[1.02]">
                {/* Image */}
                <div className="relative aspect-square overflow-hidden bg-muted">
                    {/* Skeleton */}
                    <div
                        className={`absolute inset-0 animate-pulse bg-gradient-to-br from-muted via-muted/50 to-muted transition-opacity duration-500 ${
                            imageLoaded ? 'opacity-0' : 'opacity-100'
                        }`}
                    />

                    <img
                        src={product.image}
                        alt={product.name}
                        loading="lazy"
                        className={`vio-transition absolute inset-0 h-full w-full object-cover group-hover:scale-105 ${
                            imageLoaded ? 'opacity-100' : 'opacity-0'
                        }`}
                        onLoad={() => setImageLoaded(true)}
                    />
                    {/* Badge */}
                    {product.badge && (
                        <span
                            className={`absolute top-4 left-4 rounded-full px-3 py-1 text-xs tracking-wide ${badgeClass(product.badge)}`}
                        >
                            {product.badge}
                        </span>
                    )}
                    {/* Quick add button */}
                    <button
                        type="button"
                        className="vio-transition vio-shadow absolute right-4 bottom-4 flex h-12 w-12 translate-y-2 items-center justify-center rounded-full bg-background/90 opacity-0 backdrop-blur-sm group-hover:translate-y-0 group-hover:opacity-100"
                        onClick={(e) => {
                            e.preventDefault();
                        }}
                        aria-label="Add to cart"
                    >
                        <ShoppingBag className="h-5 w-5 text-foreground" />
                    </button>
                </div>

                {/* Info */}
                <div className="p-6">
                    <h3 className="mb-1 font-serif text-xl text-foreground">
                        {product.name}
                    </h3>
                    <p className="mb-4 text-sm text-muted-foreground">
                        {product.description}
                    </p>
                    <div className="flex items-center gap-2">
                        <span className="text-lg font-medium text-foreground">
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
    );
}
