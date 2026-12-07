<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Carbon\CarbonImmutable;
use Database\Factories\ProductAttributeFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A characteristic of products with a fixed list of values: country,
 * processing, brew methods, flavour notes, brand. Filterable attributes become
 * catalog filters; landing-allowed ones may get SEO landing pages.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_filterable
 * @property bool $is_landing_allowed
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, AttributeValue> $values
 */
class ProductAttribute extends Model
{
    /** @use HasFactory<ProductAttributeFactory> */
    use HasFactory, HasLocalizedFields;

    public const string COUNTRY = 'country';

    public const string PROCESSING = 'processing';

    public const string BREW_METHOD = 'brew_method';

    public const string FLAVOR = 'flavor';

    /** The trade mark of groceries (the product's brand for Google). */
    public const string BRAND = 'brand';

    /**
     * Attributes the storefront reads by code; they can't be deleted.
     *
     * @var list<string>
     */
    public const array SYSTEM_CODES = [self::COUNTRY, self::PROCESSING, self::BREW_METHOD, self::FLAVOR, self::BRAND];

    /**
     * @var list<string>
     */
    public array $translatable = ['name'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'is_filterable',
        'is_landing_allowed',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_filterable' => true,
        'is_landing_allowed' => false,
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_filterable' => 'boolean',
            'is_landing_allowed' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return HasMany<AttributeValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('position')->orderBy('id');
    }
}
