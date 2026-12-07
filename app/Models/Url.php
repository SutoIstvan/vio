<?php

namespace App\Models;

use App\Enums\Locale;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A storefront address of a model in one locale. The primary row is the
 * live address; older rows are kept so their links 301 to the primary one.
 *
 * @property int $id
 * @property string $urlable_type
 * @property int $urlable_id
 * @property Locale $locale
 * @property string $path
 * @property bool $is_primary
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Url extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'locale',
        'path',
        'is_primary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'is_primary' => 'boolean',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function urlable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function primary(Builder $query): void
    {
        $query->where('is_primary', true);
    }

    /**
     * Absolute URL of this address.
     */
    public function toUrl(): string
    {
        return $this->locale->url($this->path);
    }
}
