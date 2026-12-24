<?php

namespace App\Ai\Tools;

use App\Support\Cart\CartLine;
use App\Support\Cart\CartPricing;
use App\Support\Chat\ChatTurn;
use App\Support\Money;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class GetCart extends ShopTool
{
    public function __construct(ChatTurn $turn, protected CartPricing $pricing)
    {
        parent::__construct($turn);
    }

    public function description(): string
    {
        return 'The buyer\'s cart: lines with line_id, totals, and how much is missing to the minimum order.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request): string
    {
        $locale = $this->turn->locale;
        $cart = $this->pricing->price($this->turn->cart, $locale);

        return $this->answer([
            'lines' => array_map(fn (CartLine $line): array => array_filter([
                'line_id' => $line->item->id,
                'product_id' => $line->item->variant->product_id,
                'name' => $line->item->variant->product->translation('name', $locale),
                'size' => $line->item->variant->sizeLabel(),
                'grind' => $line->item->grindOption?->translation('name', $locale),
                'quantity' => $line->quantity,
                'max_quantity' => $line->maxQuantity,
                'total' => Money::format($line->total()),
                'problem' => $line->problem,
            ], fn (mixed $value): bool => $value !== null), $cart->lines),
            'goods' => Money::format($cart->subtotal()),
            'discount' => Money::format($cart->discount()),
            'to_pay_without_delivery' => Money::format($cart->total()),
            'missing_to_minimum_order' => Money::format($cart->remainingToMinimum()),
            'can_check_out' => $cart->canCheckOut(),
            // Applied by the browser after the tools ran, so not in the lines above.
            'changes_just_requested' => $this->turn->cartActions(),
        ]);
    }
}
