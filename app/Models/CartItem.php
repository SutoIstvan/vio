<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CartItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a cart: a pack (variant), its grind for coffee, and how many.
 *
 * @property int $id
 * @property int $cart_id
 * @property int $product_variant_id
 * @property int|null $grind_option_id
 * @property int $quantity
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Cart $cart
 * @property-read ProductVariant $variant
 * @property-read GrindOption|null $grindOption
 */
class CartItem extends Model
{
    /** @use HasFactory<CartItemFactory> */
    use HasFactory;

    /**
     * Changing a line keeps the cart alive (pruning looks at its updated_at).
     *
     * @var list<string>
     */
    protected $touches = ['cart'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_variant_id',
        'grind_option_id',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<GrindOption, $this>
     */
    public function grindOption(): BelongsTo
    {
        return $this->belongsTo(GrindOption::class);
    }
}
