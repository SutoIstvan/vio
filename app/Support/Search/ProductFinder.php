<?php

namespace App\Support\Search;

use App\Enums\Locale;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductEmbedding;
use App\Models\ProductVariant;
use App\Support\Catalog\ProductListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Exceptions\AiException;

/**
 * Finds products for the shop assistant: strict conditions first, then
 * wished characteristics, then likeness to the request by meaning (vectors)
 * and by words.
 *
 * Everything is compared in memory, like in ProductListing: simple and fast
 * enough for a catalog of hundreds of products.
 */
class ProductFinder
{
    public const int LIMIT = 8;

    /**
     * Weight of the words (0–1) next to the similarity of meaning (0–1).
     */
    protected const float WORDS_WEIGHT = 0.3;

    /**
     * Words carry the search alone when there are no vectors; the longest
     * request is cut to this many.
     */
    protected const int MAX_WORDS = 12;

    /**
     * After the provider of vectors failed, searches do without them for a
     * minute instead of waiting for it (and logging) every time.
     */
    protected const string VECTORS_RESTING = 'chat.vectors.resting';

    protected const int REST_SECONDS = 60;

    /**
     * @return list<FoundProduct> The best first, at most LIMIT.
     */
    public function find(ProductWishes $wishes, Locale $locale): array
    {
        $products = $this->candidates($wishes, $locale);

        if ($products->isEmpty()) {
            return [];
        }

        $similarities = $this->similarities($wishes->query, $products);
        $wordShares = $this->wordShares($wishes->query, $products);
        $found = [];

        foreach ($products as $product) {
            [$matched, $missing] = $this->compare($product, $wishes);

            $found[] = new FoundProduct(
                $product,
                $matched,
                $missing,
                ($similarities[$product->id] ?? 0.0) + self::WORDS_WEIGHT * ($wordShares[$product->id] ?? 0.0),
            );
        }

        return array_slice($this->sorted($this->closest($found, $wishes), $wishes), 0, self::LIMIT);
    }

    /**
     * Whether searches do without vectors now because their provider failed.
     */
    public static function isWithoutVectors(): bool
    {
        return ! ProductIndexer::isEnabled() || Cache::has(self::VECTORS_RESTING);
    }

