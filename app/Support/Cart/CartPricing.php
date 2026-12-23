<?php

namespace App\Support\Cart;

use App\Enums\Locale;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;

/**
 * Prices a cart from the current variants: prices, stock and visibility
 * are always read anew, never trusted from the client or the past.
 */
class CartPricing
{
    public function price(?Cart $cart, Locale $locale): PricedCart
    {
        $minOrderTotal = (int) config('shop.min_order_total');

        if ($cart === null) {
            return PricedCart::empty($minOrderTotal);
        }

        $cart->loadMissing([
            'items.variant.product.urls',
            'items.variant.product.media',
            'items.grindOption',
            'promoCode',
        ]);

        $lines = array_values($cart->items
            ->map(fn (CartItem $item): CartLine => $this->line($item, $locale))
            ->all());

        $priced = new PricedCart($lines, $cart->promoCode, null, $minOrderTotal);

        if ($cart->promoCode === null) {
            return $priced;
        }

        return new PricedCart($lines, $cart->promoCode, $cart->promoCode->rejectionFor($priced->subtotal()), $minOrderTotal);
    }

    /**
     * Packs of this variant a buyer may hold in the cart: goods on order
     * are not limited by the stock.
     */
    public static function maxQuantity(ProductVariant $variant): int
    {
        $limit = (int) config('shop.cart.max_quantity');

        return $variant->track_stock && ! $variant->canBeOrdered() ? max(0, min($variant->stock_qty, $limit)) : $limit;
    }

    protected function line(CartItem $item, Locale $locale): CartLine
    {
        $variant = $item->variant;
        $maxQuantity = self::maxQuantity($variant);

        $problem = match (true) {
            ! $variant->is_active || ! $variant->product->isPublishedIn($locale) => CartLine::UNAVAILABLE,
            ! $variant->stockStatus()->isPurchasable() || $maxQuantity === 0 => CartLine::OUT_OF_STOCK,
            $item->quantity > $maxQuantity => CartLine::LIMITED,
            default => null,
        };

        $quantity = min($item->quantity, max($maxQuantity, 1));
        $isPurchasable = $problem !== CartLine::UNAVAILABLE && $problem !== CartLine::OUT_OF_STOCK;

        return new CartLine(
            item: $item,
            quantity: $quantity,
            maxQuantity: $maxQuantity,
            unitPrice: $variant->price,
            problem: $problem,
            quantityOnOrder: $isPurchasable ? $variant->packsOnOrder($quantity) : 0,
        );
    }
}
