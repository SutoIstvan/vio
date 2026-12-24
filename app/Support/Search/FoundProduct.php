<?php

namespace App\Support\Search;

use App\Models\Product;

/**
 * A product found for a buyer's wishes.
 */
final readonly class FoundProduct
{
    /**
     * @param  float  $matched  How many of the wished characteristics it has; part of a group counts as a part.
     * @param  list<string>  $missing  Wished characteristics it lacks: attribute codes, "roast", taste scales.
     * @param  float  $relevance  Likeness to the request by meaning and words.
     */
    public function __construct(
        public Product $product,
        public float $matched,
        public array $missing,
        public float $relevance,
    ) {}
}
