<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Support\Cart\CartService;
use App\Support\Cart\CurrentCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The promo code field of the cart (rate-limited against guessing).
 */
class CartPromoCodeController extends Controller
{
    public function __construct(protected CurrentCart $currentCart, protected CartService $cart) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $this->cart->applyPromoCode($this->currentCart->findOrCreate(), $validated['code'], Locale::current());

        return back();
    }

    public function destroy(): RedirectResponse
    {
        if (($cart = $this->currentCart->find()) !== null) {
            $this->cart->removePromoCode($cart, Locale::current());
        }

        return back();
    }
}
