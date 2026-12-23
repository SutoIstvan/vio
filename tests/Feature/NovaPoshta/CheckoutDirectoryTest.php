<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\NpCity;
use App\Models\NpWarehouse;
use App\Models\Product;

/**
 * A guest cart of $quantity packs weighing $grams each, sent with the
 * following requests.
 */
function parcelCart(int $grams, int $quantity = 1): Cart
{
    $variant = Product::factory()->withRussian()->withVariant(42000, ['shipping_weight_grams' => $grams])->create()->variants->sole();
    $cart = Cart::factory()->create();
    CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
    // JSON requests carry cookies only with credentials, as the browser's fetch does.
    test()->withCredentials()->withCookie('cart_token', $cart->token);

    return $cart;
}

test('cities are found by their Ukrainian or Russian name, the biggest first', function () {
    $kyiv = NpCity::factory()->create(['warehouses_count' => 7000]);
    NpCity::factory()->named('Київець', 'Киевец')->create(['warehouses_count' => 2]);
    NpCity::factory()->named('Львів', 'Львов')->create(['warehouses_count' => 3000]);
    NpCity::factory()->named('Кийове', 'Кийово')->create(['is_active' => false]);

    $this->getJson('/checkout/np/cities?q=КИЇВ')
        ->assertOk()
        ->assertJsonPath('cities.*.name', ['Київ', 'Київець'])
        ->assertJsonPath('cities.0', ['ref' => $kyiv->ref, 'name' => 'Київ', 'area' => 'Київська обл.']);

    $this->getJson('/ru/checkout/np/cities?q=киев')
        ->assertJsonPath('cities.*.name', ['Киев', 'Киевец']);

    $this->getJson('/checkout/np/cities')
        ->assertJsonPath('cities.*.name', ['Київ', 'Львів', 'Київець']);
});

test('pickup points are those of the city and kind chosen that take the parcel', function () {
    parcelCart(grams: 7000, quantity: 3);
    $city = NpCity::factory()->create();
    $branch = NpWarehouse::factory()->for($city, 'city')->create(['max_weight_kg' => null]);
    NpWarehouse::factory()->for($city, 'city')->number('7')->create(['max_weight_kg' => 10]);
    NpWarehouse::factory()->for($city, 'city')->number('8')->create(['is_active' => false]);
    NpWarehouse::factory()->for($city, 'city')->postomat()->create(['max_weight_kg' => 30]);
    NpWarehouse::factory()->create();

    $this->getJson("/checkout/np/warehouses?city={$city->ref}&method=np_warehouse")
        ->assertOk()
        ->assertExactJson(['warehouses' => [['ref' => $branch->ref, 'name' => 'Відділення №12: вул. Хрещатик, 22']]]);

    $this->getJson("/checkout/np/warehouses?city={$city->ref}&method=np_courier")
        ->assertExactJson(['warehouses' => []]);
});

test('a pickup point is found by its number before the addresses that contain it', function () {
    $city = NpCity::factory()->create();
    NpWarehouse::factory()->for($city, 'city')->number('30', 'вул. Привокзальна, 12')->create();
    NpWarehouse::factory()->for($city, 'city')->number('120')->create();
    NpWarehouse::factory()->for($city, 'city')->number('12')->create();

    $this->getJson("/ru/checkout/np/warehouses?city={$city->ref}&method=np_warehouse&q=12")
        ->assertJsonPath('warehouses.*.name', [
            'Отделение №12: вул. Хрещатик, 22',
            'Отделение №120: вул. Хрещатик, 22',
            'Отделение №30: вул. Привокзальна, 12',
        ]);
});

test('streets come from Nova Poshta and are remembered', function () {
    $city = NpCity::factory()->create();
    fakeNovaPoshta([
        'Address.getStreet' => [['Ref' => 'street-ref', 'Description' => 'Хрещатик', 'StreetsType' => 'вул.']],
    ]);

    $this->getJson("/checkout/np/streets?city={$city->ref}&q=Хрещ")
        ->assertExactJson(['streets' => [['ref' => 'street-ref', 'name' => 'вул. Хрещатик']]]);
    $this->getJson("/checkout/np/streets?city={$city->ref}&q=хрещ")
        ->assertJsonPath('streets.0.name', 'вул. Хрещатик');

    expect(novaPoshtaCalls())->toBe([
        ['Address.getStreet', ['CityRef' => $city->ref, 'FindByString' => 'хрещ', 'Limit' => '20']],
    ]);
});

test('when Nova Poshta is down the buyer types the street by hand', function () {
    $city = NpCity::factory()->create();
    fakeNovaPoshta(['Address.getStreet' => 'Service unavailable']);

    $this->getJson("/checkout/np/streets?city={$city->ref}&q=хрещ")
        ->assertOk()
        ->assertExactJson(['streets' => [], 'unavailable' => true]);
});

test('the delivery estimate comes from the Nova Poshta calculator, in the language of the page', function () {
    $this->travelTo('2026-12-07 10:00');
    config(['novaposhta.sender.city_ref' => 'sender-city']);
    parcelCart(grams: 300, quantity: 4);
    $city = NpCity::factory()->create();
    fakeNovaPoshta([
        'InternetDocument.getDocumentPrice' => [['Cost' => 97.5, 'AssessedCost' => 500]],
        'InternetDocument.getDocumentDeliveryDate' => [['DeliveryDate' => ['date' => '2026-12-08 15:00:00.000000']]],
    ]);

    $this->getJson("/ru/checkout/np/estimate?city={$city->ref}&method=np_courier")
        ->assertExactJson(['cost' => 9750, 'date' => '8 декабря']);

    // 1.3 kg and 1 680 ₴ are asked about as their bands: 1.5 kg, 2 000 ₴.
    expect(novaPoshtaCalls()[0])->toBe(['InternetDocument.getDocumentPrice', [
        'CitySender' => 'sender-city',
        'CityRecipient' => $city->ref,
        'ServiceType' => 'WarehouseDoors',
        'CargoType' => 'Parcel',
        'Weight' => '1.5',
        'Cost' => '2000',
        'SeatsAmount' => '1',
    ]]);
});

test('there is no estimate until the shop city is set', function () {
    config(['novaposhta.sender.city_ref' => null]);
    $city = NpCity::factory()->create();
    fakeNovaPoshta([]);

    $this->getJson("/checkout/np/estimate?city={$city->ref}&method=np_warehouse")
        ->assertExactJson(['cost' => null, 'date' => null]);
});
