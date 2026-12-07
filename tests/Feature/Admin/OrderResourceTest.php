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

test('a finished order has no status to change to', function () {
    $order = Order::factory()->status(OrderStatus::Cancelled)->create();

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->assertActionHidden('changeStatus');
});
