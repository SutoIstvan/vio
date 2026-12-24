<?php

namespace App\Ai\Tools;

use App\Models\Product;
use App\Support\Chat\ProductFacts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class GetProduct extends ShopTool
{
    public function description(): string
    {
        return 'Everything about one product: description, packs, grinds, origin, ingredients, allergens, nutrition, storage, and goods that go well with it. '
            .'Use it for questions about a particular product and for the grinds of a coffee.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $locale = $this->turn->locale;

        $product = Product::query()
            ->visibleIn($locale)
            ->with(['activeVariants', 'grindOptions', 'attributeValues.productAttribute'])
            ->find($request->integer('product_id'));

        if ($product === null) {
            return $this->refuse('There is no such product. Take IDs from search_products.');
        }

        $companions = $product->crossSellProducts()->visibleIn($locale)->limit(4)->get();
        $this->turn->allow($product->id, ...$companions->modelKeys());

        return $this->answer([
            ...ProductFacts::full($product, $locale),
            'goes_well_with' => $companions->map(fn (Product $companion): array => [
                'id' => $companion->id,
                'name' => $companion->translation('name', $locale),
            ])->all(),
        ]);
    }
}
