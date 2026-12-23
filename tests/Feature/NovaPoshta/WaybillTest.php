<?php

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs($this->manager = User::factory()->admin()->create());
    config(['novaposhta.sender' => [
        'counterparty_ref' => 'sender-ref',
        'contact_ref' => 'sender-contact-ref',
        'city_ref' => 'sender-city-ref',
        'warehouse_ref' => 'sender-warehouse-ref',
        'phone' => '+380991112233',
    ]]);
});

/**
 * A confirmed order with directory refs and two 250 g packs.
 *
 * @param  array<string, mixed>  $attributes
 */
function shippableOrder(array $attributes = []): Order
{
    $order = Order::factory()->status(OrderStatus::Confirmed)->create([
        'np_city_ref' => 'city-ref',
        'np_warehouse_ref' => 'warehouse-ref',
        'total' => 126050,
        'email' => 'olena@example.com',
        ...$attributes,
    ]);
    OrderItem::factory()->for($order)->create([
        'product_variant_id' => ProductVariant::factory()->create(['shipping_weight_grams' => 300])->id,
        'quantity' => 2,
    ]);

    return $order;
}

/**
 * Nova Poshta answers for a waybill made without trouble.
 *
 * @return array<string, mixed>
 */
function waybillAnswers(): array
{
    return [
        'Counterparty.save' => [['Ref' => 'recipient-ref', 'ContactPerson' => ['data' => [['Ref' => 'recipient-contact-ref']]]]],
        'Address.save' => [['Ref' => 'address-ref']],
        'InternetDocument.save' => [['Ref' => 'ttn-ref', 'IntDocNumber' => '20450000000001', 'CostOnSite' => 97.5]],
    ];
}

/**
 * @return array<string, mixed>
 */
function sentProperties(string $method): array
{
    foreach (novaPoshtaCalls() as [$called, $properties]) {
        if ($called === $method) {
            return $properties;
        }
    }

    throw new RuntimeException("{$method} was not called");
}

test('a manager makes the waybill of a confirmed order and the order is shipped', function () {
    $this->travelTo('2026-12-07 10:00');
    $order = shippableOrder();
    fakeNovaPoshta(waybillAnswers());

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('createWaybill', data: ['weight' => 0.8, 'declared_value' => 1300, 'description' => 'Кава'])
        ->assertHasNoFormErrors()
        ->assertNotified('ТТН 20450000000001 створено');

    expect($order->fresh())
        ->ttn->toBe('20450000000001')
        ->ttn_ref->toBe('ttn-ref')
        ->np_delivery_cost->toBe(9750)
        ->status->toBe(OrderStatus::Shipped)
        ->and($order->statusChanges()->pluck('to_status')->all())
        ->toBe([OrderStatus::Processing, OrderStatus::Shipped])
        ->and(sentProperties('Counterparty.save'))->toBe([
            'CounterpartyProperty' => 'Recipient',
            'CounterpartyType' => 'PrivatePerson',
            'FirstName' => 'Олена',
            'LastName' => 'Коваленко',
            'Phone' => ltrim($order->phone, '+'),
            'Email' => 'olena@example.com',
        ])
        ->and(sentProperties('InternetDocument.save'))->toBe([
            'PayerType' => 'Recipient',
            'PaymentMethod' => 'Cash',
            'DateTime' => '07.12.2026',
            'CargoType' => 'Parcel',
            'ServiceType' => 'WarehouseWarehouse',
            'Weight' => '0.8',
            'SeatsAmount' => '1',
            'Description' => 'Кава',
            'Cost' => '1300',
            'CitySender' => 'sender-city-ref',
            'Sender' => 'sender-ref',
            'SenderAddress' => 'sender-warehouse-ref',
            'ContactSender' => 'sender-contact-ref',
            'SendersPhone' => '380991112233',
            'CityRecipient' => 'city-ref',
            'Recipient' => 'recipient-ref',
            'RecipientAddress' => 'warehouse-ref',
            'ContactRecipient' => 'recipient-contact-ref',
            'RecipientsPhone' => ltrim($order->phone, '+'),
        ]);
});

test('a parcel locker waybill gives the box size', function () {
    $order = shippableOrder(['delivery_method' => DeliveryMethod::Postomat]);
    fakeNovaPoshta(waybillAnswers());

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('createWaybill', data: ['weight' => 1, 'length' => 40, 'width' => 20, 'height' => 10])
        ->assertHasNoFormErrors();

    expect(sentProperties('InternetDocument.save')['OptionsSeat'])->toBe([[
        'volumetricVolume' => '2',
        'volumetricLength' => '40',
        'volumetricWidth' => '20',
        'volumetricHeight' => '10',
        'weight' => '1',
    ]]);
});

