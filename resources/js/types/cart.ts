import type { PictureData } from './catalog';

/** Why a cart line can't be bought as added (App\Support\Cart\CartLine). */
export type CartLineProblem = 'unavailable' | 'out_of_stock' | 'limited';

/** A cart line priced by the server; money in kopecks. */
export type CartLine = {
    id: number;
    name: string;
    /** Null when the product is no longer sold. */
    url: string | null;
    image: PictureData | null;
    /** "250 г", "500 мл". */
    size: string | null;
    grind: string | null;
    unitPrice: number;
    /** Packs that can be bought (cut to the stock left). */
    quantity: number;
    maxQuantity: number;
    /** 0 for lines that can't be bought. */
    total: number;
    problem: CartLineProblem | null;
    /**
     * Packs of `quantity` brought from the supplier in min–max days; the
     * manager calls about their price. Null when all are in stock.
     */
    onOrder: { quantity: number; days: BackorderDays } | null;
};

/** How long goods on order take: "3–6 days" (App\Support\Orders\BackorderTime). */
export type BackorderDays = { min: number; max: number };

/** The shared `cart` prop (App\Support\Cart\CartData). */
export type Cart = {
    count: number;
    lines: CartLine[];
    subtotal: number;
    discount: number;
    /** Goods after the discount; delivery is paid to the carrier. */
    total: number;
    /** The entered code and why it gives no discount now (null when it does). */
    promo: { code: string; error: string | null } | null;
    minOrder: { total: number; remaining: number };
    canCheckOut: boolean;
    /**
     * Packs on order and the longest supply time; canShipInParts: some goods
     * are in stock and may be sent at once. Null when everything is in stock.
     */
    onOrder: {
        quantity: number;
        days: BackorderDays;
        canShipInParts: boolean;
    } | null;
};
