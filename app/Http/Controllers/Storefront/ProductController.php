<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Support\Catalog\ProductCards;
use App\Support\Media\ResponsivePicture;
use App\Support\Money;
use App\Support\Orders\BackorderTime;
use App\Support\Seo\AlternateUrls;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;
use Laravel\Head\Schema\Brand;
use Laravel\Head\Schema\Product as ProductSchema;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductController extends Controller
{
    /**
     * How many products the "similar" and "bought together" blocks show.
     */
    protected const int RECOMMENDATIONS = 4;

    public function __construct(protected AlternateUrls $alternates) {}

    /**
     * Reached through ResolveUrlController, never through a route of its own.
     */
    public function show(Product $product): Response
    {
        $locale = Locale::current();

        abort_unless($product->isPublishedIn($locale), 404);

        $product->load([
            'activeVariants',
            'media',
            'grindOptions',
            'attributeValues.productAttribute',
            'primaryCategory.urls',
        ]);

        $variants = $product->activeVariants;

        // Nothing to sell: hidden like in the catalog and the sitemap.
        abort_if($variants->isEmpty(), 404);

        $name = (string) $product->translation('name', $locale);
        $url = (string) $product->urlFor($locale);
        $default = $product->setRelation('variants', $variants)->defaultVariant();
        $description = $product->translation('description', $locale);
        $images = $product->getMedia('images');
        $category = $product->primaryCategory?->isPublishedIn($locale) ? $product->primaryCategory : null;

        $crumbs = [
            ['label' => __('storefront.breadcrumbs.home'), 'href' => $locale->url()],
            ...$this->categoryCrumbs($category, $locale),
            ['label' => $name, 'href' => null],
        ];

        $this->alternates->set($product->localizedUrls());
        $this->head($product, $name, $url, $variants, $default, $images, $crumbs, $locale);

        return Inertia::render('storefront/product', [
            'product' => [
                'id' => $product->id,
                'name' => $name,
                'url' => $url,
                'type' => $product->type->value,
                'unit' => $product->unit->value,
                'shortDescription' => $product->translation('short_description', $locale),
                'description' => $description === null ? null : RichContentRenderer::make($description)->toHtml(),
                'images' => $images->map(fn (Media $media): array => ResponsivePicture::fromMedia($media, $name))->values()->all(),
                'defaultVariantId' => $default?->id,
                'variants' => $variants->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'label' => $variant->sizeLabel(),
                    'price' => $variant->price,
                    'compareAtPrice' => $variant->discountPercent() !== null ? $variant->compare_at_price : null,
                    'discountPercent' => $variant->discountPercent(),
                    'unitPrice' => $variants->count() > 1 && ($per100 = $variant->pricePer100()) !== null
                        ? ['price' => $per100, 'per' => $product->unit->reference()]
                        : null,
                    'availability' => [
                        'value' => $variant->stockStatus()->value,
                        'label' => $variant->stockStatus()->getLabel(),
                    ],
                    // More packs than are on the shelf come from the supplier.
                    'onOrder' => $variant->canBeOrdered() ? [
                        'days' => BackorderTime::days(),
                        'inStock' => $variant->track_stock && $variant->stock_qty > 0 ? $variant->stock_qty : null,
                    ] : null,
                ])->values()->all(),
                'grindOptions' => $product->type->isGrindable()
                    ? $product->grindOptions->map(fn (GrindOption $grind): array => [
                        'id' => $grind->id,
                        'name' => (string) $grind->translation('name', $locale),
                    ])->values()->all()
                    : [],
                'profile' => $this->profile($product, $locale),
                'facts' => $this->facts($product, $locale),
                'food' => $this->food($product, $locale),
                'brewMethods' => $this->valueLabels($product, ProductAttribute::BREW_METHOD, $locale),
                'category' => $category === null ? null : [
                    'name' => (string) $category->translation('name', $locale),
                    'url' => (string) $category->urlFor($locale),
                ],
            ],
            'breadcrumbs' => $crumbs,
            'recommendations' => Inertia::defer(fn (): array => [
                'crossSell' => ProductCards::many($this->crossSell($product, $locale), $locale),
                'similar' => ProductCards::many($this->similar($product, $locale), $locale),
            ]),
        ]);
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @param  \Illuminate\Support\Collection<int, Media>|Collection<int, Media>  $images
     * @param  list<array{label: string, href: string|null}>  $crumbs
     */
    protected function head(Product $product, string $name, string $url, Collection $variants, ?ProductVariant $default, mixed $images, array $crumbs, Locale $locale): void
    {
        $minPrice = (int) $variants->min('price');
        $isCoffee = $product->type->hasCoffeeProfile();
        $weight = $default?->sizeLabel();

        $title = $product->translation('meta_title', $locale)
            ?? ($isCoffee && $weight !== null
                ? __('seo.product.title_coffee', ['name' => $name, 'weight' => $weight])
                : __('seo.product.title', ['name' => $name]));

        $description = $product->translation('meta_description', $locale)
            ?? __($isCoffee ? 'seo.product.description_coffee' : 'seo.product.description', [
                'name' => $name,
                'price' => Money::format($minPrice),
            ]);

        $imageUrls = collect($images)->map(fn (Media $media): string => ResponsivePicture::url($media))->values()->all();

        $offers = $variants->map(fn (ProductVariant $variant): array => [
            '@type' => 'Offer',
            'sku' => $variant->sku,
            ...(self::isGtin($variant->barcode) ? ['gtin' => $variant->barcode] : []),
            'price' => number_format($variant->price / 100, 2, '.', ''),
            'priceCurrency' => 'UAH',
            'availability' => $variant->stockStatus()->toSchema()->url(),
            'url' => $url,
        ])->values()->all();

        $schema = Schema::make(ProductSchema::class)
            ->name($name)
            ->description(Str::limit(strip_tags((string) ($product->translation('short_description', $locale) ?? $description)), 500))
            ->set('url', $url)
            ->set('offers', count($offers) === 1 ? $offers[0] : [
                '@type' => 'AggregateOffer',
                'lowPrice' => number_format($minPrice / 100, 2, '.', ''),
                'highPrice' => number_format((int) $variants->max('price') / 100, 2, '.', ''),
                'priceCurrency' => 'UAH',
                'offerCount' => count($offers),
                'offers' => $offers,
            ]);

        if (($brand = $this->brand($product, $locale)) !== null) {
            $schema->brand(Schema::make(Brand::class)->name($brand));
        }

        if ($default !== null) {
            $schema->sku($default->sku);
        }

        if ($imageUrls !== []) {
            $schema->image($imageUrls);
        }

        Head::title($title)
            ->description($description)
            ->schema($schema)
            ->schema(Schema::breadcrumbs()->items(collect($crumbs)->mapWithKeys(fn (array $crumb): array => [
                $crumb['label'] => $crumb['href'] ?? $url,
            ])->all()));

        if ($imageUrls !== []) {
            Head::ogImage($imageUrls[0], alt: $name);
        }
    }

    /**
     * Roast, SCA score, taste scales and flavour notes; null for products
     * without a coffee profile.
     *
     * @return array{roast: array{label: string, step: int}|null, scaScore: string|null, scales: list<array{key: string, value: int}>, flavorNotes: list<array{label: string, color: string|null}>}|null
     */
    protected function profile(Product $product, Locale $locale): ?array
    {
        if (! $product->type->hasCoffeeProfile()) {
            return null;
        }

        $scales = [];

        foreach (Product::TASTE_SCALES as $scale) {
            if (is_int($product->{$scale})) {
                $scales[] = ['key' => $scale, 'value' => $product->{$scale}];
            }
        }

        return [
            'roast' => $product->roast_level === null ? null : [
                'label' => $product->roast_level->getLabel(),
                'step' => $product->roast_level->step(),
            ],
            'scaScore' => $product->sca_score === null ? null : rtrim(rtrim($product->sca_score, '0'), '.'),
            'scales' => $scales,
            'flavorNotes' => array_values($product->valuesOf(ProductAttribute::FLAVOR)
                ->map(fn (AttributeValue $value): array => [
                    'label' => (string) $value->translation('value', $locale),
                    'color' => $value->color,
                ])
                ->all()),
        ];
    }

    /**
     * The origin table: country, region, farm, altitude, variety, processing.
     *
     * @return list<array{key: string, value: string}>
     */
    protected function facts(Product $product, Locale $locale): array
    {
        $altitude = match (true) {
            $product->altitude_min !== null && $product->altitude_max !== null => "{$product->altitude_min}–{$product->altitude_max}",
            default => $product->altitude_min ?? $product->altitude_max,
        };

        $facts = [
            'brand' => implode(', ', $this->valueLabels($product, ProductAttribute::BRAND, $locale)),
            'country' => implode(', ', $this->valueLabels($product, ProductAttribute::COUNTRY, $locale)),
            'region' => $product->translation('region', $locale),
            'farm' => $product->farm,
            'altitude' => $altitude === null ? null : __('catalog.altitude', ['value' => $altitude]),
            'variety' => $product->translation('variety', $locale),
            'processing' => implode(', ', $this->valueLabels($product, ProductAttribute::PROCESSING, $locale)),
            'roast' => $product->roast_level?->getLabel(),
        ];

        $rows = [];

        foreach ($facts as $key => $value) {
            if (is_string($value) && $value !== '') {
                $rows[] = ['key' => $key, 'value' => $value];
            }
        }

        return $rows;
    }

    /**
     * What the law requires buyers of food to see before an online
     * purchase; null for non-food or when nothing is filled in.
     *
     * @return array{ingredients: string|null, allergens: string|null, nutrition: list<array{key: string, value: string}>, nutritionPer: string, storageConditions: string|null, shelfLife: string|null, manufacturer: string|null}|null
     */
    protected function food(Product $product, Locale $locale): ?array
    {
        if (! $product->type->isFood()) {
            return null;
        }

        $texts = [
            'ingredients' => $product->translation('ingredients', $locale),
            'allergens' => $product->translation('allergens', $locale),
            'storageConditions' => $product->translation('storage_conditions', $locale),
            'shelfLife' => $product->translation('shelf_life', $locale),
            'manufacturer' => $product->translation('manufacturer', $locale),
        ];
        $nutrition = $this->nutrition($product);

        if (array_filter($texts) === [] && $nutrition === []) {
            return null;
        }

        return [
            'ingredients' => $texts['ingredients'],
            'allergens' => $texts['allergens'],
            'nutrition' => $nutrition,
            'nutritionPer' => $product->unit->reference(),
            'storageConditions' => $texts['storageConditions'],
            'shelfLife' => $texts['shelfLife'],
            'manufacturer' => $texts['manufacturer'],
        ];
    }

    /**
     * Rows of the nutrition table: energy in kJ / kcal, the rest in grams.
     *
     * @return list<array{key: string, value: string}>
     */
    protected function nutrition(Product $product): array
    {
        $facts = $product->nutrition ?? [];
        $number = fn (string $key): ?string => is_numeric($facts[$key] ?? null)
            ? rtrim(rtrim(number_format((float) $facts[$key], 2, ',', ''), '0'), ',')
            : null;

        $energy = array_filter([
            ($kj = $number('energy_kj')) === null ? null : __('catalog.nutrition.kj', ['value' => $kj]),
            ($kcal = $number('energy_kcal')) === null ? null : __('catalog.nutrition.kcal', ['value' => $kcal]),
        ], is_string(...));

        $rows = $energy === [] ? [] : [['key' => 'energy', 'value' => implode(' / ', $energy)]];

        foreach (array_diff(Product::NUTRIENTS, ['energy_kj', 'energy_kcal']) as $key) {
            if (($value = $number($key)) !== null) {
                $rows[] = ['key' => $key, 'value' => __('catalog.nutrition.grams', ['value' => $value])];
            }
        }

        return $rows;
    }

    /**
     * The trade mark for Google: the brand characteristic, else the shop
     * itself for its own coffee; none for unbranded groceries.
     */
    protected function brand(Product $product, Locale $locale): ?string
    {
        return $this->valueLabels($product, ProductAttribute::BRAND, $locale)[0]
            ?? ($product->type->hasCoffeeProfile() ? (string) config('app.name') : null);
    }

    /**
     * EAN-8, UPC-A, EAN-13 or GTIN-14: what Google accepts as a GTIN.
     */
    protected static function isGtin(?string $barcode): bool
    {
        return $barcode !== null && preg_match('/^(\d{8}|\d{12,14})$/', $barcode) === 1;
    }

    /**
     * @return list<string>
     */
    protected function valueLabels(Product $product, string $attributeCode, Locale $locale): array
    {
        return array_values($product->valuesOf($attributeCode)
            ->map(fn (AttributeValue $value): string => (string) $value->translation('value', $locale))
            ->filter()
            ->all());
    }

    /**
     * @return list<array{label: string, href: string|null}>
     */
    protected function categoryCrumbs(?Category $category, Locale $locale): array
    {
        if ($category === null) {
            return [];
        }

        return array_map(fn (Category $item): array => [
            'label' => (string) $item->translation('name', $locale),
            'href' => $item->urlFor($locale),
        ], [...$category->ancestors(), $category]);
    }

    /**
     * Picked in the admin panel ("З цим купують").
     *
     * @return Collection<int, Product>
     */
    protected function crossSell(Product $product, Locale $locale): Collection
    {
        return $product->crossSellProducts()
            ->visibleIn($locale)
            ->with(ProductCards::relations())
            ->limit(self::RECOMMENDATIONS)
            ->get();
    }

    /**
     * Picked in the admin panel, else other products of the same category.
     *
     * @return Collection<int, Product>
     */
    protected function similar(Product $product, Locale $locale): Collection
    {
        $similar = $product->similarProducts()
            ->visibleIn($locale)
            ->with(ProductCards::relations())
            ->limit(self::RECOMMENDATIONS)
            ->get();

        if ($similar->isNotEmpty() || $product->primary_category_id === null) {
            return $similar;
        }

        return Product::query()
            ->visibleIn($locale)
            ->whereKeyNot($product->id)
            ->whereHas('categories', fn (Builder $query) => $query->whereKey($product->primary_category_id))
            ->with(ProductCards::relations())
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->limit(self::RECOMMENDATIONS)
            ->get();
    }
}
