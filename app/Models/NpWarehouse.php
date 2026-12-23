<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\NpWarehouseType;
use App\Support\NovaPoshta\DirectorySearch;
use Carbon\CarbonImmutable;
use Database\Factories\NpWarehouseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Nova Poshta branch or parcel locker, copied locally by
 * np:sync-directory. Keyed by the Nova Poshta ref.
 *
 * @property string $ref
 * @property string $city_ref
 * @property NpWarehouseType $type
 * @property string $number
 * @property string $name_uk
 * @property string $name_ru
 * @property string|null $short_address_uk
 * @property string|null $short_address_ru
 * @property string $search
 * @property int|null $max_weight_kg
 * @property string|null $latitude
 * @property string|null $longitude
 * @property array<string, string>|null $schedule
 * @property bool $is_active
 * @property CarbonImmutable|null $synced_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read NpCity|null $city
 */
class NpWarehouse extends Model
{
    /** @use HasFactory<NpWarehouseFactory> */
    use HasFactory;

    protected $primaryKey = 'ref';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref',
        'city_ref',
        'type',
        'number',
        'name_uk',
        'name_ru',
        'short_address_uk',
        'short_address_ru',
        'search',
        'max_weight_kg',
        'latitude',
        'longitude',
        'schedule',
        'is_active',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NpWarehouseType::class,
            'max_weight_kg' => 'integer',
            'schedule' => 'array',
            'is_active' => 'boolean',
            'synced_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<NpCity, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(NpCity::class, 'city_ref', 'ref');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Points that take a parcel this heavy.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTaking(Builder $query, int $weightGrams): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('max_weight_kg')
            ->orWhere('max_weight_kg', '>=', (int) ceil($weightGrams / 1000)));
    }

    /**
     * By the number ("12" finds №12 first) or by words of the address.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, string $text): void
    {
        $text = trim($text);

        if (ctype_digit($text)) {
            $query->where(fn (Builder $query) => $query
                ->where('number', 'like', $text.'%')
                ->orWhere(fn (Builder $query) => DirectorySearch::apply($query, $text)))
                // №12 first, then №120…, then the addresses with "12" in them.
                ->orderByRaw('number = ? desc, number like ? desc', [$text, $text.'%']);

            return;
        }

        DirectorySearch::apply($query, $text);
    }

    public function name(Locale $locale): string
    {
        return $locale === Locale::Ru ? $this->name_ru : $this->name_uk;
    }
}
