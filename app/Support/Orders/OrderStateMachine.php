<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The only way an order's status changes: allowed transitions only
 * (OrderStatus::next()), each one written to the status history.
 */
class OrderStateMachine
{
    /**
     * Record the status an order was placed in.
     */
    public function start(Order $order, ?string $comment = null): void
    {
        $order->statusChanges()->create([
            'from_status' => null,
            'to_status' => $order->status,
            'comment' => $comment,
        ]);
    }

    /**
     * @throws InvalidOrderTransition
     */
    public function transition(Order $order, OrderStatus $to, ?string $comment = null, ?User $by = null): void
    {
        DB::transaction(function () use ($order, $to, $comment, $by): void {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canChangeTo($to)) {
                throw InvalidOrderTransition::between($from, $to);
            }

            $order->status = $to;
            $this->stamp($order, $to);
            $order->save();

            $order->statusChanges()->create([
                'from_status' => $from,
                'to_status' => $to,
                'comment' => $comment,
                'user_id' => $by?->id,
            ]);

            if ($to === OrderStatus::Cancelled) {
                $this->releaseGoods($order);
            }
        });
    }

    protected function stamp(Order $order, OrderStatus $status): void
    {
        $now = CarbonImmutable::now();

        match ($status) {
            OrderStatus::Shipped => $order->shipped_at = $now,
            OrderStatus::Delivered => $order->delivered_at = $now,
            OrderStatus::Cancelled => $order->cancelled_at = $now,
            default => null,
        };
    }

    /**
     * A cancelled order gives back its packs to the stock and its use of
     * the promo code.
     */
    protected function releaseGoods(Order $order): void
    {
        $order->items()->with('variant')->get()->each(function (OrderItem $item): void {
            if ($item->variant?->track_stock) {
                ProductVariant::query()->whereKey($item->variant->id)->increment('stock_qty', $item->quantity);
            }
        });

        if ($order->promo_code_id !== null) {
            PromoCode::query()->whereKey($order->promo_code_id)->where('used_count', '>', 0)->decrement('used_count');
        }
    }
}
