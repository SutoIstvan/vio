<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Support\Cart\CurrentCart;
use App\Support\Catalog\ProductCards;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

/**
 * The cart page (/cart, noindex). The cart itself is the shared `cart`
 * prop; this page adds products to suggest.
 */
class CartController extends Controller
{
    protected const int SUGGESTIONS = 4;

    public function __invoke(CurrentCart $currentCart): Response
    {
        $locale = Locale::current();

        Head::title(__('seo.cart.title'));

        return Inertia::render('storefront/cart', [
            'suggestions' => Inertia::defer(fn (): array => ProductCards::many(
                $this->suggestions($currentCart, $locale),
                $locale,
            )),
        ]);
    }

    /**
     * "Bought together" products of the cart's goods, topped up with
     * bestsellers; nothing already in the cart.
     *
     * @return Collection<int, Product>
     */
    protected function suggestions(CurrentCart $currentCart, Locale $locale): Collection
    {
        $cart = $currentCart->find();
        $inCart = $cart === null ? [] : $cart->items()->with('variant')->get()
            ->map(fn (CartItem $item): int => $item->variant->product_id)
            ->unique()
            ->values()
            ->all();

        $crossSell = $inCart === [] ? new Collection : Product::query()
            ->visibleIn($locale)
            ->whereKeyNot($inCart)
            ->whereHas('crossSellOf', fn (Builder $query) => $query->whereKey($inCart))
            ->with(ProductCards::relations())
            ->limit(self::SUGGESTIONS)
            ->get();

        if ($crossSell->count() >= self::SUGGESTIONS) {
            return $crossSell;
        }

        $bestsellers = Product::query()
            ->visibleIn($locale)
            ->whereKeyNot([...$inCart, ...$crossSell->modelKeys()])
            ->with(ProductCards::relations())
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->limit(self::SUGGESTIONS - $crossSell->count())
            ->get();

        return $crossSell->concat($bestsellers);
    }
}
