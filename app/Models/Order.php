<?php

namespace App\Models;

use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A placed order. Lines, names and prices are snapshots: later changes to
 * the catalog don't change what was bought. The status changes only
 * through OrderStateMachine.
 *
 * @property int $id
 * @property int|null $number
 * @property string $uuid
 * @property int|null $parent_id
 * @property int|null $user_id
 * @property Locale $locale
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property PaymentMethod $payment_method
 * @property DeliveryMethod $delivery_method
 * @property string $first_name
 * @property string $last_name
 * @property string|null $middle_name
 * @property string $phone
 * @property string|null $email
 * @property string|null $comment
 * @property bool $do_not_call
 * @property int|null $backorder_days
 * @property int $subtotal
 * @property int $discount_total
 * @property int $shipping_total
 * @property int $total
 * @property string $currency
 * @property int|null $promo_code_id
 * @property string|null $promo_code
 * @property string|null $np_city_ref
 * @property string $np_city_name
 * @property string|null $np_warehouse_ref
 * @property string|null $np_warehouse_name
 * @property string|null $np_street_ref
 * @property string|null $np_street_name
 * @property string|null $np_house
 * @property string|null $np_flat
 * @property string|null $ttn
 * @property string|null $ttn_ref
 * @property int|null $np_delivery_cost
 * @property int|null $np_status_code
 * @property string|null $np_status_text
 * @property CarbonImmutable|null $np_status_updated_at
 * @property string|null $np_scan_sheet_ref
 * @property string|null $np_scan_sheet_number
 * @property string|null $ip
 * @property string|null $user_agent
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $shipped_at
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, OrderStatusChange> $statusChanges
 * @property-read User|null $user
 * @property-read PromoCode|null $promoCode
 * @property-read Order|null $parent
 * @property-read Collection<int, Order> $children
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /** Public numbers start at 10001: a shop with order №1 looks empty. */
    public const int NUMBER_OFFSET = 10000;

    /**
     * Status fields are set here only when the order is placed; later they
     * change through OrderStateMachine.
     *
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'parent_id',
        'user_id',
        'locale',
        'status',
        'payment_status',
        'payment_method',
        'delivery_method',
        'first_name',
        'last_name',
        'middle_name',
        'phone',
        'email',
        'comment',
        'do_not_call',
        'backorder_days',
        'subtotal',
        'discount_total',
        'shipping_total',
        'total',
        'promo_code_id',
        'promo_code',
        'np_city_ref',
        'np_city_name',
        'np_warehouse_ref',
        'np_warehouse_name',
        'np_street_ref',
        'np_street_name',
        'np_house',
        'np_flat',
        'ip',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'delivery_method' => DeliveryMethod::class,
            'do_not_call' => 'boolean',
            'backorder_days' => 'integer',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'shipping_total' => 'integer',
            'total' => 'integer',
            'np_delivery_cost' => 'integer',
            'np_status_code' => 'integer',
            'np_status_updated_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'shipped_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            $order->number = self::NUMBER_OFFSET + $order->id;
            $order->saveQuietly();
        });
    }

    /**
     * The public order page is addressed by uuid, never by the guessable id.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Orders whose parcel is on its way: np:track asks Nova Poshta about them.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTrackable(Builder $query): void
    {
        $query->whereNotNull('ttn')->whereIn('status', [OrderStatus::Shipped, OrderStatus::InTransit, OrderStatus::Arrived]);
    }

    /**
     * Orders a waybill can be made for: confirmed and not sent yet.
     */
    public function canCreateWaybill(): bool
    {
        return $this->ttn === null && in_array($this->status, [OrderStatus::Confirmed, OrderStatus::Processing], true);
    }

    /**
     * The public Nova Poshta tracking page of the parcel.
     */
    public function trackingUrl(): ?string
    {
        return $this->ttn === null ? null : 'https://novaposhta.ua/tracking/?cargo_number='.$this->ttn;
    }

    /**
     * When its goods on order are due from the supplier; null for orders
     * without such goods.
     */
    public function backorderDueOn(): ?CarbonImmutable
    {
        return $this->backorder_days === null ? null : $this->created_at?->addDays($this->backorder_days)->startOfDay();
    }

    /**
     * Totals after the line prices changed: the discount stays as it was
     * when the order was placed.
     */
    public function recalculateTotals(): void
    {
        $this->subtotal = (int) $this->items()->sum('total');
        $this->total = max(0, $this->subtotal - $this->discount_total);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->chaperone()->orderBy('id');
    }

    /**
     * @return HasMany<OrderStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PromoCode, $this>
     */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /**
     * The order this one was split from: it holds the goods that were in
     * stock and was sent first.
     *
     * @return BelongsTo<Order, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Orders split from this one: the goods on order, sent later.
     *
     * @return HasMany<Order, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    /**
     * "Шевченко Тарас Григорович".
     */
    public function customerName(): string
    {
        return implode(' ', array_filter([$this->last_name, $this->first_name, $this->middle_name]));
    }

    /**
     * Where the parcel goes: "Київ, Відділення №12" or "Київ, вул. Хрещатик, 1, кв. 5".
     */
    public function deliveryAddress(): string
    {
        $place = $this->delivery_method->toPickupPoint()
            ? [$this->np_warehouse_name]
            : [$this->np_street_name, $this->np_house, $this->np_flat === null ? null : "кв. {$this->np_flat}"];

        return implode(', ', array_filter([$this->np_city_name, ...$place]));
    }
}
