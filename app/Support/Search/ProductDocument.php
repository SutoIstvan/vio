<?php

namespace App\Support\Search;

use App\Enums\Locale;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * A product described in words, for the search by meaning and by words:
 * everything a buyer may ask about, in one language. Prices and stock are
 * left out — they change too often and are always read from the database.
 */
class ProductDocument
{
    /**
     * Relations the text is built from, for eager loading.
     *
     * @var list<string>
     */
    public const array RELATIONS = ['categories', 'attributeValues.productAttribute'];

    /**
     * Null when the product has no version in this language.
     */
    public static function text(Product $product, Locale $locale): ?string
    {
        $name = $product->translation('name', $locale);

        if ($name === null) {
            return null;
        }

        $lines = [
            $name,
            $product->categories
                ->map(fn (Category $category): ?string => $category->translation('name', $locale))
                ->filter()
                ->implode(', '),
            self::plain($product->translation('short_description', $locale)),
            self::plain($product->translation('description', $locale)),
            ...self::characteristics($product, $locale),
            self::tasteInWords($product, $locale),
            $product->translation('region', $locale),
            $product->translation('variety', $locale),
            self::plain($product->translation('ingredients', $locale)),
            self::plain($product->translation('allergens', $locale)),
        ];

        return implode("\n", array_filter($lines, fn (?string $line): bool => $line !== null && $line !== ''));
    }

    /**
     * Text of an HTML field, with the words of neighbouring blocks apart.
     */
    public static function plain(?string $html): string
    {
        $text = (string) preg_replace('/<[^>]*>/', ' ', (string) $html);

        return Str::squish(html_entity_decode($text, ENT_QUOTES | ENT_HTML5));
    }

    /**
     * "Смак: Горіх, Карамель", "Обсмаження: Середнє", …
     *
     * @return list<string>
     */
    protected static function characteristics(Product $product, Locale $locale): array
    {
        $lines = array_values($product->attributeValues
            ->groupBy(fn (AttributeValue $value): string => (string) $value->productAttribute?->translation('name', $locale))
            ->map(fn ($values, string $attribute): string => $attribute.': '.$values
                ->map(fn (AttributeValue $value): ?string => $value->translation('value', $locale))
                ->filter()
                ->implode(', '))
            ->all());

        if ($product->roast_level !== null) {
            $lines[] = trans('catalog.filters.roast', [], $locale->value).': '
                .trans("catalog.roast_level.{$product->roast_level->value}", [], $locale->value);
        }

        return $lines;
    }

    /**
     * The ends of the 1–5 taste scales in words: "низька кислотність" is
     * what buyers write, "acidity 1" is not.
     */
    protected static function tasteInWords(Product $product, Locale $locale): string
    {
        $words = [];

        foreach (Product::TASTE_SCALES as $scale) {
            $rating = $product->getAttribute($scale);

            $end = match (true) {
                $rating === null => null,
                $rating <= 2 => 'low',
                $rating >= 4 => 'high',
                default => null,
            };

            if ($end !== null) {
                $words[] = trans("catalog.taste_words.{$scale}.{$end}", [], $locale->value);
            }
        }

        return implode(', ', $words);
    }
}
