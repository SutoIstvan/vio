<?php

namespace App\Support\Catalog;

use App\Enums\Availability;
use App\Enums\Locale;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Support\Media\ResponsivePicture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Product cards of listings, the home page and search
 * (resources/js/components/storefront/catalog/product-card.tsx).
 *
 * @phpstan-import-type PictureData from ResponsivePicture
 *
 * @phpstan-type ProductCard array{
 *     id: int,
 *     name: string,
 *     url: string,
 *     image: PictureData|null,
 *     price: int,
 *     compareAtPrice: int|null,
 *     hasPriceRange: bool,
 *     badges: list<array{type: string, label: string}>,
 *     flavorNotes: list<array{label: string, color: string|null}>,
 *     roast: array{label: string, step: int}|null,
 *     available: bool,
 *     onOrder: bool,
 *     defaultVariant: array{id: int, label: string|null, price: int, grindId: int|null}|null,
 * }
 */
class ProductCards
{
    /**
     * Relations a card needs, for eager loading.
     *
     * @return array<string|int, mixed>
     */
    public static function relations(): array
    {
        return [
            'urls',
            'media',
            'activeVariants',
            'grindOptions',
            'attributeValues' => fn ($query) => $query->whereHas(
                'productAttribute',
                fn (Builder $query) => $query->where('code', ProductAttribute::FLAVOR),
            )->with('productAttribute'),
        ];
    }

    /**
     * @param  iterable<Product>  $products
     * @return list<ProductCard>
     */
    public static function many(iterable $products, Locale $locale): array
    {
        $cards = [];

        foreach ($products as $product) {
            if (($card = self::card($product, $locale)) !== null) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * Null when the product can't be shown in this language.
     *
     * @return ProductCard|null
     */
    public static function card(Product $product, Locale $locale): ?array
    {
        $url = $product->urlFor($locale);
        /** @var Collection<int, ProductVariant> $variants */
        $variants = $product->activeVariants;

        if ($url === null || $variants->isEmpty()) {
            return null;
        }

        $name = (string) $product->translation('name', $locale);
        $cheapest = $variants->sortBy('price')->first();
        $default = $product->setRelation('variants', $variants)->defaultVariant();
        $discount = $variants->map(fn (ProductVariant $variant): ?int => $variant->discountPercent())->filter()->max();
        $image = $product->getFirstMedia('images');

        return [
            'id' => $product->id,
            'name' => $name,
            'url' => $url,
            'image' => $image === null ? null : ResponsivePicture::fromMedia($image, $name),
            'price' => $cheapest->price,
            'compareAtPrice' => $cheapest->discountPercent() !== null ? $cheapest->compare_at_price : null,
            'hasPriceRange' => $variants->pluck('price')->unique()->count() > 1,
            'badges' => self::badges($product, $discount),
            'flavorNotes' => array_values($product->attributeValues
                ->filter(fn (AttributeValue $value): bool => $value->productAttribute?->code === ProductAttribute::FLAVOR)
                ->take(3)
                ->map(fn (AttributeValue $value): array => [
                    'label' => (string) $value->translation('value', $locale),
                    'color' => $value->color,
                ])
                ->all()),
            'roast' => $product->roast_level === null ? null : [
                'label' => $product->roast_level->getLabel(),
                'step' => $product->roast_level->step(),
            ],
            'available' => $variants->contains(fn (ProductVariant $variant): bool => $variant->stockStatus()->isPurchasable()),
            // Can be bought, but only from the supplier: none of its packs is in stock.
            'onOrder' => $variants->contains(fn (ProductVariant $variant): bool => $variant->stockStatus() === Availability::OnOrder)
                && ! $variants->contains(fn (ProductVariant $variant): bool => $variant->stockStatus()->isAvailableNow()),
            'defaultVariant' => $default === null ? null : [
                'id' => $default->id,
                'label' => $default->sizeLabel(),
                'price' => $default->price,
                // Quick add from the card takes the first grind, like the product page.
                'grindId' => $product->type->isGrindable() ? $product->grindOptions->first()?->id : null,
            ],
        ];
    }

    /**
     * @return list<array{type: string, label: string}>
     */
    protected static function badges(Product $product, ?int $discount): array
    {
        $badges = [];

        if ($discount !== null) {
            $badges[] = ['type' => 'sale', 'label' => "−{$discount}%"];
        }

        if ($product->is_featured) {
            $badges[] = ['type' => 'hit', 'label' => ''];
        }

        if ($product->sca_score !== null && (float) $product->sca_score >= 86) {
            $badges[] = ['type' => 'sca', 'label' => 'SCA '.rtrim(rtrim($product->sca_score, '0'), '.')];
        }

        return $badges;
    }
}
