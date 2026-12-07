<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasUrls;
use App\Models\Contracts\Addressable;
use Carbon\CarbonImmutable;
use Database\Factories\FilterLandingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An indexable page of a category narrowed to one attribute value, with
 * its own address and texts: "Кава в зернах з Ефіопії" at
 * /kava-v-zernakh/efiopiia. Other filter combinations stay noindex.
 *
 * @property int $id
 * @property int $category_id
 * @property int $attribute_value_id
 * @property string $h1
 * @property string $slug
 * @property string|null $description
 * @property string|null $seo_text
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Category $category
 * @property-read AttributeValue $attributeValue
 */
class FilterLanding extends Model implements Addressable
{
    /** @use HasFactory<FilterLandingFactory> */
    use HasFactory, HasLocalizedFields, HasUrls;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'h1',
        'slug',
        'description',
        'seo_text',
        'meta_title',
        'meta_description',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'attribute_value_id',
        'h1',
        'slug',
        'description',
        'seo_text',
        'meta_title',
        'meta_description',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<AttributeValue, $this>
     */
    public function attributeValue(): BelongsTo
    {
        return $this->belongsTo(AttributeValue::class);
    }

    /**
     * A language version exists once it has a heading and a slug.
     */
    public function hasVersionIn(Locale $locale): bool
    {
        return $this->translation('h1', $locale) !== null
            && $this->translation('slug', $locale) !== null;
    }

    /**
     * Published with its category, and in Russian only alongside Ukrainian.
     */
    public function isPublishedIn(Locale $locale): bool
    {
        return $this->is_active
            && $this->hasVersionIn(Locale::default())
            && $this->hasVersionIn($locale)
            && $this->category->isPublishedIn($locale);
    }

    public function urlPathFor(Locale $locale): ?string
    {
        if (! $this->hasVersionIn($locale)) {
            return null;
        }

        $categoryPath = $this->category->urlPathFor($locale);

        return $categoryPath === null ? null : $categoryPath.'/'.$this->translation('slug', $locale);
    }
}
