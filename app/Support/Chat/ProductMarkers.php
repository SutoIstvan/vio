<?php

namespace App\Support\Chat;

use App\Enums\Locale;
use App\Models\Product;
use App\Support\Catalog\ProductCards;

/**
 * "[[product:12]]" in an answer: the place of a product card.
 *
 * @phpstan-import-type ProductCard from ProductCards
 */
class ProductMarkers
{
    protected const string PATTERN = '/\[\[product:(\d+)\]\]/';

    /**
     * @return list<int>
     */
    public static function idsIn(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $matches);

        return array_values(array_unique(array_map(intval(...), $matches[1])));
    }

    /**
     * Cards of the products a visitor may see now.
     *
     * @param  list<int>  $ids
     * @return list<ProductCard>
     */
    public static function cards(array $ids, Locale $locale): array
    {
        return $ids === [] ? [] : ProductCards::many(
            Product::query()->visibleIn($locale)->with(ProductCards::relations())->findMany($ids),
            $locale,
        );
    }
}
