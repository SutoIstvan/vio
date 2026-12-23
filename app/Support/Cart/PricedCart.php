<?php

namespace App\Support\Cart;

use App\Models\PromoCode;
use App\Support\NovaPoshta\ParcelDetails;

/**
 * The single calculation of a cart, shared by the cart drawer, the cart
 * page and (stage 3) checkout and the order: goods, promo discount, and
 * the minimum order. Delivery is paid by the buyer to the carrier and is
 * not part of these totals.
 */
final readonly class PricedCart
{
    /**
     * @param  list<CartLine>  $lines
     */
    public function __construct(
        public array $lines,
        public ?PromoCode $promoCode,
        /** Why the entered code gives no discount now; null when it does. */
        public ?string $promoError,
        public int $minOrderTotal,
    ) {}

    public static function empty(int $minOrderTotal): self
    {
        return new self([], null, null, $minOrderTotal);
    }

    /**
     * Packs in the cart, for the header badge.
     */
    public function count(): int
    {
        return array_sum(array_map(fn (CartLine $line): int => $line->quantity, $this->lines));
    }

    /**
     * Packs to be brought from the supplier: they ship in a few days, and
     * the manager calls about their price and availability.
     */
    public function quantityOnOrder(): int
    {
        return array_sum(array_map(fn (CartLine $line): int => $line->quantityOnOrder, $this->lines));
    }

    /**
     * Whether the buyer may have the goods in stock sent at once and the
     * goods on order later, as a second parcel.
     */
    public function canShipInParts(): bool
    {
        if ($this->quantityOnOrder() === 0) {
            return false;
        }

        foreach ($this->lines as $line) {
            if ($line->isPurchasable() && $line->quantityAvailableNow() > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Goods that can be bought, in kopecks.
     */
    public function subtotal(): int
    {
        return array_sum(array_map(fn (CartLine $line): int => $line->total(), $this->lines));
    }

    public function discount(): int
    {
        return $this->promoCode !== null && $this->promoError === null
            ? $this->promoCode->discountFor($this->subtotal())
            : 0;
    }

    /**
     * The parcel these goods make, packaging included, grams.
     */
    public function shippingWeightGrams(): int
    {
        return ParcelDetails::weightOf(array_map(
            fn (CartLine $line): array => [$line->item->variant->shipping_weight_grams, $line->isPurchasable() ? $line->quantity : 0],
            $this->lines,
        ));
    }

    /**
     * What the buyer pays for the goods (delivery comes on top).
     */
    public function total(): int
    {
        return $this->subtotal() - $this->discount();
    }

    /**
     * How much more to add to reach the minimum order.
     */
    public function remainingToMinimum(): int
    {
        return max(0, $this->minOrderTotal - $this->total());
    }

    /**
     * Whether the cart may go to checkout.
     */
    public function canCheckOut(): bool
    {
        return $this->subtotal() > 0 && $this->remainingToMinimum() === 0;
    }
}
