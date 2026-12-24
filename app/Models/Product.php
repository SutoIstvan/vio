<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\ProductRelationType;
use App\Enums\ProductType;
use App\Enums\RoastLevel;
use App\Enums\Unit;
use App\Jobs\EmbedProduct;
use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasUrls;
use App\Models\Contracts\Addressable;
use App\Support\Media\ResponsivePicture;
use App\Support\Search\ProductIndexer;
use App\Support\Search\SearchText;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A product of the catalog: coffee first, plus groceries. Its address is
 * flat (/efiopiia-irhacheffe), so moving it to another category never
 * changes the URL. Prices and stock live on the variants (pack sizes).
 *
 * @property int $id
 * @property ProductType $type
 * @property Unit $unit
 * @property int|null $primary_category_id
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $region
 * @property string|null $farm
 * @property string|null $variety
 * @property int|null $altitude_min
 * @property int|null $altitude_max
 * @property RoastLevel|null $roast_level
 * @property string|null $sca_score
 * @property int|null $acidity
 * @property int|null $body
 * @property int|null $sweetness
 * @property int|null $bitterness
 * @property string|null $ingredients
 * @property string|null $allergens
 * @property array<string, int|float|string|null>|null $nutrition
 * @property string|null $storage_conditions
 * @property string|null $shelf_life
 * @property string|null $manufacturer
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $position
 * @property string|null $search_text
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Category|null $primaryCategory
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, ProductVariant> $variants
 * @property-read Collection<int, GrindOption> $grindOptions
 * @property-read Collection<int, AttributeValue> $attributeValues
 */
