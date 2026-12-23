<?php

namespace App\Actions\Orders;

use App\Enums\Locale;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\Cart\CartLine;
use App\Support\Cart\CartPricing;
use App\Support\Cart\PricedCart;
use App\Support\Money;
use App\Support\Orders\BackorderTime;
use App\Support\Orders\CheckoutDetails;
use App\Support\Orders\OrderStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns the cart into an order, in one transaction: the cart is priced
 * anew with the packs locked, stock is written off, the promo code is
 * counted, the lines are copied, and the cart is gone.
 *
 * Goods on order wait for the supplier in an "awaiting stock" order, and
 * the manager calls the buyer about their price and availability. When
 * the buyer wants the goods in stock sent at once, those go to the order
 * placed and the goods on order to a second one, its child.
 *
 * @phpstan-type Piece array{line: CartLine, quantity: int, onOrder: bool}
 */
class PlaceOrder
{
    public function __construct(protected CartPricing $pricing, protected OrderStateMachine $stateMachine) {}

    /**
     * @param  array{ip?: string|null, user_agent?: string|null}  $client
     * @return Order the order placed (with the goods in stock, when split)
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
            $this->ensureOrderable($priced, $details);
            $promoCode = $this->usePromoCode($priced);

            $parcels = $this->parcels($priced, $details->shipInParts);
            $discounts = self::shareDiscount($priced->discount(), $priced->subtotal(), $parcels);
            $attributes = $this->customerAttributes($details, $locale, $user, $client);
            $order = null;

            foreach ($parcels as $index => $pieces) {
                $placed = $this->createOrder($pieces, $discounts[$index], $attributes, $details, $promoCode, $order);
                $order ??= $placed;
            }

            $cart->delete();

            /** @var Order $order */
            return $order;
        });
    }

    /**
     * Every line must be bought as the buyer saw it, for the total they
     * saw, with the goods on order they agreed to wait for, and the goods
     * must reach the minimum order.
     *
     * @throws ValidationException
     */
    protected function ensureOrderable(PricedCart $cart, CheckoutDetails $details): void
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
        if ($cart->total() !== $details->expectedTotal || $cart->quantityOnOrder() !== $details->expectedQuantityOnOrder) {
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

    /**
     * The goods of each order to place: the packs of every line, split into
     * those on the shelf and those on order; two orders when the buyer has
     * the goods in stock sent at once.
     *
     * @return non-empty-list<list<Piece>>
     */
    protected function parcels(PricedCart $cart, bool $shipInParts): array
    {
        $pieces = [];

        foreach ($cart->lines as $line) {
            if ($line->quantityAvailableNow() > 0) {
                $pieces[] = ['line' => $line, 'quantity' => $line->quantityAvailableNow(), 'onOrder' => false];
            }

            if ($line->quantityOnOrder > 0) {
                $pieces[] = ['line' => $line, 'quantity' => $line->quantityOnOrder, 'onOrder' => true];
            }
        }

        if (! $shipInParts || ! $cart->canShipInParts()) {
            return [$pieces];
        }

        return [
            array_values(array_filter($pieces, fn (array $piece): bool => ! $piece['onOrder'])),
            array_values(array_filter($pieces, fn (array $piece): bool => $piece['onOrder'])),
        ];
    }

    /**
     * The promo discount shared between the orders in proportion to their
     * goods; the last order takes what rounding leaves.
     *
     * @param  non-empty-list<list<Piece>>  $parcels
     * @return non-empty-list<int>
     */
    protected static function shareDiscount(int $discount, int $subtotal, array $parcels): array
    {
        $shares = [];
        $left = $discount;
        $last = count($parcels) - 1;

        foreach ($parcels as $index => $pieces) {
            $share = $index === $last || $subtotal === 0 ? $left : intdiv($discount * self::subtotalOf($pieces), $subtotal);
            $shares[] = $share;
            $left -= $share;
        }

        return $shares;
    }

    /**
     * Who ordered, where to, how they pay: the same in every order placed.
     *
     * @param  array{ip?: string|null, user_agent?: string|null}  $client
     * @return array<string, mixed>
     */
    protected function customerAttributes(CheckoutDetails $details, Locale $locale, ?User $user, array $client): array
    {
        return [
            'user_id' => $user?->id,
            'locale' => $locale,
            'payment_status' => $details->paymentMethod->initialPaymentStatus(),
            'payment_method' => $details->paymentMethod,
            'delivery_method' => $details->deliveryMethod,
            'first_name' => $details->firstName,
            'last_name' => $details->lastName,
            'middle_name' => $details->middleName,
            'phone' => $details->phone,
            'email' => $details->email,
            'comment' => $details->comment,
            'np_city_ref' => $details->cityRef,
            'np_city_name' => $details->city,
            'np_warehouse_ref' => $details->warehouseRef,
            'np_warehouse_name' => $details->warehouse,
            'np_street_ref' => $details->streetRef,
            'np_street_name' => $details->street,
            'np_house' => $details->house,
            'np_flat' => $details->flat,
            'ip' => $client['ip'] ?? null,
            'user_agent' => isset($client['user_agent']) ? Str::limit($client['user_agent'], 500, '') : null,
        ];
    }

    /**
     * @param  list<Piece>  $pieces
     * @param  array<string, mixed>  $attributes
     */
    protected function createOrder(array $pieces, int $discount, array $attributes, CheckoutDetails $details, ?PromoCode $promoCode, ?Order $parent): Order
    {
        $subtotal = self::subtotalOf($pieces);
        $discount = min($discount, $subtotal);
        $backorderDays = self::backorderDaysOf($pieces);

        $order = Order::create([
            ...$attributes,
            'uuid' => (string) Str::uuid(),
            'parent_id' => $parent?->id,
            'status' => $backorderDays === null ? $details->paymentMethod->initialOrderStatus() : OrderStatus::AwaitingStock,
            'backorder_days' => $backorderDays,
            // The manager always calls about the price and availability of goods on order.
            'do_not_call' => $backorderDays === null && $details->doNotCall,
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'total' => $subtotal - $discount,
            // The code is counted once: by the first order; the second only names it.
            'promo_code_id' => $parent === null ? $promoCode?->id : null,
            'promo_code' => $promoCode?->code,
        ]);

        foreach ($pieces as $piece) {
            $this->copyPiece($order, $piece);
        }

        $this->stateMachine->start($order);

        return $order;
    }

    /**
     * @param  Piece  $piece
     */
    protected function copyPiece(Order $order, array $piece): void
    {
        $line = $piece['line'];
        $item = $line->item;
        $variant = $item->variant;

        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->getTranslations('name'),
            'sku' => $variant->sku,
            'size_label' => $variant->sizeLabel(),
            'grind_name' => $item->grindOption?->getTranslations('name'),
            'unit_price' => $line->unitPrice,
            'quantity' => $piece['quantity'],
            'is_backorder' => $piece['onOrder'],
            'total' => $line->unitPrice * $piece['quantity'],
        ]);

        // Packs on order take the stock below zero: what is owed to buyers.
        if ($variant->track_stock) {
            $variant->decrement('stock_qty', $piece['quantity']);
        }
    }

    /**
     * @param  list<Piece>  $pieces
     */
    protected static function subtotalOf(array $pieces): int
    {
        return array_sum(array_map(fn (array $piece): int => $piece['line']->unitPrice * $piece['quantity'], $pieces));
    }

    /**
     * The days promised for the goods on order; null when all are in stock.
     *
     * @param  list<Piece>  $pieces
     */
    protected static function backorderDaysOf(array $pieces): ?int
    {
        foreach ($pieces as $piece) {
            if ($piece['onOrder']) {
                return BackorderTime::maxDays();
            }
        }

        return null;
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