test('a courier waybill goes to the street address made for the recipient', function () {
    $order = shippableOrder([
        'delivery_method' => DeliveryMethod::Courier,
        'np_warehouse_ref' => null,
        'np_street_ref' => 'street-ref',
        'np_house' => '22',
        'np_flat' => '5',
    ]);
    fakeNovaPoshta(waybillAnswers());

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])->callAction('createWaybill');

    // Prefilled: two 300 g packs and the box; the order total rounded up to hryvnias.
    expect(sentProperties('InternetDocument.save'))->toMatchArray(['Weight' => '0.7', 'Cost' => '1261'])
        ->and(sentProperties('Address.save'))
        ->toBe(['CounterpartyRef' => 'recipient-ref', 'StreetRef' => 'street-ref', 'BuildingNumber' => '22', 'Flat' => '5'])
        ->and(sentProperties('InternetDocument.save'))
        ->toMatchArray(['ServiceType' => 'WarehouseDoors', 'RecipientAddress' => 'address-ref']);
});

test('when Nova Poshta refuses the waybill the order stays as it was', function () {
    $order = shippableOrder();
    fakeNovaPoshta([...waybillAnswers(), 'InternetDocument.save' => 'RecipientsPhone is invalid']);

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('createWaybill')
        ->assertNotified('ТТН не створено');

    expect($order->fresh())->ttn->toBeNull()->status->toBe(OrderStatus::Confirmed);
});

test('without the sender settings no waybill is attempted', function () {
    config(['novaposhta.sender.warehouse_ref' => null]);
    $order = shippableOrder();
    fakeNovaPoshta([]);

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction('createWaybill')
        ->assertNotified('ТТН не створено');

    Http::assertNothingSent();
});

test('an order not confirmed yet or already sent gets no waybill', function (OrderStatus $status, ?string $ttn) {
    $order = shippableOrder(['status' => $status, 'ttn' => $ttn]);

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])->assertActionHidden('createWaybill');
})->with([
    'awaiting payment' => [OrderStatus::AwaitingPayment, null],
    'shipped' => [OrderStatus::Shipped, '20450000000001'],
]);

test('a waybill not handed over yet is deleted and the order goes back to processing', function () {
    $order = shippableOrder(['status' => OrderStatus::Shipped, 'ttn' => '20450000000001', 'ttn_ref' => 'ttn-ref']);
    fakeNovaPoshta(['InternetDocument.delete' => [['Ref' => 'ttn-ref']]]);

    Livewire::test(ViewOrder::class, ['record' => $order->uuid])
        ->callAction(TestAction::make('deleteWaybill'))
        ->assertNotified('ТТН видалено');

    expect(sentProperties('InternetDocument.delete'))->toBe(['DocumentRefs' => 'ttn-ref'])
        ->and($order->fresh())
        ->ttn->toBeNull()
        ->ttn_ref->toBeNull()
        ->status->toBe(OrderStatus::Processing);
});

test('waybills are made in bulk for the confirmed orders among those chosen', function () {
    $confirmed = shippableOrder();
    $unpaid = shippableOrder(['status' => OrderStatus::AwaitingPayment]);
    fakeNovaPoshta(waybillAnswers());

    Livewire::test(ListOrders::class)
        ->selectTableRecords([$confirmed->id, $unpaid->id])
        ->callAction(TestAction::make('createWaybills')->table()->bulk())
        ->assertNotified('Створено ТТН: 1');

    expect($confirmed->fresh()->status)->toBe(OrderStatus::Shipped)
        ->and($unpaid->fresh()->ttn)->toBeNull();
});

test('shipped waybills go into one registry', function () {
    $first = shippableOrder(['status' => OrderStatus::Shipped, 'ttn' => '20450000000001', 'ttn_ref' => 'ttn-1']);
    $second = shippableOrder(['status' => OrderStatus::Shipped, 'ttn' => '20450000000002', 'ttn_ref' => 'ttn-2']);
    $notShipped = shippableOrder();
    fakeNovaPoshta(['ScanSheet.insertDocuments' => [['Ref' => 'sheet-ref', 'Number' => '105-00000048']]]);

    Livewire::test(ListOrders::class)
        ->selectTableRecords([$first->id, $second->id, $notShipped->id])
        ->callAction(TestAction::make('createScanSheet')->table()->bulk())
        ->assertNotified('Реєстр 105-00000048: 2 ТТН');

    expect(sentProperties('ScanSheet.insertDocuments')['DocumentRefs'])->toEqualCanonicalizing(['ttn-1', 'ttn-2'])
        ->and($first->fresh()->np_scan_sheet_number)->toBe('105-00000048')
        ->and($notShipped->fresh()->np_scan_sheet_ref)->toBeNull();
});

test('labels are printed through the shop, keeping the API key on the server', function () {
    $order = shippableOrder(['ttn' => '20450000000001', 'ttn_ref' => 'ttn-ref']);
    config(['novaposhta.api_key' => 'secret-key']);
    Http::preventStrayRequests();
    Http::fake(['my.novaposhta.ua/*' => Http::response('%PDF-1.4 labels')]);

    $this->get("/admin/np/print/marking?orders={$order->id}")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertContent('%PDF-1.4 labels');

    Http::assertSent(fn ($request): bool => urldecode($request->url()) === 'https://my.novaposhta.ua/orders/printMarking100x100/orders[]/ttn-ref/type/pdf/apiKey/secret-key');
});

test('only admins print Nova Poshta documents', function () {
    $order = shippableOrder(['ttn_ref' => 'ttn-ref']);
    $this->actingAs(User::factory()->create());

    $this->get("/admin/np/print/marking?orders={$order->id}")->assertForbidden();
});
