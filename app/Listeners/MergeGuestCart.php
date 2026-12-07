<?php

namespace App\Listeners;

use App\Models\Cart;
use App\Support\Cart\CartService;
use App\Support\Cart\CurrentCart;
use Illuminate\Auth\Events\Login;

/**
 * What a guest put in the cart stays there after signing in: the guest
 * cart becomes the user's, or is added to the cart they already had.
 */
class MergeGuestCart
{
    public function __construct(protected CurrentCart $currentCart, protected CartService $cart) {}

    public function handle(Login $event): void
    {
        $guest = $this->currentCart->guestCart();

        if ($guest === null) {
            return;
        }

        $userCart = Cart::query()->where('user_id', $event->user->getAuthIdentifier())->first();

        if ($userCart === null) {
            $guest->update(['user_id' => $event->user->getAuthIdentifier()]);

            return;
        }

        $this->cart->merge($guest->load('items'), $userCart);
    }
}
