<?php

namespace App\Support\Search;

/**
 * What a buyer asked for. The category, the price and the stock are strict;
 * characteristics are wishes: a product lacking one is still found, marked
 * with what it lacks.
 */
final readonly class ProductWishes
{
    public const string CHEAPEST_FIRST = 'price_asc';

    public const string DEAREST_FIRST = 'price_desc';

    /**
     * @param  string  $query  The request in the buyer's words.
     * @param  array<string, list<string>>  $characteristics  Attribute code or "roast" => value slugs.
     * @param  array<string, 'low'|'high'>  $taste  Taste scale => its wanted end.
     * @param  int|null  $priceFrom  Kopecks, for one pack.
     * @param  int|null  $priceTo  Kopecks, for one pack.
     * @param  self::CHEAPEST_FIRST|self::DEAREST_FIRST|null  $sort  By relevance when null.
     */
    public function __construct(
        public string $query = '',
        public ?int $categoryId = null,
        public array $characteristics = [],
        public array $taste = [],
        public ?int $priceFrom = null,
        public ?int $priceTo = null,
        public bool $availableNow = false,
        public ?string $sort = null,
    ) {}

    public function hasCharacteristics(): bool
    {
        return $this->characteristics !== [] || $this->taste !== [];
    }
}