class Product extends Model implements Addressable, HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasLocalizedFields, HasUrls, InteractsWithMedia;

    /**
     * Taste scales of the coffee profile, rated 1–5.
     *
     * @var list<string>
     */
    public const array TASTE_SCALES = ['acidity', 'body', 'sweetness', 'bitterness'];

    /**
     * Nutrition facts per 100 g / 100 ml, in the order of a food label.
     * Energy is in kJ and kcal, the rest in grams.
     *
     * @var list<string>
     */
    public const array NUTRIENTS = ['energy_kj', 'energy_kcal', 'fat', 'saturated_fat', 'carbohydrates', 'sugars', 'protein', 'salt'];

    /**
     * @var list<string>
     */
    public array $translatable = [
        'name',
        'slug',
        'short_description',
        'description',
        'meta_title',
        'meta_description',
        'region',
        'variety',
        'ingredients',
        'allergens',
        'storage_conditions',
        'shelf_life',
        'manufacturer',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'unit',
        'primary_category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'meta_title',
        'meta_description',
        'region',
        'farm',
        'variety',
        'altitude_min',
        'altitude_max',
        'roast_level',
        'sca_score',
        'acidity',
        'body',
        'sweetness',
        'bitterness',
        'ingredients',
        'allergens',
        'nutrition',
        'storage_conditions',
        'shelf_life',
        'manufacturer',
        'is_active',
        'is_featured',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'coffee',
        'unit' => 'g',
        'is_active' => false,
        'is_featured' => false,
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'unit' => Unit::class,
            'nutrition' => 'array',
            'roast_level' => RoastLevel::class,
            'sca_score' => 'decimal:2',
            'altitude_min' => 'integer',
            'altitude_max' => 'integer',
            'acidity' => 'integer',
            'body' => 'integer',
            'sweetness' => 'integer',
            'bitterness' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Product $product): void {
            $product->refreshSearchText();
        });

        // A product deleted for good leaves its addresses as redirects to
        // its category, so links and search results don't end in a 404.
        static::deleting(function (Product $product): void {
            $product->redirectAddressesToCategory();
        });
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('position');
    }

    /**
     * Loaded variants know their product (for the unit of their size label)
     * without another query.
     *
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->chaperone()->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    /**
     * @return BelongsToMany<GrindOption, $this>
     */
    public function grindOptions(): BelongsToMany
    {
        return $this->belongsToMany(GrindOption::class)->orderBy('position')->orderBy('grind_options.id');
    }

    /**
     * Country, processing, brew methods, flavour notes, …
     *
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class)->orderBy('position')->orderBy('attribute_values.id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function similarProducts(): BelongsToMany
    {
        return $this->relatedProducts(ProductRelationType::Similar);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function crossSellProducts(): BelongsToMany
    {
        return $this->relatedProducts(ProductRelationType::CrossSell);
    }

    /**
     * Products that list this one as "bought together" (cart suggestions).
     *
     * @return BelongsToMany<Product, $this>
     */
    public function crossSellOf(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_relations', 'related_product_id', 'product_id')
            ->withPivotValue('type', ProductRelationType::CrossSell->value);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    protected function relatedProducts(ProductRelationType $type): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_relations', 'product_id', 'related_product_id')
            ->withPivotValue('type', $type->value);
    }

    /**
     * Products a visitor of the given language may see in listings: active,
     * purchasable in some variant and with a version in that language (and,
     * by law, in Ukrainian).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleIn(Builder $query, Locale $locale): void
    {
        $query->where('is_active', true)
            ->whereHas('variants', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('urls', fn (Builder $query) => $query->where('locale', Locale::default())->where('is_primary', true))
            ->when(! $locale->isDefault(), fn (Builder $query) => $query
                ->whereHas('urls', fn (Builder $query) => $query->where('locale', $locale)->where('is_primary', true)));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        ResponsivePicture::registerConversions($this);
    }

    /**
     * A language version exists once it has a name and a slug.
     */
    public function hasVersionIn(Locale $locale): bool
    {
        return $this->translation('name', $locale) !== null
            && $this->translation('slug', $locale) !== null;
    }

    /**
     * Russian is only ever published alongside Ukrainian (state-language law).
     */
    public function isPublishedIn(Locale $locale): bool
    {
        return $this->is_active
            && $this->hasVersionIn(Locale::default())
            && $this->hasVersionIn($locale);
    }

    public function urlPathFor(Locale $locale): ?string
    {
        return $this->hasVersionIn($locale) ? $this->translation('slug', $locale) : null;
    }

    /**
     * The variant preselected on the product page and added by quick-add
     * buttons: the one marked default, else the first purchasable one.
     */
    public function defaultVariant(): ?ProductVariant
    {
        $variants = $this->variants->where('is_active', true);

        return $variants->firstWhere('is_default', true)
            ?? $variants->first(fn (ProductVariant $variant): bool => $variant->stockStatus()->isAvailableNow())
            ?? $variants->first(fn (ProductVariant $variant): bool => $variant->stockStatus()->isPurchasable())
            ?? $variants->first();
    }

    /**
     * Values of one attribute ("country", "flavor", …) of this product.
     *
     * @return Collection<int, AttributeValue>
     */
    public function valuesOf(string $attributeCode): Collection
    {
        return $this->attributeValues
            ->filter(fn (AttributeValue $value): bool => $value->productAttribute?->code === $attributeCode)
            ->values();
    }

    /**
     * Rebuild the lowercase search text (both languages, SKUs, origin,
     * notes, categories) without firing model events.
     */
    public function refreshSearchText(): void
    {
        $this->load(['variants', 'attributeValues', 'categories']);

        $text = SearchText::build([
            $this->getTranslations('name'),
            $this->getTranslations('region'),
            $this->getTranslations('variety'),
            $this->farm,
            $this->variants->pluck('sku')->all(),
            $this->attributeValues->map(fn (AttributeValue $value): array => $value->getTranslations('value'))->all(),
            $this->categories->map(fn (Category $category): array => $category->getTranslations('name'))->all(),
        ]);

        $this->newQuery()->whereKey($this->getKey())->update(['search_text' => $text]);
        $this->search_text = $text;
        $this->syncOriginalAttribute('search_text');

        // The same changes concern the assistant's search by meaning.
        if (ProductIndexer::isEnabled()) {
            EmbedProduct::dispatch($this->id);
        }
    }

    protected function redirectAddressesToCategory(): void
    {
        $this->loadMissing(['urls', 'primaryCategory.urls']);

        $category = $this->primaryCategory;

        foreach ($this->urls as $url) {
            $target = $category !== null && $category->isPublishedIn($url->locale)
                ? $category->primaryUrl($url->locale)
                : null;

            Redirect::query()->updateOrCreate(
                ['from_path' => $url->locale->path($url->path)],
                ['to_path' => $url->locale->path($target->path ?? ''), 'status_code' => 301],
            );
        }
    }
}
