<?php

namespace App\Models;

use App\Enums\Locale;
use App\Support\NovaPoshta\DirectorySearch;
use Carbon\CarbonImmutable;
use Database\Factories\NpCityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A city or village from the Nova Poshta directory, copied locally by
 * np:sync-directory. Keyed by the Nova Poshta ref.
 *
 * @property string $ref
 * @property string $name_uk
 * @property string $name_ru
 * @property string|null $area_uk
 * @property string|null $area_ru
 * @property string|null $type_uk
 * @property string|null $type_ru
 * @property string $search
 * @property int $warehouses_count
 * @property bool $is_active
 * @property CarbonImmutable|null $synced_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class NpCity extends Model
{
    /** @use HasFactory<NpCityFactory> */
    use HasFactory;

    protected $primaryKey = 'ref';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref',
        'name_uk',
        'name_ru',
        'area_uk',
        'area_ru',
        'type_uk',
        'type_ru',
        'search',
        'warehouses_count',
        'is_active',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'warehouses_count' => 'integer',
            'is_active' => 'boolean',
            'synced_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<NpWarehouse, $this>
     */
    public function warehouses(): HasMany
    {
        return $this->hasMany(NpWarehouse::class, 'city_ref', 'ref');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Cities whose Ukrainian or Russian name contains the typed text; names
     * that start with it come first, then the cities with more branches.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, string $text): void
    {
        DirectorySearch::apply($query, $text);
        $query->orderByDesc('warehouses_count')->orderBy('name_uk');
    }

    public function name(Locale $locale): string
    {
        return $locale === Locale::Ru ? $this->name_ru : $this->name_uk;
    }

    /**
     * "Полтавська обл.", for telling apart places with the same name; null
     * when the name already says it ("Абазівка (Полтавський р-н, Полтавська обл)").
     */
    public function area(Locale $locale): ?string
    {
        $area = $locale === Locale::Ru ? $this->area_ru : $this->area_uk;

        if ($area === null || $area === '' || str_contains($this->name($locale), '(')) {
            return null;
        }

        return "{$area} обл.";
    }
}
