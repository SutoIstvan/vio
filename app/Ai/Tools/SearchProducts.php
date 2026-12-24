<?php

namespace App\Ai\Tools;

use App\Models\Product;
use App\Support\Chat\CatalogVocabulary;
use App\Support\Chat\ChatTurn;
use App\Support\Chat\ProductFacts;
use App\Support\Search\FoundProduct;
use App\Support\Search\ProductFinder;
use App\Support\Search\ProductWishes;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class SearchProducts extends ShopTool
{
    public function __construct(
        ChatTurn $turn,
        protected ProductFinder $finder,
        protected CatalogVocabulary $vocabulary,
    ) {
        parent::__construct($turn);
    }

    public function description(): string
    {
        return 'Search the shop\'s catalog. Returns up to '.ProductFinder::LIMIT.' products, the best match first, with current prices and stock. '
            .'category, price_min, price_max and in_stock_only are strict: nothing outside them is returned. '
            .'characteristics and taste are wishes: a product lacking some is returned too, with "lacks" naming them. '
            .'Set a filter only for what the buyer asked for; put everything else into query.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        $categories = array_map(fn (array $category): string => $category['name'], $this->vocabulary->categories());

        $characteristics = array_map(
            fn (array $characteristic) => $schema->array()
                ->items($schema->string()->enum(array_keys($characteristic['values'])))
                ->description($characteristic['name'].': '.CatalogVocabulary::list($characteristic['values'])),
            $this->vocabulary->characteristics(),
        );

        $tasteEnd = fn () => $schema->string()->enum(['low', 'high']);

        return [
            'query' => $schema->string()
                ->description('What the buyer wants, in their own language: the kind of goods, taste, dish, occasion, name. Without prices and filler words.')
                ->required(),
            'category' => $schema->string()->enum(array_keys($categories))
                ->description('Only when the buyer named one kind of goods, and then the broadest that fits. Leave it out when several kinds may suit: a dish, a gift, a country, an occasion. '.CatalogVocabulary::list($categories)),
            'characteristics' => $schema->object($characteristics)
                ->description('Only values the buyer named. When theirs is not listed, the shop has no such goods: never put a similar one instead, leave it out and tell the buyer.'),
            'taste' => $schema->object(array_combine(
                Product::TASTE_SCALES,
                array_map(fn (): mixed => $tasteEnd(), Product::TASTE_SCALES),
            ))->description('Coffee only. "Not sour" is acidity low, "strong" is body high, "without bitterness" is bitterness low.'),
            'price_min' => $schema->number()->description('Hryvnias, for one pack.'),
            'price_max' => $schema->number()->description('Hryvnias, for one pack.'),
            'in_stock_only' => $schema->boolean()->description('True when the buyer needs it without waiting.'),
            'sort' => $schema->string()->enum([ProductWishes::CHEAPEST_FIRST, ProductWishes::DEAREST_FIRST])
                ->description('Only when the buyer asked for the cheapest or the most expensive.'),
        ];
    }

    public function handle(Request $request): string
    {
        $wishes = $this->wishes($request);
        $found = $this->finder->find($wishes, $this->turn->locale);

        if ($found === []) {
            return $this->answer([
                'found' => 0,
                'hint' => 'Nothing meets the strict conditions. Search again without the price, stock or category limit to offer the nearest, and tell the buyer what differs.',
            ]);
        }

        $this->turn->allow(...array_map(fn (FoundProduct $item): int => $item->product->id, $found));

        return $this->answer([
            'found' => count($found),
            'products' => array_map(fn (FoundProduct $item): array => [
                ...ProductFacts::brief($item->product, $this->turn->locale),
                ...($item->missing === [] ? [] : ['lacks' => array_map($this->vocabulary->labelOf(...), $item->missing)]),
            ], $found),
        ]);
    }

    /**
     * Only values the shop has: anything else the model sent is dropped.
     */
    protected function wishes(Request $request): ProductWishes
    {
        $characteristics = [];

        foreach ($this->vocabulary->characteristics() as $code => $characteristic) {
            $wanted = array_values(array_intersect(
                array_filter((array) data_get($request->all(), ['characteristics', $code], []), is_string(...)),
                array_keys($characteristic['values']),
            ));

            if ($wanted !== []) {
                $characteristics[$code] = $wanted;
            }
        }

        $taste = [];

        foreach (Product::TASTE_SCALES as $scale) {
            $end = data_get($request->all(), ['taste', $scale]);

            if ($end === 'low' || $end === 'high') {
                $taste[$scale] = $end;
            }
        }

        $sort = $request['sort'] ?? null;

        return new ProductWishes(
            query: (string) $request->string('query'),
            categoryId: $this->vocabulary->categories()[(string) $request->string('category')]['id'] ?? null,
            characteristics: $characteristics,
            taste: $taste,
            priceFrom: self::kopecks($request['price_min'] ?? null),
            priceTo: self::kopecks($request['price_max'] ?? null),
            availableNow: $request->boolean('in_stock_only'),
            sort: in_array($sort, [ProductWishes::CHEAPEST_FIRST, ProductWishes::DEAREST_FIRST], true) ? $sort : null,
        );
    }

    protected static function kopecks(mixed $hryvnias): ?int
    {
        return is_numeric($hryvnias) && $hryvnias > 0 ? (int) round((float) $hryvnias * 100) : null;
    }
}