    /**
     * Products a buyer may see that meet the strict conditions.
     *
     * @return Collection<int, Product>
     */
    protected function candidates(ProductWishes $wishes, Locale $locale): Collection
    {
        $category = $wishes->categoryId === null ? null : Category::query()->find($wishes->categoryId);

        return Product::query()
            ->visibleIn($locale)
            ->when($category, fn (Builder $query, Category $category) => $query->whereHas(
                'categories',
                fn (Builder $query) => $query->whereKey($category->selfAndDescendantIds()),
            ))
            ->with([...ProductDocument::RELATIONS, 'activeVariants'])
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (Product $product): bool => $this->packsWithin($product, $wishes)->isNotEmpty())
            ->values();
    }

    /**
     * Packs of the product that fit the price and the stock conditions.
     *
     * @return Collection<int, ProductVariant>
     */
    protected function packsWithin(Product $product, ProductWishes $wishes): Collection
    {
        /** @var Collection<int, ProductVariant> $packs */
        $packs = $product->activeVariants;

        return $packs->filter(fn (ProductVariant $pack): bool => ($wishes->priceFrom === null || $pack->price >= $wishes->priceFrom)
            && ($wishes->priceTo === null || $pack->price <= $wishes->priceTo)
            && (! $wishes->availableNow || $pack->stockStatus()->isAvailableNow()));
    }

    /**
     * @return array{0: float, 1: list<string>} Matched wishes and the names of the missing ones.
     */
    protected function compare(Product $product, ProductWishes $wishes): array
    {
        $matched = 0.0;
        $missing = [];

        foreach ($wishes->characteristics as $code => $wanted) {
            $values = $code === ProductListing::ROAST
                ? array_filter([$product->roast_level?->value])
                : $product->valuesOf($code)->pluck('slug')->all();

            $share = (float) (count(array_intersect($wanted, $values)) / max(1, count($wanted)));
            $matched += $share;

            if ($share === 0.0) {
                $missing[] = $code;
            }
        }

        foreach ($wishes->taste as $scale => $end) {
            $rating = $product->getAttribute($scale);
            $share = $rating === null ? 0.0 : self::tasteShare((int) $rating, $end);
            $matched += $share;

            if ($share === 0.0) {
                $missing[] = $scale;
            }
        }

        return [$matched, $missing];
    }

    /**
     * How well a rating of 1–5 fits the wanted end; the middle is a half.
     */
    protected static function tasteShare(int $rating, string $end): float
    {
        $distance = $end === 'low' ? $rating - 1 : 5 - $rating;

        return match (true) {
            $distance <= 1 => 1.0,
            $distance === 2 => 0.5,
            default => 0.0,
        };
    }

    /**
     * Without the products that have none of the wished characteristics, as
     * long as some have; when sorting by price, only the best matches.
     *
     * @param  list<FoundProduct>  $found
     * @return list<FoundProduct>
     */
    protected function closest(array $found, ProductWishes $wishes): array
    {
        if ($found === [] || ! $wishes->hasCharacteristics()) {
            return $found;
        }

        $best = max(array_map(fn (FoundProduct $item): float => $item->matched, $found));

        if ($best <= 0.0) {
            return $found;
        }

        return array_values(array_filter(
            $found,
            fn (FoundProduct $item): bool => $wishes->sort === null ? $item->matched > 0.0 : $item->matched >= $best,
        ));
    }

    /**
     * @param  list<FoundProduct>  $found
     * @return list<FoundProduct>
     */
    protected function sorted(array $found, ProductWishes $wishes): array
    {
        $keys = array_map(function (FoundProduct $item) use ($wishes): array {
            $packs = $this->packsWithin($item->product, $wishes);
            $buyable = $packs->contains(fn (ProductVariant $pack): bool => $pack->stockStatus()->isPurchasable());

            return [
                $buyable ? 0 : 1,
                match ($wishes->sort) {
                    ProductWishes::CHEAPEST_FIRST => $packs->min('price'),
                    ProductWishes::DEAREST_FIRST => -$packs->min('price'),
                    default => 0,
                },
                -$item->matched,
                -$item->relevance,
            ];
        }, $found);

        // Equal keys keep the catalog's order: usort() is stable.
        $order = array_keys($found);
        usort($order, fn (int $a, int $b): int => $keys[$a] <=> $keys[$b]);

        return array_map(fn (int $index): FoundProduct => $found[$index], $order);
    }

    /**
     * Likeness of meaning, by product: the closer of its two languages, as
     * buyers ask in either. Empty without vectors.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, float>
     */
    protected function similarities(string $query, Collection $products): array
    {
        $wanted = $this->queryVector($query);

        if ($wanted === null) {
            return [];
        }

        $similarities = [];

        foreach (ProductEmbedding::query()->whereIn('product_id', $products->modelKeys())->get() as $embedding) {
            $vector = $embedding->vector();

            if (count($vector) !== count($wanted)) {
                continue;
            }

            $similarity = 0.0;

            foreach ($vector as $index => $value) {
                $similarity += $value * $wanted[$index];
            }

            $similarities[$embedding->product_id] = max($similarity, $similarities[$embedding->product_id] ?? -1.0);
        }

        return $similarities;
    }

    /**
     * Null when vectors are off or their provider doesn't answer: the
     * search goes on by characteristics and words.
     *
     * @return list<float>|null
     */
    protected function queryVector(string $query): ?array
    {
        $query = trim($query);

        if ($query === '' || self::isWithoutVectors()) {
            return null;
        }

        try {
            $vector = Embeddings::for([$query])
                ->dimensions((int) config('chat.vectors.dimensions'))
                ->withProviderOptions(['input_type' => 'query'])
                ->timeout((int) config('chat.vectors.query_timeout'))
                ->cache()
                ->generate(config('chat.vectors.provider'), config('chat.vectors.model'))
                ->first();
        } catch (AiException|RequestException $exception) {
            report($exception);
            Cache::put(self::VECTORS_RESTING, true, self::REST_SECONDS);

            return null;
        }

        return ProductEmbedding::normalize($vector);
    }

    /**
     * The share of the request's words found in the product's texts, by
     * product. A word few products have ("горіх") weighs more than one that
     * most have ("кава").
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, float>
     */
    protected function wordShares(string $query, Collection $products): array
    {
        $words = array_filter(
            array_unique(explode(' ', SearchText::normalize($query))),
            fn (string $word): bool => mb_strlen($word) >= 3,
        );
        $words = array_map(SearchQuery::stemsOf(...), array_slice(array_values($words), 0, self::MAX_WORDS));

        if ($words === []) {
            return [];
        }

        $texts = [];

        foreach ($products as $product) {
            $documents = array_map(fn (Locale $locale): string => (string) ProductDocument::text($product, $locale), Locale::cases());
            $texts[$product->id] = ' '.SearchText::normalize(implode(' ', $documents)).' '.$product->search_text;
        }

        $weights = [];
        $hits = [];

        foreach ($words as $index => $stems) {
            foreach ($texts as $productId => $text) {
                // Stems are beginnings of words.
                $hits[$index][$productId] = array_any($stems, fn (string $stem): bool => str_contains($text, ' '.$stem));
            }

            $frequency = count(array_filter($hits[$index]));
            $weights[$index] = $frequency === 0 ? 0.0 : log(1 + count($texts) / $frequency);
        }

        $total = array_sum($weights);

        if ($total <= 0.0) {
            return [];
        }

        $shares = [];

        foreach (array_keys($texts) as $productId) {
            $shares[$productId] = array_sum(array_filter(
                $weights,
                fn (int $index): bool => $hits[$index][$productId],
                ARRAY_FILTER_USE_KEY,
            )) / $total;
        }

        return $shares;
    }
}
