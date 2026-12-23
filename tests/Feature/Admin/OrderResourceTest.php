<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs($this->manager = User::factory()->admin()->create());
});

test('orders are listed newest first and found by phone typed any way', function () {
    $older = Order::factory()->create(['created_at' => now()->subDay()]);
    $newer = Order::factory()->create(['phone' => '+380671234567']);

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
        ->searchTable('067 123-45-67')
        ->assertCanSeeTableRecords([$newer])
        ->assertCanNotSeeTableRecords([$older]);
});

test('an order card shows the order', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->assertOk()
        ->assertSee('Ефіопія Іргачеффе')
        ->assertSee('Київ, Відділення №12');
});

test('a manager moves an order to one of the next statuses', function () {
    $order = Order::factory()->status(OrderStatus::AwaitingPayment)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('changeStatus', data: ['status' => OrderStatus::Confirmed->value, 'comment' => 'Оплату перевірено'])
        ->assertHasNoFormErrors();

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->statusChanges()->sole()->user_id)->toBe($this->manager->id);
});

test('only the statuses allowed next can be chosen', function () {
    $order = Order::factory()->status(OrderStatus::AwaitingPayment)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('changeStatus', data: ['status' => OrderStatus::Delivered->value])
        ->assertHasFormErrors(['status']);

    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment);
});

test('a manager confirms the goods on order arrived at a new price, and the order goes on to payment', function () {
    $order = Order::factory()->status(OrderStatus::AwaitingStock)->create(['subtotal' => 102000, 'discount_total' => 2000, 'total' => 100000, 'backorder_days' => 14]);
    OrderItem::factory()->for($order)->create(['unit_price' => 42000, 'quantity' => 1, 'total' => 42000]);
    $onOrder = OrderItem::factory()->for($order)->create([
        'product_name' => ['uk' => 'Оливкова олія', 'ru' => 'Оливковое масло'],
        'unit_price' => 30000,
        'quantity' => 2,
        'is_backorder' => true,
        'total' => 60000,
    ]);

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('confirmBackorder', data: ["price_{$onOrder->id}" => '320'])
        ->assertHasNoFormErrors();

    expect($onOrder->fresh()->only(['unit_price', 'total']))->toBe(['unit_price' => 32000, 'total' => 64000])
        ->and($order->fresh()->only(['subtotal', 'discount_total', 'total']))->toBe(['subtotal' => 106000, 'discount_total' => 2000, 'total' => 104000])
        ->and($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment);
    expect($order->statusChanges()->sole())
        ->user_id->toBe($this->manager->id)
        ->comment->toBe("Товар надійшов. Нові ціни: Оливкова олія: 300\u{00A0}₴ → 320\u{00A0}₴.");
});

test('an order split in two links to its other part', function () {
    $first = Order::factory()->create();
    $second = Order::factory()->status(OrderStatus::AwaitingStock)->create(['parent_id' => $first->id, 'backorder_days' => 14]);

    Livewire::test(ViewOrder::class, ['record' => $first->uuid])
        ->assertOk()
        ->assertSee("№{$second->number}");
    Livewire::test(ViewOrder::class, ['record' => $second->uuid])
        ->assertOk()
        ->assertSee("№{$first->number}")
        ->assertSee('до 14 дн.');
});

test('goods can be confirmed as arrived only while the order waits for them', function () {
    $order = Order::factory()->status(OrderStatus::AwaitingPayment)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->assertActionHidden('confirmBackorder');
});

test('a finished order has no status to change to', function () {
    $order = Order::factory()->status(OrderStatus::Cancelled)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->assertActionHidden('changeStatus');
});
