import type { BackorderDays } from './cart';

/** Mirrors App\Support\Media\ResponsivePicture::fromMedia(). */
export type PictureData = {
    /** WebP fallback (or the original until conversions are ready). */
    src: string;
    alt: string;
    sources: { type: string; srcset: string }[];
};

export type Link = {
    label: string;
    href: string;
};

/** Mirrors App\Support\Catalog\ProductCards::card(). */
export type ProductCardData = {
    id: number;
    name: string;
    url: string;
    image: PictureData | null;
    /** Kopecks: the cheapest active variant. */
    price: number;
    compareAtPrice: number | null;
    hasPriceRange: boolean;
    badges: { type: 'hit' | 'sale' | 'sca'; label: string }[];
    flavorNotes: FlavorNote[];
    roast: RoastData | null;
    available: boolean;
    /** Sold only on order: no pack is in stock. */
    onOrder: boolean;
    defaultVariant: {
        id: number;
        label: string | null;
        price: number;
        /** The grind a quick add uses; null for goods without grinds. */
        grindId: number | null;
    } | null;
};

export type FlavorNote = {
    label: string;
    color: string | null;
};

export type RoastData = {
    label: string;
    /** 1 (light) – 5 (dark). */
    step: number;
};

export type FacetValue = {
    value: string;
    label: string;
    color: string | null;
    count: number;
    selected: boolean;
    href: string;
};

export type Facet = {
    key: string;
    label: string;
    values: FacetValue[];
};

export type SortValue = 'popular' | 'new' | 'price_asc' | 'price_desc';

/** Mirrors App\Support\Catalog\CategoryNavigation. */
export type CategoryNode = {
    label: string;
    href: string;
    /** Products in the category and its subcategories. */
    count: number;
    /** The page is this category, a landing in it or one of its subcategories. */
    selected: boolean;
    /** The page is this very category. */
    current: boolean;
    /** Only the selected branch is opened. */
    children: CategoryNode[];
};

export type Listing = {
    heading: string;
    intro: string | null;
    /** Sanitized HTML; only on the first page. */
    seoText: string | null;
    /** Every top-level category side by side; href/count/current: the whole catalog. */
    categories: {
        href: string;
        count: number;
        current: boolean;
        items: CategoryNode[];
    };
    subcategories: Link[];
    landingLinks: Link[];
    facets: Facet[];
    inStock: { selected: boolean; count: number; href: string };
    /** Whole hryvnias. min/max: the listing's bounds; url: the state without a price. */
    price: {
        min: number | null;
        max: number | null;
        from: number | null;
        to: number | null;
        url: string;
    };
    activeFilters: Link[];
    sortOptions: { value: SortValue; selected: boolean; href: string }[];
    resetUrl: string;
};

/** Laravel's LengthAwarePaginator as serialized by Inertia::scroll(). */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    next_page_url: string | null;
    prev_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};

export type VariantData = {
    id: number;
    sku: string;
    label: string | null;
    price: number;
    compareAtPrice: number | null;
    discountPercent: number | null;
    /** Kopecks per 100 g / 100 ml; only when there are several pack sizes. */
    unitPrice: { price: number; per: string } | null;
    availability: {
        value: 'in_stock' | 'roast_to_order' | 'on_order' | 'out_of_stock';
        label: string;
    };
    /**
     * Packs beyond the shelf come from the supplier in min–max days; null
     * when the pack can't go on order. inStock: packs on the shelf, sold first.
     */
    onOrder: { days: BackorderDays; inStock: number | null } | null;
};

export type ProductDetails = {
    id: number;
    name: string;
    url: string;
    type: string;
    /** What pack sizes are measured in: grams or millilitres. */
    unit: 'g' | 'ml';
    shortDescription: string | null;
    /** Sanitized HTML. */
    description: string | null;
    images: PictureData[];
    defaultVariantId: number | null;
    variants: VariantData[];
    grindOptions: { id: number; name: string }[];
    /** Coffee only. */
    profile: {
        roast: RoastData | null;
        scaScore: string | null;
        scales: { key: string; value: number }[];
        flavorNotes: FlavorNote[];
    } | null;
    facts: { key: string; value: string }[];
    food: FoodInfo | null;
    brewMethods: string[];
    category: { name: string; url: string } | null;
};

/** Mirrors App\Http\Controllers\Storefront\ProductController::food(). */
export type FoodInfo = {
    ingredients: string | null;
    allergens: string | null;
    /** Formatted rows: "2350 кДж / 566 ккал", "41 г". */
    nutrition: { key: string; value: string }[];
    /** "100 г" or "100 мл". */
    nutritionPer: string;
    storageConditions: string | null;
    shelfLife: string | null;
    manufacturer: string | null;
};

/** The shared `navigation` prop. */
export type Navigation = {
    categories: Link[];
    pages: Link[];
};
