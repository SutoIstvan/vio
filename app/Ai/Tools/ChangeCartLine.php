<?php

namespace App\Ai\Tools;

use App\Models\CartItem;
use App\Support\Cart\CartPricing;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class ChangeCartLine extends ShopTool
{
    public function description(): string
    {
        return 'Change the quantity of a line in the buyer\'s cart, or remove it with quantity 0. Only when the buyer asked for it. Call get_cart first for line_id.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'line_id' => $schema->integer()->required(),
            'quantity' => $schema->integer()->min(0)->max((int) config('shop.cart.max_quantity'))->description('The new quantity; 0 removes the line.')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        /** @var CartItem|null $line */
        $line = $this->turn->cart?->items()->with('variant.product')->find($request->integer('line_id'));

        if ($line === null) {
            return $this->refuse('There is no such line in this cart. Take line_id from get_cart.');
        }

        $label = implode(', ', array_filter([
            $line->variant->product->translation('name', $this->turn->locale),
            $line->variant->sizeLabel(),
        ]));

        if ($request->integer('quantity') <= 0) {
            $this->turn->changeCart(['type' => 'remove', 'lineId' => $line->id, 'label' => $label]);

            return $this->answer(['removed' => $label]);
        }

        $maxQuantity = CartPricing::maxQuantity($line->variant);

        if ($maxQuantity === 0) {
            return $this->refuse(__('storefront.cart.errors.out_of_stock'));
        }

        $quantity = min($request->integer('quantity'), $maxQuantity);
        $this->turn->changeCart(['type' => 'update', 'lineId' => $line->id, 'quantity' => $quantity, 'label' => $label]);

        return $this->answer(['changed' => $label, 'quantity' => $quantity]);
    }
}
