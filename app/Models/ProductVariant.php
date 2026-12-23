<?php

namespace App\Models;

use App\Enums\Availability;
use Carbon\CarbonImmutable;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A purchasable version of a product: a pack size — 250 g / 1 kg of coffee,
 * 500 ml / 1 l of olive oil — in the product's unit. Grind is not a
 * variant — it is an option of the order line, since the stock and the
 * price are the same.
 *
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property string|null $barcode
 * @property int|null $net_quantity
 * @property int $price
 * @property int|null $compare_at_price
 * @property int|null $cost_price
 * @property int $stock_qty
 * @property bool $track_stock
 * @property Availability $availability
 * @property int|null $shipping_weight_grams
 * @property bool $is_default
 * @property bool $is_active
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Product $product
 */
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'barcode',
        'net_quantity',
        'price',
        'compare_at_price',
        'cost_price',
        'stock_qty',
        'track_stock',
        'availability',
        'shipping_weight_grams',
        'is_default',
        'is_active',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stock_qty' => 0,
        'track_stock' => false,
        'availability' => 'in_stock',
        'is_default' => false,
        'is_active' => true,
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'availability' => Availability::class,
            'net_quantity' => 'integer',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'cost_price' => 'integer',
            'stock_qty' => 'integer',
            'track_stock' => 'boolean',
            'shipping_weight_grams' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (ProductVariant $variant): void {
            // One default variant per product.
            if ($variant->is_default && ($variant->wasRecentlyCreated || $variant->wasChanged('is_default'))) {
                static::query()
                    ->where('product_id', $variant->product_id)
                    ->whereKeyNot($variant->getKey())
                    ->update(['is_default' => false]);
            }

            if ($variant->wasChanged('sku') || $variant->wasRecentlyCreated) {
                $variant->product->refreshSearchText();
            }
        });

        static::deleted(function (ProductVariant $variant): void {
            $variant->product->refreshSearchText();
        });
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The availability shown to buyers. A tracked variant is in stock while
     * packs are left on the shelf and goes on order by itself when they run
     * out; only "out of stock" set by hand stops the sales.
     */
    public function stockStatus(): Availability
    {
        if ($this->track_stock && $this->canBeOrdered()) {
            return $this->stock_qty > 0 ? Availability::InStock : Availability::OnOrder;
        }

        return $this->availability;
    }

    /**
     * Whether a buyer may order more packs than are on the shelf: any
     * tracked pack in stock, and any pack sold on order.
     */
    public function canBeOrdered(): bool
    {
        return $this->availability === Availability::OnOrder
            || ($this->availability === Availability::InStock && $this->track_stock);
    }

    /**
     * How many of $quantity packs are not on the shelf and come from the
     * supplier. Their stock goes below zero when ordered: a negative stock
     * is what the shop owes to buyers.
     */
    public function packsOnOrder(int $quantity): int
    {
        if (! $this->canBeOrdered()) {
            return 0;
        }

        return $this->track_stock ? max(0, $quantity - max(0, $this->stock_qty)) : $quantity;
    }

    /**
     * "250 г", "1 кг", "500 мл", "1 л"; null for variants without a size
     * (accessories).
     */
    public function sizeLabel(): ?string
    {
        return $this->net_quantity === null ? null : $this->product->unit->format($this->net_quantity);
    }

    /**
     * Price of 100 g / 100 ml in kopecks, to compare pack sizes.
     */
    public function pricePer100(): ?int
    {
        return $this->net_quantity === null || $this->net_quantity === 0
            ? null
            : (int) round($this->price * 100 / $this->net_quantity);
    }

    /**
     * Discount in whole percent against the old price, if any.
     */
    public function discountPercent(): ?int
    {
        if ($this->compare_at_price === null || $this->compare_at_price <= $this->price) {
            return null;
        }

        return (int) round(100 - $this->price * 100 / $this->compare_at_price);
    }
}
