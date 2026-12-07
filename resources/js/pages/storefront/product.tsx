import { Head, Link } from '@inertiajs/react';
import {
    Award,
    Check,
    ChevronDown,
    ChevronLeft,
    Heart,
    Leaf,
    Minus,
    Plus,
    Recycle,
    Star,
} from 'lucide-react';
import { useState } from 'react';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { home } from '@/routes';

type ProductDetails = {
    id: string;
    name: string;
    tagline: string;
    description: string;
    price: number;
    originalPrice: number | null;
    image: string;
    sizes: string[];
    details: string;
    howToUse: string;
    ingredients: string;
    delivery: string;
};

const DELIVERY =
    'Free standard shipping on orders over $50. Express shipping available at checkout. All orders ship within 1-2 business days. Returns accepted within 30 days of purchase if product is unused and sealed.';

const products: Record<string, ProductDetails> = {
    'radiance-serum': {
        id: 'radiance-serum',
        name: 'Radiance Serum',
        tagline: 'Illuminate your natural glow',
        description:
            "A lightweight, fast-absorbing serum infused with Vitamin C and botanical extracts. Designed to brighten, even skin tone, and reveal your skin's natural radiance.",
        price: 68,
        originalPrice: null,
        image: '/images/products/serum.jpg',
        sizes: ['30ml', '50ml'],
        details:
            'Our Radiance Serum combines 15% stabilized Vitamin C with rosehip seed oil and sea buckthorn extract. The formula is designed to penetrate deep into the skin, targeting dark spots and uneven tone while protecting against environmental stressors. Suitable for all skin types, this serum is your daily dose of luminosity.',
        howToUse:
            'Apply 3-4 drops to cleansed face and neck morning and evening. Gently pat into skin until absorbed. Follow with your favorite Vio moisturizer. For best results, use consistently for 4-6 weeks.',
        ingredients:
            'Aqua, Ascorbic Acid (Vitamin C), Rosa Canina Seed Oil, Hippophae Rhamnoides Oil, Glycerin, Niacinamide, Tocopherol (Vitamin E), Ferulic Acid, Aloe Barbadensis Leaf Juice, Citrus Aurantium Dulcis Peel Oil, Lavandula Angustifolia Oil.',
        delivery: DELIVERY,
    },
    'hydra-cream': {
        id: 'hydra-cream',
        name: 'Hydra Cream',
        tagline: 'Deep moisture, lasting comfort',
        description:
            'A rich yet lightweight moisturizer that delivers intense hydration without heaviness. Formulated with hyaluronic acid and botanical butters for all-day nourishment.',
        price: 54,
        originalPrice: null,
        image: '/images/products/moisturizer.jpg',
        sizes: ['50ml', '100ml'],
        details:
            'Hydra Cream features multi-weight hyaluronic acid to hydrate at every level of the skin. Shea butter and jojoba oil lock in moisture while squalane provides a silky, non-greasy finish. Perfect for normal to dry skin seeking lasting comfort.',
        howToUse:
            'After cleansing and serum, apply a small amount to face and neck. Massage gently in upward motions. Use morning and evening as the final step of your skincare routine.',
        ingredients:
            'Aqua, Butyrospermum Parkii Butter, Simmondsia Chinensis Seed Oil, Sodium Hyaluronate, Squalane, Glycerin, Cetearyl Alcohol, Calendula Officinalis Extract, Chamomilla Recutita Extract, Tocopherol.',
        delivery: DELIVERY,
    },
    'gentle-cleanser': {
        id: 'gentle-cleanser',
        name: 'Gentle Cleanser',
        tagline: 'Cleanse without compromise',
        description:
            "A soothing botanical wash that removes impurities while respecting your skin's natural balance. Perfect for sensitive skin and daily use.",
        price: 38,
        originalPrice: 48,
        image: '/images/products/cleanser.jpg',
        sizes: ['150ml', '250ml'],
        details:
            'Our Gentle Cleanser uses coconut-derived surfactants that cleanse effectively without stripping. Enriched with chamomile, oat extract, and aloe vera, it calms and soothes as it cleanses. pH-balanced and dermatologist tested for sensitive skin.',
        howToUse:
            'Wet face with lukewarm water. Apply a small amount to fingertips and massage onto face in circular motions. Rinse thoroughly. Use morning and evening.',
        ingredients:
            'Aqua, Coco-Glucoside, Glycerin, Avena Sativa Kernel Extract, Aloe Barbadensis Leaf Juice, Chamomilla Recutita Extract, Panthenol, Allantoin, Citric Acid, Benzyl Alcohol, Potassium Sorbate.',
        delivery: DELIVERY,
    },
    'renewal-oil': {
        id: 'renewal-oil',
        name: 'Renewal Oil',
        tagline: 'Nourish deeply, glow eternally',
        description:
            'A luxurious blend of precious botanical oils that deeply nourish and restore skin overnight. Wake up to softer, more supple skin.',
        price: 72,
        originalPrice: null,
        image: '/images/products/oil.jpg',
        sizes: ['30ml', '50ml'],
        details:
            'Renewal Oil combines argan, rosehip, and marula oils with vitamin E for intensive overnight nourishment. This dry oil absorbs quickly, leaving skin soft without residue. Ideal for mature or dehydrated skin seeking restoration.',
        howToUse:
            'Apply 4-6 drops to palms and warm between hands. Press gently onto face and neck as the final step of your evening routine. Can also be mixed with moisturizer for added hydration.',
        ingredients:
            'Argania Spinosa Kernel Oil, Rosa Canina Seed Oil, Sclerocarya Birrea Seed Oil, Tocopherol, Rosa Damascena Flower Oil, Lavandula Angustifolia Oil, Helianthus Annuus Seed Oil, Limonene, Linalool.',
        delivery: DELIVERY,
    },
};

