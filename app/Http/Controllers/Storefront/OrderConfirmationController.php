<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Orders\BackorderTime;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

/**
 * "Thank you" page of a placed order (noindex). Shown only to the browser
 * that placed it or to its signed-in owner: the address alone gives no
 * access to someone's name, phone and address.
 *
 * @phpstan-type OrderLines list<array{id: int, name: string, size: string|null, grind: string|null, unitPrice: int, quantity: int, total: int, onOrder: bool}>
 */
class OrderConfirmationController extends Controller
{
    /** Session list of order uuids placed in this browser. */
    public const string SESSION_KEY = 'checkout.orders';

    public function __invoke(Request $request, Order $order): Response
    {
        $placedHere = in_array($order->uuid, $request->session()->get(self::SESSION_KEY, []), true);
        $isOwner = $order->user_id !== null && $order->user_id === $request->user()?->getAuthIdentifier();

        abort_unless($placedHere || $isOwner, 404);

        $locale = Locale::current();
        $order->load(['items', 'children.items']);

        Head::title(__('seo.checkout.confirmation', ['number' => $order->number]));

        return Inertia::render('storefront/order-confirmation', [
            'order' => [
                'number' => $order->number,
                'status' => $order->status->value,
                'paymentMethod' => $order->payment_method->value,
                'deliveryMethod' => $order->delivery_method->value,
                'customer' => [
                    'name' => $order->customerName(),
                    'phone' => $order->phone,
                    'email' => $order->email,
                ],
                'address' => $order->deliveryAddress(),
                'doNotCall' => $order->do_not_call,
                'lines' => $this->lines($order, $locale),
                'subtotal' => $order->subtotal,
                'discount' => $order->discount_total,
                'promoCode' => $order->promo_code,
                'total' => $order->total,
                'onOrderDays' => $this->onOrderDays($order),
                // The goods on order, split off to be sent later as a separate order.
                'parts' => $order->children->map(fn (Order $part): array => [
                    'number' => $part->number,
                    'status' => $part->status->value,
                    'lines' => $this->lines($part, $locale),
                    'subtotal' => $part->subtotal,
                    'discount' => $part->discount_total,
                    'total' => $part->total,
                    'onOrderDays' => $this->onOrderDays($part),
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * When its goods on order ship: "3–6 days"; null when all were in stock.
     *
     * @return array{min: int, max: int}|null
     */
    protected function onOrderDays(Order $order): ?array
    {
        if ($order->backorder_days === null) {
            return null;
        }

        return ['min' => min(BackorderTime::minDays(), $order->backorder_days), 'max' => $order->backorder_days];
    }

    /**
     * @return OrderLines
     */
    protected function lines(Order $order, Locale $locale): array
    {
        return array_values($order->items->map(fn (OrderItem $item): array => [
            'id' => $item->id,
            'name' => $item->translation('product_name', $locale) ?? (string) $item->translation('product_name', Locale::default()),
            'size' => $item->size_label,
            'grind' => $item->translation('grind_name', $locale) ?? $item->translation('grind_name', Locale::default()),
            'unitPrice' => $item->unit_price,
            'quantity' => $item->quantity,
            'total' => $item->total,
            'onOrder' => $item->is_backorder,
        ])->all());
    }
}
