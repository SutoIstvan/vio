<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Money;
use App\Support\Orders\InvalidOrderTransition;
use App\Support\Orders\OrderStateMachine;
use Illuminate\Support\Facades\DB;

/**
 * The goods on order came from the supplier: their prices are confirmed
 * (or changed, as agreed with the buyer), the totals follow, and the order
 * goes on as if just placed — to payment, or to the manager for cash on
 * delivery.
 */
class ConfirmBackorder
{
    public function __construct(protected OrderStateMachine $stateMachine) {}

    /**
     * @param  array<int, int>  $prices  unit price in kopecks by order item id; missing lines keep theirs
     *
     * @throws InvalidOrderTransition when the order isn't waiting for goods
     */
    public function handle(Order $order, array $prices, ?string $comment = null, ?User $by = null): void
    {
        DB::transaction(function () use ($order, $prices, $comment, $by): void {
            // Two managers confirming at once: the second one finds it done.
            $status = Order::query()->lockForUpdate()->findOrFail($order->id)->status;

            if ($status !== OrderStatus::AwaitingStock) {
                throw InvalidOrderTransition::between($status, $order->payment_method->initialOrderStatus());
            }

            $changes = [];

            $order->items()->where('is_backorder', true)->get()->each(function (OrderItem $item) use ($prices, &$changes): void {
                $price = $prices[$item->id] ?? $item->unit_price;

                if ($price === $item->unit_price) {
                    return;
                }

                $changes[] = sprintf('%s: %s → %s', $item->product_name, Money::format($item->unit_price), Money::format($price));
                $item->update(['unit_price' => $price, 'total' => $price * $item->quantity]);
            });

            $order->recalculateTotals();
            $order->save();

            $note = $changes === [] ? 'Товар надійшов, ціни підтверджено.' : 'Товар надійшов. Нові ціни: '.implode('; ', $changes).'.';

            $this->stateMachine->transition(
                $order,
                $order->payment_method->initialOrderStatus(),
                implode(' ', array_filter([$note, $comment])),
                $by,
            );
        });
    }
}