const benefits = [
    { icon: Leaf, label: '100% Natural' },
    { icon: Heart, label: 'Cruelty-Free' },
    { icon: Recycle, label: 'Eco-Friendly' },
    { icon: Award, label: 'Expert Approved' },
];

type AccordionSection = 'details' | 'howToUse' | 'ingredients' | 'delivery';

export default function Product({ id }: { id: string }) {
    // Only a few products have full details so far; others fall back.
    const product = products[id] ?? products['radiance-serum'];

    const [selectedSize, setSelectedSize] = useState(product.sizes[0]);
    const [quantity, setQuantity] = useState(1);
    const [openAccordion, setOpenAccordion] = useState<AccordionSection | null>(
        'details',
    );
    const [isAdded, setIsAdded] = useState(false);

    const toggleAccordion = (section: AccordionSection) => {
        setOpenAccordion(openAccordion === section ? null : section);
    };

    const handleAddToCart = () => {
        setIsAdded(true);
        setTimeout(() => setIsAdded(false), 2000);
    };

    const accordionItems: {
        key: AccordionSection;
        title: string;
        content: string;
    }[] = [
        { key: 'details', title: 'Details', content: product.details },
        { key: 'howToUse', title: 'How to Use', content: product.howToUse },
        {
            key: 'ingredients',
            title: 'Ingredients',
            content: product.ingredients,
        },
        {
            key: 'delivery',
            title: 'Delivery & Returns',
            content: product.delivery,
        },
    ];

    return (
        <>
            <Head title={product.name} />
            <main className="min-h-screen">
                <Header />

                <div className="pt-28 pb-20">
                    <div className="mx-auto max-w-7xl px-6 lg:px-8">
                        {/* Back Link */}
                        <Link
                            href={home()}
                            className="vio-transition mb-8 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ChevronLeft className="h-4 w-4" />
                            Back to Shop
                        </Link>

                        <div className="grid gap-12 lg:grid-cols-2 lg:gap-20">
                            {/* Product Image */}
                            <div className="vio-shadow relative aspect-square overflow-hidden rounded-3xl bg-card">
                                <img
                                    src={product.image}
                                    alt={product.name}
                                    fetchPriority="high"
                                    className="absolute inset-0 h-full w-full object-cover"
                                />
                            </div>

                            {/* Product Info */}
                            <div className="flex flex-col">
                                {/* Header */}
                                <div className="mb-8">
                                    <span className="mb-2 block text-sm tracking-[0.3em] text-primary uppercase">
                                        Vio Essentials
                                    </span>
                                    <h1 className="mb-3 font-serif text-4xl text-foreground md:text-5xl">
                                        {product.name}
                                    </h1>
                                    <p className="mb-4 text-lg text-muted-foreground italic">
                                        {product.tagline}
                                    </p>

                                    {/* Rating */}
                                    <div className="mb-4 flex items-center gap-2">
                                        <div className="flex">
                                            {[1, 2, 3, 4, 5].map((star) => (
                                                <Star
                                                    key={star}
                                                    className="h-4 w-4 fill-primary text-primary"
                                                />
                                            ))}
                                        </div>
                                        <span className="text-sm text-muted-foreground">
                                            (128 reviews)
                                        </span>
                                    </div>

                                    <p className="leading-relaxed text-foreground/80">
                                        {product.description}
                                    </p>
                                </div>

                                {/* Price */}
                                <div className="mb-8 flex items-center gap-3">
                                    <span className="text-3xl font-medium text-foreground">
                                        ${product.price}
                                    </span>
                                    {product.originalPrice && (
                                        <span className="text-xl text-muted-foreground line-through">
                                            ${product.originalPrice}
                                        </span>
                                    )}
                                </div>

                                {/* Size Selector */}
                                <div className="mb-6">
                                    <p className="mb-3 block text-sm font-medium text-foreground">
                                        Size
                                    </p>
                                    <div className="flex gap-3">
                                        {product.sizes.map((size) => (
                                            <button
                                                key={size}
                                                type="button"
                                                onClick={() =>
                                                    setSelectedSize(size)
                                                }
                                                aria-pressed={
                                                    selectedSize === size
                                                }
                                                className={`vio-transition vio-shadow rounded-full px-6 py-3 text-sm ${
                                                    selectedSize === size
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'bg-card text-foreground hover:bg-card/80'
                                                }`}
                                            >
                                                {size}
                                            </button>
                                        ))}
                                    </div>
                                </div>

                                {/* Quantity Selector */}
                                <div className="mb-8">
                                    <p className="mb-3 block text-sm font-medium text-foreground">
                                        Quantity
                                    </p>
                                    <div className="vio-shadow inline-flex items-center gap-4 rounded-full bg-card px-2 py-2">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setQuantity(
                                                    Math.max(1, quantity - 1),
                                                )
                                            }
                                            className="vio-transition flex h-10 w-10 items-center justify-center rounded-full bg-background text-foreground/60 hover:text-foreground"
                                            aria-label="Decrease quantity"
                                        >
                                            <Minus className="h-4 w-4" />
                                        </button>
                                        <span className="w-8 text-center font-medium text-foreground">
                                            {quantity}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setQuantity(quantity + 1)
                                            }
                                            className="vio-transition flex h-10 w-10 items-center justify-center rounded-full bg-background text-foreground/60 hover:text-foreground"
                                            aria-label="Increase quantity"
                                        >
                                            <Plus className="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>

                                {/* Add to Cart Buttons */}
                                <div className="mb-10 flex flex-col gap-4 sm:flex-row">
                                    <button
                                        type="button"
                                        onClick={handleAddToCart}
                                        className={`vio-transition vio-shadow inline-flex flex-1 items-center justify-center gap-2 rounded-full px-8 py-4 text-sm tracking-wide ${
                                            isAdded
                                                ? 'bg-primary/80 text-primary-foreground'
                                                : 'bg-primary text-primary-foreground hover:bg-primary/90'
                                        }`}
                                    >
                                        {isAdded ? (
                                            <>
                                                <Check className="h-4 w-4" />
                                                Added to Cart
                                            </>
                                        ) : (
                                            'Add to Cart'
                                        )}
                                    </button>
                                    <button
                                        type="button"
                                        className="vio-transition inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-foreground/20 bg-transparent px-8 py-4 text-sm tracking-wide text-foreground hover:bg-foreground/5"
                                    >
                                        Buy Now
                                    </button>
                                </div>

                                {/* Benefits */}
                                <div className="mb-10 grid grid-cols-2 gap-4 sm:grid-cols-4">
                                    {benefits.map((benefit) => (
                                        <div
                                            key={benefit.label}
                                            className="vio-shadow flex flex-col items-center gap-2 rounded-md bg-transparent p-4"
                                        >
                                            <benefit.icon className="h-5 w-5 text-primary" />
                                            <span className="text-center text-xs text-muted-foreground">
                                                {benefit.label}
                                            </span>
                                        </div>
                                    ))}
                                </div>

                                {/* Accordion */}
                                <div className="border-t border-border/50">
                                    {accordionItems.map((item) => (
                                        <div
                                            key={item.key}
                                            className="border-b border-border/50"
                                        >
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    toggleAccordion(item.key)
                                                }
                                                aria-expanded={
                                                    openAccordion === item.key
                                                }
                                                className="flex w-full items-center justify-between py-5 text-left"
                                            >
                                                <span className="font-medium text-foreground">
                                                    {item.title}
                                                </span>
                                                <ChevronDown
                                                    className={`vio-transition h-5 w-5 text-muted-foreground ${
                                                        openAccordion ===
                                                        item.key
                                                            ? 'rotate-180'
                                                            : ''
                                                    }`}
                                                />
                                            </button>
                                            <div
                                                className={`vio-transition overflow-hidden ${
                                                    openAccordion === item.key
                                                        ? 'max-h-96 pb-5'
                                                        : 'max-h-0'
                                                }`}
                                            >
                                                <p className="text-sm leading-relaxed text-muted-foreground">
                                                    {item.content}
                                                </p>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <Footer />
            </main>
        </>
    );
}
