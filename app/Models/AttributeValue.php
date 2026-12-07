<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Carbon\CarbonImmutable;
use Database\Factories\AttributeValueFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One value of a product attribute: "Ефіопія", "Натуральна", "Ягоди".
 *
 * @property int $id
 * @property int $product_attribute_id
 * @property string $value
 * @property string $slug
 * @property string|null $color
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ProductAttribute|null $productAttribute
 * @property-read Collection<int, Product> $products
 */
class AttributeValue extends Model
{
    /** @use HasFactory<AttributeValueFactory> */
    use HasFactory, HasLocalizedFields;

    /**
     * @var list<string>
     */
    public array $translatable = ['value'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'value',
        'slug',
        'color',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // The search text of products contains the value in both languages.
        static::saved(function (AttributeValue $value): void {
            if ($value->wasChanged('value')) {
                $value->products->each->refreshSearchText();
            }
        });

        // Landings own addresses: delete them through Eloquent so their
        // `urls` rows go too (the foreign key only restricts).
        static::deleting(function (AttributeValue $value): void {
            $value->filterLandings()->get()->each->delete();
        });
    }

    /**
     * @return BelongsTo<ProductAttribute, $this>
     */
    public function productAttribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * @return HasMany<FilterLanding, $this>
     */
    public function filterLandings(): HasMany
    {
        return $this->hasMany(FilterLanding::class);
    }
}
