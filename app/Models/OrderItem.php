<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bought pack, as it was at the moment of the order: names in both
 * languages, size, grind and price are copies, not references.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_variant_id
 * @property string $product_name
 * @property string $sku
 * @property string|null $size_label
 * @property string|null $grind_name
 * @property int $unit_price
 * @property int $quantity
 * @property bool $is_backorder
 * @property int $total
 * @property-read Order $order
 * @property-read ProductVariant|null $variant
 */
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory, HasLocalizedFields;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    public array $translatable = ['product_name', 'grind_name'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_variant_id',
        'product_name',
        'sku',
        'size_label',
        'grind_name',
        'unit_price',
        'quantity',
        'is_backorder',
        'total',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_backorder' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'is_backorder' => 'boolean',
            'total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
