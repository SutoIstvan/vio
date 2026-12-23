<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Orders\PlaceOrder;
use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Page;
use App\Support\Cart\CartPricing;
use App\Support\Cart\CurrentCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

/**
 * The one-page checkout (/checkout, noindex): contacts, Nova Poshta
 * delivery and payment; the order summary is the shared `cart` prop.
 */
class CheckoutController extends Controller
{
    /** A repeated submit of the same form within this time gets the same order. */
    protected const int IDEMPOTENCY_MINUTES = 10;

    public function __construct(protected CurrentCart $currentCart) {}

    public function show(Request $request, CartPricing $pricing): Response|RedirectResponse
    {
        $locale = Locale::current();

        if (! $pricing->price($this->currentCart->find(), $locale)->canCheckOut()) {
            return redirect()->route($locale->routeNamePrefix().'cart');
        }

        Head::title(__('seo.checkout.title'));

        return Inertia::render('storefront/checkout', [
            'deliveryMethods' => array_map(fn (DeliveryMethod $method): string => $method->value, DeliveryMethod::cases()),
            'paymentMethods' => array_map(fn (PaymentMethod $method): string => $method->value, PaymentMethod::available()),
            'legal' => [
                'offer' => $this->pageUrl('offer', $locale),
                'privacy' => $this->pageUrl('privacy', $locale),
            ],
            'prefill' => [
                'email' => $request->user()?->email,
            ],
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(PlaceOrderRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $locale = Locale::current();
        $key = 'checkout:'.$request->string('idempotency_key');
        $lock = Cache::lock("{$key}:lock", 30);

        // A double click waits for the first submit and gets its order.
        $uuid = $lock->block(10, function () use ($request, $placeOrder, $locale, $key): string {
            $placed = Cache::get($key);

            if (is_string($placed)) {
                return $placed;
            }

            $cart = $this->currentCart->find() ?? throw ValidationException::withMessages([
                'cart' => __('storefront.checkout.errors.empty'),
            ]);

            $order = $placeOrder->handle($cart, $request->details($locale), $locale, $request->user(), [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            Cache::put($key, $order->uuid, now()->addMinutes(self::IDEMPOTENCY_MINUTES));

            return $order->uuid;
        });

        // Lets this browser open the confirmation page of its order.
        if (! in_array($uuid, $request->session()->get(OrderConfirmationController::SESSION_KEY, []), true)) {
            $request->session()->push(OrderConfirmationController::SESSION_KEY, $uuid);
        }

        return redirect()->route($locale->routeNamePrefix().'checkout.confirmation', ['order' => $uuid]);
    }

    protected function pageUrl(string $page, Locale $locale): ?string
    {
        return Page::query()
            ->where('slug->'.Locale::default()->value, config("shop.pages.{$page}"))
            ->first()
            ?->urlFor($locale);
    }
}
