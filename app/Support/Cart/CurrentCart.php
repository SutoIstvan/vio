<?php

namespace App\Support\Cart;

use App\Enums\Locale;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * The cart of the current visitor: the signed-in user's, else the guest
 * cart named by the cart cookie. New visitors get no cart (and cost no
 * query) until they add something.
 */
class CurrentCart
{
    /**
     * Request attribute holding the resolved cart, so the controller and
     * the shared Inertia prop look it up once.
     */
    protected const string ATTRIBUTE = 'vio.cart';

    public function __construct(protected Request $request) {}

    public function find(): ?Cart
    {
        if ($this->request->attributes->has(self::ATTRIBUTE)) {
            /** @var Cart|null */
            return $this->request->attributes->get(self::ATTRIBUTE);
        }

        $cart = $this->lookUp();
        $this->request->attributes->set(self::ATTRIBUTE, $cart);

        return $cart;
    }

    /**
     * The visitor's cart, created with its cookie on first use.
     */
    public function findOrCreate(): Cart
    {
        $cart = $this->find() ?? Cart::create([
            'token' => (string) Str::uuid(),
            'user_id' => $this->request->user()?->getAuthIdentifier(),
            'locale' => Locale::current()->value,
        ]);

        $this->request->attributes->set(self::ATTRIBUTE, $cart);
        $this->remember($cart);

        return $cart;
    }

    /**
     * The guest cart named by the cookie, whoever is signed in (for merging
     * it into the user's cart on sign-in).
     */
    public function guestCart(): ?Cart
    {
        $token = $this->request->cookie((string) config('shop.cart.cookie'));

        if (! is_string($token) || ! Str::isUuid($token)) {
            return null;
        }

        return Cart::query()->whereNull('user_id')->where('token', $token)->first();
    }

    /**
     * (Re)send the cookie, so an active cart keeps living for its lifetime.
     */
    public function remember(Cart $cart): void
    {
        Cookie::queue(Cookie::make(
            (string) config('shop.cart.cookie'),
            $cart->token,
            (int) config('shop.cart.lifetime_days') * 24 * 60,
            sameSite: 'lax',
        ));
    }

    protected function lookUp(): ?Cart
    {
        $userId = $this->request->user()?->getAuthIdentifier();

        if ($userId !== null) {
            return Cart::query()->where('user_id', $userId)->first();
        }

        return $this->guestCart();
    }
}
