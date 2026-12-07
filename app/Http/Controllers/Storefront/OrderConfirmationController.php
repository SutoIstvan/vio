<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

/**
 * "Thank you" page of a placed order (noindex). Shown only to the browser
 * that placed it or to its signed-in owner: the address alone gives no
 * access to someone's name, phone and address.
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
        $order->load('items');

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
                'lines' => $order->items->map(fn (OrderItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->translation('product_name', $locale) ?? (string) $item->translation('product_name', Locale::default()),
                    'size' => $item->size_label,
                    'grind' => $item->translation('grind_name', $locale) ?? $item->translation('grind_name', Locale::default()),
                    'unitPrice' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'total' => $item->total,
                ])->all(),
                'subtotal' => $order->subtotal,
                'discount' => $order->discount_total,
                'promoCode' => $order->promo_code,
                'total' => $order->total,
            ],
        ]);
    }
}
