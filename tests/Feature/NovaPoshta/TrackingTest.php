<?php

use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * An order on its way under waybill $ttn.
 */
function orderInTransit(string $ttn, OrderStatus $status = OrderStatus::Shipped): Order
{
    return Order::factory()->status($status)->create(['ttn' => $ttn, 'ttn_ref' => "ref-{$ttn}", 'phone' => '+380671234567']);
}

/**
 * Tracking answers: waybill number => [status code, status text].
 *
 * @param  array<string, array{0: string, 1: string}>  $statuses
 */
function fakeTracking(array $statuses): void
{
    fakeNovaPoshta([
        'TrackingDocument.getStatusDocuments' => fn (array $properties): array => array_values(array_filter(array_map(
            fn (array $document): ?array => isset($statuses[$document['DocumentNumber']])
                ? ['Number' => $document['DocumentNumber'], 'StatusCode' => $statuses[$document['DocumentNumber']][0], 'Status' => $statuses[$document['DocumentNumber']][1]]
                : null,
            $properties['Documents'],
        ))),
    ]);
}

test('parcels on their way move their orders along', function () {
    $this->freezeSecond();
    $inTransit = orderInTransit('1001');
    $arrived = orderInTransit('1002', OrderStatus::InTransit);
    $received = orderInTransit('1003', OrderStatus::Arrived);
    $refused = orderInTransit('1004');
    $notHandedOver = orderInTransit('1005');
    fakeTracking([
        '1001' => ['5', 'Відправлення прямує до міста Львів'],
        '1002' => ['7', 'Прибув у відділення'],
        '1003' => ['9', 'Відправлення отримано'],
        '1004' => ['103', 'Відмова одержувача'],
        '1005' => ['1', 'Відправник самостійно створив цю накладну'],
    ]);

    $this->artisan('np:track')->assertSuccessful();

    expect($inTransit->fresh()->status)->toBe(OrderStatus::InTransit)
        ->and($arrived->fresh()->status)->toBe(OrderStatus::Arrived)
        ->and($received->fresh())->status->toBe(OrderStatus::Delivered)->delivered_at->not->toBeNull()
        ->and($refused->fresh()->status)->toBe(OrderStatus::Refused)
        ->and($notHandedOver->fresh())
        ->status->toBe(OrderStatus::Shipped)
        ->np_status_code->toBe(1)
        ->np_status_text->toBe('Відправник самостійно створив цю накладну')
        ->np_status_updated_at->toEqual(now())
        ->and($inTransit->statusChanges()->latest('id')->first()->comment)
        ->toBe('Нова пошта: Відправлення прямує до міста Львів');
});

test('the recipient phone is sent to get the full status', function () {
    orderInTransit('1001');
    fakeTracking([]);

    $this->artisan('np:track')->assertSuccessful();

    expect(novaPoshtaCalls())->toBe([
        ['TrackingDocument.getStatusDocuments', ['Documents' => [['DocumentNumber' => '1001', 'Phone' => '380671234567']]]],
    ]);
});

test('a status that would move the order back is recorded but not applied', function () {
    $order = orderInTransit('1001', OrderStatus::Arrived);
    fakeTracking(['1001' => ['5', 'Відправлення прямує до міста Львів']]);

    $this->artisan('np:track')->assertSuccessful();

    expect($order->fresh())->status->toBe(OrderStatus::Arrived)->np_status_code->toBe(5);
});

test('delivered orders and orders without a waybill are not asked about', function () {
    orderInTransit('1001', OrderStatus::Delivered);
    Order::factory()->status(OrderStatus::Processing)->create();
    fakeTracking([]);

    $this->artisan('np:track')->assertSuccessful();

    expect(novaPoshtaCalls())->toBe([]);
});
