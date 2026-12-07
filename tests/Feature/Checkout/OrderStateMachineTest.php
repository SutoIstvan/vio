<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\Orders\InvalidOrderTransition;
use App\Support\Orders\OrderStateMachine;

test('an allowed status change is recorded with who made it and when', function () {
    $this->freezeSecond();
    $manager = User::factory()->admin()->create();
    $order = Order::factory()->status(OrderStatus::Processing)->create();

    app(OrderStateMachine::class)->transition($order, OrderStatus::Shipped, 'ТТН 2045…', $manager);

    expect($order->fresh())
        ->status->toBe(OrderStatus::Shipped)
        ->shipped_at->toEqual(now()->toImmutable())
        ->and($order->statusChanges()->sole()->only(['from_status', 'to_status', 'comment', 'user_id']))
        ->toBe([
            'from_status' => OrderStatus::Processing,
            'to_status' => OrderStatus::Shipped,
            'comment' => 'ТТН 2045…',
            'user_id' => $manager->id,
        ]);
});

test('a status cannot jump to one not allowed after it', function () {
    $order = Order::factory()->status(OrderStatus::AwaitingPayment)->create();

    expect(fn () => app(OrderStateMachine::class)->transition($order, OrderStatus::Delivered))
        ->toThrow(InvalidOrderTransition::class, 'Статус «Очікує оплату» не можна змінити на «Отримано».');

    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->statusChanges()->count())->toBe(0);
});

test('a cancelled order returns its packs to stock and its use of the promo code', function () {
    $tracked = ProductVariant::factory()->create(['track_stock' => true, 'stock_qty' => 4]);
    $untracked = ProductVariant::factory()->create(['stock_qty' => 0]);
    $promo = PromoCode::factory()->create();
    $promo->increment('used_count');
    $order = Order::factory()->create(['promo_code_id' => $promo->id]);
    OrderItem::factory()->for($order)->create(['product_variant_id' => $tracked->id, 'quantity' => 3]);
    OrderItem::factory()->for($order)->create(['product_variant_id' => $untracked->id, 'quantity' => 2]);
    OrderItem::factory()->for($order)->create(['product_variant_id' => null]);

    app(OrderStateMachine::class)->transition($order, OrderStatus::Cancelled);

    expect($tracked->fresh()->stock_qty)->toBe(7)
        ->and($untracked->fresh()->stock_qty)->toBe(0)
        ->and($promo->fresh()->used_count)->toBe(0)
        ->and($order->fresh()->cancelled_at)->not->toBeNull();
});
