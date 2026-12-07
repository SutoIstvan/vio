<?php

namespace App\Support\Search;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Storefront product search over products.search_text, both languages at
 * once: a Russian query finds products on a Ukrainian page and vice versa.
 *
 * Plain LIKE queries are enough for a catalog of hundreds of products; a
 * search engine (Scout + Meilisearch) can replace this class when it grows.
 */
class ProductSearch
{
    /**
     * Narrow the query to products matching the search terms. A query
     * without any searchable word matches nothing.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function apply(Builder $query, string $terms): Builder
    {
        $readings = SearchQuery::readings($terms);

        if ($readings === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($readings): void {
            foreach ($readings as $words) {
                $query->orWhere(function (Builder $query) use ($words): void {
                    foreach ($words as $stems) {
                        $query->where(function (Builder $query) use ($stems): void {
                            foreach ($stems as $stem) {
                                $query->orWhere('search_text', 'like', '%'.$stem.'%');
                            }
                        });
                    }
                });
            }
        });
    }
}
