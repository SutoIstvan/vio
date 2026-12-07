<?php

namespace App\Actions\Orders;

use App\Enums\Locale;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\Cart\CartLine;
use App\Support\Cart\CartPricing;
use App\Support\Cart\PricedCart;
use App\Support\Money;
use App\Support\Orders\CheckoutDetails;
use App\Support\Orders\OrderStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns the cart into an order, in one transaction: the cart is priced
 * anew with the packs locked, stock is written off, the promo code is
 * counted, the lines are copied, and the cart is gone.
 */
class PlaceOrder
{
    public function __construct(protected CartPricing $pricing, protected OrderStateMachine $stateMachine) {}

    /**
     * @param  array{ip?: string|null, user_agent?: string|null}  $client
     *
     * @throws ValidationException when the cart can't be ordered as it is
     */
    public function handle(Cart $cart, CheckoutDetails $details, Locale $locale, ?User $user = null, array $client = []): Order
    {
        return DB::transaction(function () use ($cart, $details, $locale, $user, $client): Order {
            // A second submit of the same cart waits here, then finds it gone.
            $cart = Cart::query()->lockForUpdate()->find($cart->id) ?? throw self::reject('empty');

            ProductVariant::query()
                ->whereKey($cart->items()->pluck('product_variant_id'))
                ->lockForUpdate()
                ->get();

            $priced = $this->pricing->price($cart, $locale);
            $this->ensureOrderable($priced, $details->expectedTotal);
            $promoCode = $this->usePromoCode($priced);

            $order = Order::create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user?->id,
                'locale' => $locale,
                'status' => $details->paymentMethod->initialOrderStatus(),
                'payment_status' => $details->paymentMethod->initialPaymentStatus(),
                'payment_method' => $details->paymentMethod,
                'delivery_method' => $details->deliveryMethod,
                'first_name' => $details->firstName,
                'last_name' => $details->lastName,
                'middle_name' => $details->middleName,
                'phone' => $details->phone,
                'email' => $details->email,
                'comment' => $details->comment,
                'do_not_call' => $details->doNotCall,
                'subtotal' => $priced->subtotal(),
                'discount_total' => $priced->discount(),
                'total' => $priced->total(),
                'promo_code_id' => $promoCode?->id,
                'promo_code' => $promoCode?->code,
                'np_city_name' => $details->city,
                'np_warehouse_name' => $details->deliveryMethod->toPickupPoint() ? $details->warehouse : null,
                'np_street_name' => $details->deliveryMethod->toPickupPoint() ? null : $details->street,
                'np_house' => $details->deliveryMethod->toPickupPoint() ? null : $details->house,
                'np_flat' => $details->deliveryMethod->toPickupPoint() ? null : $details->flat,
                'ip' => $client['ip'] ?? null,
                'user_agent' => isset($client['user_agent']) ? Str::limit($client['user_agent'], 500, '') : null,
            ]);

            foreach ($priced->lines as $line) {
                $this->copyLine($order, $line);
            }

            $this->stateMachine->start($order);
            $cart->delete();

            return $order;
        });
    }

    /**
     * Every line must be bought as the buyer saw it, for the total they
     * saw, and the goods must reach the minimum order.
     *
     * @throws ValidationException
     */
    protected function ensureOrderable(PricedCart $cart, int $expectedTotal): void
    {
        if ($cart->lines === []) {
            throw self::reject('empty');
        }

        foreach ($cart->lines as $line) {
            if ($line->problem !== null) {
                throw self::reject('cart_changed');
            }
        }

        // A price, the stock or the promo code changed since the page was shown.
        if ($cart->total() !== $expectedTotal) {
            throw self::reject('cart_changed');
        }

        if (! $cart->canCheckOut()) {
            throw self::reject('min_order', ['amount' => Money::format($cart->minOrderTotal)]);
        }
    }

    /**
     * The code that gives the discount, counted as used; null when the
     * cart has none or it gives no discount now.
     *
     * @throws ValidationException
     */
    protected function usePromoCode(PricedCart $cart): ?PromoCode
    {
        if ($cart->promoCode === null || $cart->promoError !== null || $cart->discount() === 0) {
            return null;
        }

        $promoCode = PromoCode::query()->lockForUpdate()->find($cart->promoCode->id);

        // Used up or switched off since the cart was shown.
        if ($promoCode === null || $promoCode->rejectionFor($cart->subtotal()) !== null) {
            throw self::reject('cart_changed');
        }

        $promoCode->increment('used_count');

        return $promoCode;
    }

    protected function copyLine(Order $order, CartLine $line): void
    {
        $item = $line->item;
        $variant = $item->variant;

        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->getTranslations('name'),
            'sku' => $variant->sku,
            'size_label' => $variant->sizeLabel(),
            'grind_name' => $item->grindOption?->getTranslations('name'),
            'unit_price' => $line->unitPrice,
            'quantity' => $line->quantity,
            'total' => $line->total(),
        ]);

        if ($variant->track_stock) {
            $variant->decrement('stock_qty', $line->quantity);
        }
    }

    /**
     * @param  array<string, string>  $replace
     */
    protected static function reject(string $reason, array $replace = []): ValidationException
    {
        return ValidationException::withMessages([
            'cart' => __("storefront.checkout.errors.{$reason}", $replace),
        ]);
    }
}
