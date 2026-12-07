<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A visitor's cart, kept on the server: found by the cart cookie for
 * guests and by the user for signed-in buyers. Prices are never stored
 * here — CartPricing reads them from the variants on every request.
 *
 * @property int $id
 * @property string $token
 * @property int|null $user_id
 * @property int|null $promo_code_id
 * @property string $locale
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, CartItem> $items
 * @property-read PromoCode|null $promoCode
 * @property-read User|null $user
 */
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory, MassPrunable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'token',
        'user_id',
        'promo_code_id',
        'locale',
    ];

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->chaperone()->orderBy('id');
    }

    /**
     * @return BelongsTo<PromoCode, $this>
     */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Guest carts nobody touched for the cookie's lifetime.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()
            ->whereNull('user_id')
            ->where('updated_at', '<', CarbonImmutable::now()->subDays((int) config('shop.cart.lifetime_days')));
    }
}
