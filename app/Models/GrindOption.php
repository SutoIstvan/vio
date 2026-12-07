<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Carbon\CarbonImmutable;
use Database\Factories\GrindOptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * How the coffee is ground for the buyer: whole bean, for espresso, for a
 * cezve, … An option of the order line, not a variant.
 *
 * @property int $id
 * @property string $name
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class GrindOption extends Model
{
    /** @use HasFactory<GrindOptionFactory> */
    use HasFactory, HasLocalizedFields;

    /**
     * @var list<string>
     */
    public array $translatable = ['name'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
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

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
