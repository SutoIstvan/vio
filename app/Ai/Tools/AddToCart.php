<?php

namespace App\Ai\Tools;

use App\Models\GrindOption;
use App\Models\ProductVariant;
use App\Support\Cart\CartPricing;
use App\Support\Cart\CartService;
use App\Support\Chat\ChatTurn;
use App\Support\Money;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class AddToCart extends ShopTool
{
    public function __construct(ChatTurn $turn, protected CartService $cart)
    {
        parent::__construct($turn);
    }

    public function description(): string
    {
        return 'Put a pack into the buyer\'s cart. Only when the buyer clearly asked to add or buy it, never as a suggestion. '
            .'Coffee sold in grinds needs grind_id: ask the buyer how they brew if they have not said.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'variant_id' => $schema->integer()->description('The pack, from search_products or get_product.')->required(),
            'grind_id' => $schema->integer()->description('From get_product; only for coffee sold in grinds.'),
            'quantity' => $schema->integer()->min(1)->max((int) config('shop.cart.max_quantity'))->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $locale = $this->turn->locale;
        $variant = ProductVariant::query()->with('product.grindOptions')->find($request->integer('variant_id'));

        if ($variant === null) {
            return $this->refuse('There is no such pack. Take variant_id from search_products or get_product.');
        }

        $product = $variant->product;
        $grindId = $request->integer('grind_id') ?: null;
        $grinds = $product->type->isGrindable() ? $product->grindOptions : collect();

        if ($grinds->isNotEmpty() && ! $grinds->contains('id', $grindId)) {
            return $this->answer([
                'error' => 'Not added: the grind is not chosen. Ask the buyer, then call again with grind_id.',
                'grinds' => $grinds->map(fn (GrindOption $option): array => [
                    'grind_id' => $option->id,
                    'name' => $option->translation('name', $locale),
                ])->values()->all(),
            ]);
        }

        // A refusal ("out of stock") reaches the model as the exception's message.
        $grind = $this->cart->check($variant, $grindId, $locale);
        $quantity = min(max(1, $request->integer('quantity')), CartPricing::maxQuantity($variant));

        $label = implode(', ', array_filter([
            $product->translation('name', $locale),
            $variant->sizeLabel(),
            $grind?->translation('name', $locale),
        ]));

        $this->turn->allow($product->id);
        $this->turn->changeCart([
            'type' => 'add',
            'variantId' => $variant->id,
            'grindId' => $grind?->id,
            'quantity' => $quantity,
            'label' => $label,
        ]);

        return $this->answer([
            'added' => $label,
            'quantity' => $quantity,
            'price' => Money::format($variant->price * $quantity),
            'stock' => trans("catalog.availability.{$variant->stockStatus()->value}", [], $locale->value),
        ]);
    }
}
