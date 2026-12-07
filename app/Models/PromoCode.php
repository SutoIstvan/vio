<?php

namespace App\Models;

use App\Enums\PromoCodeType;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A discount code typed in the cart. It is checked again on every cart
 * calculation, so a cart that drops below its minimum loses the discount.
 *
 * @property int $id
 * @property string $code
 * @property PromoCodeType $type
 * @property int $value
 * @property int|null $min_subtotal
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int|null $usage_limit
 * @property int $used_count
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'type',
        'value',
        'min_subtotal',
        'starts_at',
        'ends_at',
        'usage_limit',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'used_count' => 0,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PromoCodeType::class,
            'value' => 'integer',
            'min_subtotal' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normalize($value));
    }

    /**
     * "  vio10 " → "VIO10".
     */
    public static function normalize(string $code): string
    {
        return Str::upper(trim($code));
    }

    public static function findByCode(string $code): ?self
    {
        return self::query()->where('code', self::normalize($code))->first();
    }

    /**
     * Why the code can't be used for goods worth $subtotal now, in the
     * visitor's language; null when it applies.
     */
    public function rejectionFor(int $subtotal): ?string
    {
        $now = CarbonImmutable::now();

        $key = match (true) {
            ! $this->is_active,
            $this->starts_at !== null && $this->starts_at->isAfter($now) => 'invalid',
            $this->ends_at !== null && $this->ends_at->isBefore($now) => 'expired',
            $this->usage_limit !== null && $this->used_count >= $this->usage_limit => 'used_up',
            $this->min_subtotal !== null && $subtotal < $this->min_subtotal => 'min_subtotal',
            default => null,
        };

        if ($key === null) {
            return null;
        }

        $message = __("storefront.cart.promo.errors.{$key}", [
            'amount' => $this->min_subtotal === null ? '' : Money::format($this->min_subtotal),
        ]);

        return is_string($message) ? $message : null;
    }

    /**
     * The discount in kopecks on goods worth $subtotal (never more than them).
     */
    public function discountFor(int $subtotal): int
    {
        $discount = match ($this->type) {
            PromoCodeType::Percent => (int) round($subtotal * min($this->value, 100) / 100),
            PromoCodeType::Fixed => $this->value,
        };

        return min($discount, $subtotal);
    }
}
