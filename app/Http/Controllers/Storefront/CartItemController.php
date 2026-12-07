<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToCartRequest;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Support\Cart\CartService;
use App\Support\Cart\CurrentCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cart lines. Every action returns to the page it came from, which then
 * reloads only the shared `cart` prop.
 */
class CartItemController extends Controller
{
    public function __construct(protected CurrentCart $currentCart, protected CartService $cart) {}

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $this->cart->add(
            $this->currentCart->findOrCreate(),
            ProductVariant::query()->findOrFail($request->integer('variant_id')),
            $request->filled('grind_option_id') ? $request->integer('grind_option_id') : null,
            $request->integer('quantity'),
            Locale::current(),
        );

        return back();
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $this->ensureOwned($item);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.cart.max_quantity')],
        ]);

        $this->cart->updateQuantity($item, (int) $validated['quantity'], Locale::current());

        return back();
    }

    public function destroy(CartItem $item): RedirectResponse
    {
        $this->ensureOwned($item);

        $this->cart->remove($item, Locale::current());

        return back();
    }

    /**
     * Lines of other carts don't exist for this visitor.
     */
    protected function ensureOwned(CartItem $item): void
    {
        abort_unless($item->cart_id === $this->currentCart->find()?->id, 404);
    }
}
