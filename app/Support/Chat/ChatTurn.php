<?php

namespace App\Support\Chat;

use App\Enums\Locale;
use App\Models\Cart;
use App\Models\Product;

/**
 * One question to the assistant and what its tools bring up while
 * answering: products it may show and changes to the cart it asks for.
 *
 * The browser makes the changes, by the same requests as the buttons of
 * the shop: the answer is streamed, so a cart created here could not send
 * its cookie anymore, and the model itself can't change anything.
 *
 * @phpstan-type CartAction array{type: 'add', variantId: int, grindId: int|null, quantity: int, label: string}|array{type: 'update', lineId: int, quantity: int, label: string}|array{type: 'remove', lineId: int, label: string}
 */
class ChatTurn
{
    /**
     * Products the answer may show, by ID; true once taken.
     *
     * @var array<int, bool>
     */
    protected array $products = [];

    /**
     * @var list<CartAction>
     */
    protected array $cartActions = [];

    protected int $takenActions = 0;

    public function __construct(
        public readonly Locale $locale,
        public readonly ?Cart $cart = null,
        /** The product page the question was asked on. */
        public readonly ?Product $viewedProduct = null,
    ) {
        if ($viewedProduct !== null) {
            $this->allow($viewedProduct->id);
        }
    }

    public function allow(int ...$productIds): void
    {
        foreach ($productIds as $id) {
            $this->products[$id] ??= false;
        }
    }

    /**
     * @param  CartAction  $action
     */
    public function changeCart(array $action): void
    {
        $this->cartActions[] = $action;
    }

    /**
     * @return list<CartAction>
     */
    public function cartActions(): array
    {
        return $this->cartActions;
    }

    /**
     * @return list<int>
     */
    public function productIds(): array
    {
        return array_keys($this->products);
    }

    /**
     * Products allowed since the last call.
     *
     * @return list<int>
     */
    public function takeProductIds(): array
    {
        $new = array_keys($this->products, false, true);

        foreach ($new as $id) {
            $this->products[$id] = true;
        }

        return $new;
    }

    /**
     * Cart changes asked for since the last call.
     *
     * @return list<CartAction>
     */
    public function takeCartActions(): array
    {
        $new = array_slice($this->cartActions, $this->takenActions);
        $this->takenActions = count($this->cartActions);

        return $new;
    }
}
