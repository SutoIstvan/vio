<?php

namespace App\Models;

use App\Enums\Locale;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The meaning of a product's text in one language as a vector of length 1,
 * so the dot product of two vectors is their similarity. Kept as base64 of
 * 32-bit floats: compact and the same in every database.
 *
 * @property int $id
 * @property int $product_id
 * @property Locale $locale
 * @property string $content_hash
 * @property string $embedding
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Product $product
 */
class ProductEmbedding extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'locale',
        'content_hash',
        'embedding',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @param  array<float>  $vector
     */
    public static function encode(array $vector): string
    {
        return base64_encode(pack('g*', ...self::normalize($vector)));
    }

    /**
     * @return list<float>
     */
    public function vector(): array
    {
        return array_values((array) unpack('g*', (string) base64_decode($this->embedding, true)));
    }

    /**
     * @param  array<float>  $vector
     * @return list<float>
     */
    public static function normalize(array $vector): array
    {
        $length = sqrt(array_sum(array_map(fn (float|int $value): float => $value * $value, $vector)));

        return array_values(array_map(fn (float|int $value): float => $length > 0 ? $value / $length : 0.0, $vector));
    }
}
