<?php

namespace App\Support\Chat;

use App\Enums\Availability;
use App\Enums\Locale;
use App\Models\AttributeValue;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use App\Support\Orders\BackorderTime;
use App\Support\Search\ProductDocument;
use Illuminate\Support\Str;

/**
 * What the model is told about a product. Prices and stock are read from
 * the database for every question: the model has no other source.
 */
class ProductFacts
{
    /**
     * Enough to choose between products and to add one to the cart.
     *
     * @return array<string, mixed>
     */
    public static function brief(Product $product, Locale $locale): array
    {
        return self::withoutBlanks([
            'id' => $product->id,
            'name' => $product->translation('name', $locale),
            'kind' => trans("catalog.product_type.{$product->type->value}", [], $locale->value),
            'about' => ProductDocument::plain($product->translation('short_description', $locale)),
            'packs' => $product->activeVariants->map(fn (ProductVariant $pack): array => self::pack($pack, $locale))->values()->all(),
            'characteristics' => self::characteristics($product, $locale),
            'variety' => $product->translation('variety', $locale),
            'taste_1_to_5' => array_filter($product->only(Product::TASTE_SCALES), fn (mixed $rating): bool => $rating !== null),
        ]);
    }

    /**
     * Everything the product page tells.
     *
     * @return array<string, mixed>
     */
    public static function full(Product $product, Locale $locale): array
    {
        $altitude = array_filter([$product->altitude_min, $product->altitude_max]);

        return self::withoutBlanks([
            ...self::brief($product, $locale),
            'description' => Str::limit(ProductDocument::plain($product->translation('description', $locale)), 2000),
            'grinds' => ! $product->type->isGrindable() ? [] : $product->grindOptions->map(fn (GrindOption $grind): array => [
                'grind_id' => $grind->id,
                'name' => $grind->translation('name', $locale),
            ])->values()->all(),
            'region' => $product->translation('region', $locale),
            'farm' => $product->farm,
            'altitude_m' => $altitude === [] ? null : implode('–', array_unique($altitude)),
            'sca_score' => $product->sca_score,
            'ingredients' => ProductDocument::plain($product->translation('ingredients', $locale)),
            'allergens' => ProductDocument::plain($product->translation('allergens', $locale)),
            'nutrition_per_100' => array_filter((array) $product->nutrition, fn (mixed $value): bool => $value !== null),
            'storage' => ProductDocument::plain($product->translation('storage_conditions', $locale)),
            'shelf_life' => ProductDocument::plain($product->translation('shelf_life', $locale)),
            'manufacturer' => ProductDocument::plain($product->translation('manufacturer', $locale)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected static function pack(ProductVariant $pack, Locale $locale): array
    {
        $status = $pack->stockStatus();

        return self::withoutBlanks([
            'variant_id' => $pack->id,
            'size' => $pack->sizeLabel(),
            'price' => Money::format($pack->price),
            'old_price' => $pack->discountPercent() === null ? null : Money::format((int) $pack->compare_at_price),
            'stock' => trans("catalog.availability.{$status->value}", [], $locale->value),
            'ships_in_days' => $status === Availability::OnOrder ? implode('–', BackorderTime::days()) : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected static function characteristics(Product $product, Locale $locale): array
    {
        $characteristics = $product->attributeValues
            ->groupBy(fn (AttributeValue $value): string => (string) $value->productAttribute?->translation('name', $locale))
            ->map(fn ($values): string => $values
                ->map(fn (AttributeValue $value): ?string => $value->translation('value', $locale))
                ->filter()
                ->implode(', '))
            ->all();

        if ($product->roast_level !== null) {
            $characteristics[trans('catalog.filters.roast', [], $locale->value)] = trans("catalog.roast_level.{$product->roast_level->value}", [], $locale->value);
        }

        return $characteristics;
    }

    /**
     * An absent fact is left out: the model must not guess from a blank.
     *
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    protected static function withoutBlanks(array $facts): array
    {
        return array_filter($facts, fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }
}
