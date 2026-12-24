<?php

namespace App\Support\Cart;

use App\Enums\Locale;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GrindOption;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use Illuminate\Validation\ValidationException;

/**
 * Changes to a cart. Rejections are validation errors in the visitor's
 * language, shown next to the button that caused them.
 */
class CartService
{
    public function __construct(protected CartPricing $pricing) {}

    /**
     * Add packs of a variant (in a grind, for coffee); the same pack in the
     * same grind adds up in one line, never beyond the stock.
     *
     * @throws ValidationException
     */
    public function add(Cart $cart, ProductVariant $variant, ?int $grindId, int $quantity, Locale $locale): CartItem
    {
        $grind = $this->check($variant, $grindId, $locale);

        /** @var CartItem $item */
        $item = $cart->items()->firstOrNew([
            'product_variant_id' => $variant->id,
            'grind_option_id' => $grind?->id,
        ], ['quantity' => 0]);

        $item->quantity = min($item->quantity + $quantity, CartPricing::maxQuantity($variant));
        $item->save();
        $this->touch($cart, $locale);

        return $item;
    }

    /**
     * Whether a pack may be sold in this grind now; nothing is saved.
     *
     * @return GrindOption|null The chosen grind, for coffee sold in grinds.
     *
     * @throws ValidationException
     */
    public function check(ProductVariant $variant, ?int $grindId, Locale $locale): ?GrindOption
    {
        $variant->loadMissing('product.grindOptions');

        if (! $variant->is_active || ! $variant->product->isPublishedIn($locale)) {
            throw ValidationException::withMessages(['variant_id' => __('storefront.cart.errors.unavailable')]);
        }

        if (! $variant->stockStatus()->isPurchasable() || CartPricing::maxQuantity($variant) === 0) {
            throw ValidationException::withMessages(['variant_id' => __('storefront.cart.errors.out_of_stock')]);
        }

        return $this->grind($variant, $grindId);
    }

    /**
     * @throws ValidationException
     */
    public function updateQuantity(CartItem $item, int $quantity, Locale $locale): void
    {
        $maxQuantity = CartPricing::maxQuantity($item->variant);

        if ($maxQuantity === 0) {
            throw ValidationException::withMessages(['quantity' => __('storefront.cart.errors.out_of_stock')]);
        }

        $item->update(['quantity' => min($quantity, $maxQuantity)]);
        $this->touch($item->cart, $locale);
    }

    public function remove(CartItem $item, Locale $locale): void
    {
        $item->delete();
        $this->touch($item->cart, $locale);
    }

    /**
     * Remember a code that exists; whether it applies to the current goods
     * is checked on every calculation.
     *
     * @throws ValidationException
     */
    public function applyPromoCode(Cart $cart, string $code, Locale $locale): void
    {
        $promoCode = PromoCode::findByCode($code);

        if ($promoCode === null) {
            throw ValidationException::withMessages(['code' => __('storefront.cart.promo.errors.invalid')]);
        }

        $subtotal = $this->pricing->price($cart, $locale)->subtotal();

        if (($rejection = $promoCode->rejectionFor($subtotal)) !== null) {
            throw ValidationException::withMessages(['code' => $rejection]);
        }

        $cart->promoCode()->associate($promoCode);
        $this->touch($cart, $locale);
    }

    public function removePromoCode(Cart $cart, Locale $locale): void
    {
        $cart->promoCode()->dissociate();
        $this->touch($cart, $locale);
    }

    /**
     * Move a guest cart into the cart of the user who just signed in.
     */
    public function merge(Cart $guest, Cart $target): void
    {
        foreach ($guest->items as $item) {
            /** @var CartItem $line */
            $line = $target->items()->firstOrNew([
                'product_variant_id' => $item->product_variant_id,
                'grind_option_id' => $item->grind_option_id,
            ], ['quantity' => 0]);

            $line->quantity = min($line->quantity + $item->quantity, (int) config('shop.cart.max_quantity'));
            $line->save();
        }

        if ($target->promo_code_id === null && $guest->promo_code_id !== null) {
            $target->promo_code_id = $guest->promo_code_id;
        }

        $target->touch();
        $guest->delete();
    }

    /**
     * The grind of a coffee line: required for coffee sold in grinds, none
     * for anything else.
     *
     * @throws ValidationException
     */
    protected function grind(ProductVariant $variant, ?int $grindId): ?GrindOption
    {
        $grinds = $variant->product->type->isGrindable() ? $variant->product->grindOptions : collect();

        if ($grinds->isEmpty()) {
            return null;
        }

        return $grinds->firstWhere('id', $grindId)
            ?? throw ValidationException::withMessages(['grind_option_id' => __('storefront.cart.errors.grind')]);
    }

    protected function touch(Cart $cart, Locale $locale): void
    {
        $cart->locale = $locale->value;
        $cart->touch();
        $cart->unsetRelation('items');
    }
}
