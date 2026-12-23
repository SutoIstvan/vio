<?php

use App\Enums\Availability;
use App\Enums\ProductType;
use App\Enums\RoastLevel;
use App\Enums\Unit;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

function ethiopiaCoffee(): Product
{
    $category = Category::factory()->withRussian()->create([
        'name' => ['uk' => 'Кава в зернах', 'ru' => 'Кофе в зернах'],
        'slug' => ['uk' => 'kava-v-zernakh', 'ru' => 'kofe-v-zernah'],
    ]);

    return Product::factory()
        ->withVariant(42000, ['sku' => 'ETH-250'])
        ->inCategory($category)
        ->create([
            'name' => ['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'],
            'slug' => ['uk' => 'efiopiia-irhacheffe', 'ru' => 'efiopiya-irgacheffe'],
        ]);
}

function productSchema(TestResponse $response): string
{
    return collect($response->inertiaProps('head'))
        ->filter(fn (string $element) => str_contains($element, '"@type":"Product"'))
        ->implode("\n");
}

test('a product page shows the product with its price, breadcrumbs and offer', function () {
    ethiopiaCoffee();

    $response = $this->get('/efiopiia-irhacheffe');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/product')
            ->where('product.name', 'Ефіопія Іргачеффе')
            ->where('product.variants.0.price', 42000)
            ->where('product.variants.0.label', '250 г')
            ->where('product.variants.0.availability.value', 'in_stock')
            ->where('product.category', ['name' => 'Кава в зернах', 'url' => url('kava-v-zernakh')])
            ->where('breadcrumbs.1', ['label' => 'Кава в зернах', 'href' => url('kava-v-zernakh')])
            ->where('breadcrumbs.2', ['label' => 'Ефіопія Іргачеффе', 'href' => null]));

    expect(headTag($response, 'title'))->toContain('Ефіопія Іргачеффе — купити каву 250 г | Vio')
        ->and(productSchema($response))
        ->toContain('"sku":"ETH-250"')
        ->toContain('"price":"420.00"')
        ->toContain('"priceCurrency":"UAH"')
        ->toContain('"availability":"https://schema.org/InStock"');
});

test('the russian product page is in russian and points back to the ukrainian one', function () {
    ethiopiaCoffee();

    $response = $this->get('/ru/efiopiya-irgacheffe');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.name', 'Эфиопия Иргачеффе')
            ->where('product.variants.0.label', '250 г'));

    expect(hreflangLinks($response))->toBe([
        'uk-UA' => url('efiopiia-irhacheffe'),
        'ru-UA' => url('ru/efiopiya-irgacheffe'),
        'x-default' => url('efiopiia-irhacheffe'),
    ]);
});

test('several pack sizes are offered as a price range with the price of 100 g', function () {
    $product = ethiopiaCoffee();
    ProductVariant::factory()->for($product)->create(['net_quantity' => 1000, 'price' => 140000]);

    $response = $this->get('/efiopiia-irhacheffe');

    $response->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.unitPrice', ['price' => 16800, 'per' => '100 г'])
        ->where('product.variants.1.label', '1 кг')
        ->where('product.variants.1.unitPrice', ['price' => 14000, 'per' => '100 г']));

    expect(productSchema($response))
        ->toContain('"@type":"AggregateOffer"')
        ->toContain('"lowPrice":"420.00"')
        ->toContain('"highPrice":"1400.00"');
});

test('olive oil is sold by volume with the price of 100 ml', function () {
    $oil = Product::factory()->grocery(Unit::Milliliter)->create(['slug' => ['uk' => 'olyvkova-oliia']]);
    ProductVariant::factory()->for($oil)->create(['net_quantity' => 500, 'price' => 42000, 'is_default' => true]);
    ProductVariant::factory()->for($oil)->create(['net_quantity' => 1000, 'price' => 78000]);

    $this->get('/olyvkova-oliia')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.unit', 'ml')
            ->where('product.variants.0.label', '500 мл')
            ->where('product.variants.0.unitPrice', ['price' => 8400, 'per' => '100 мл'])
            ->where('product.variants.1.label', '1 л')
            ->where('product.profile', null));
});

test('a grocery shows its ingredients, allergens, nutrition facts and storage', function () {
    Product::factory()->grocery()->withVariant()->create([
        'slug' => ['uk' => 'shokolad'],
        'ingredients' => ['uk' => 'какао терте, цукор, какао-масло'],
        'allergens' => ['uk' => 'Може містити сліди горіхів.'],
        'nutrition' => ['energy_kj' => 2400, 'energy_kcal' => 580, 'fat' => 43, 'saturated_fat' => null, 'sugars' => 28.5, 'salt' => 0.02],
        'storage_conditions' => ['uk' => 'При температурі від +15 до +20 °C'],
        'shelf_life' => ['uk' => '18 місяців'],
    ]);

    $this->get('/shokolad')
        ->assertInertia(fn (Assert $page) => $page->where('product.food', [
            'ingredients' => 'какао терте, цукор, какао-масло',
            'allergens' => 'Може містити сліди горіхів.',
            'nutrition' => [
                ['key' => 'energy', 'value' => '2400 кДж / 580 ккал'],
                ['key' => 'fat', 'value' => '43 г'],
                ['key' => 'sugars', 'value' => '28,5 г'],
                ['key' => 'salt', 'value' => '0,02 г'],
            ],
            'nutritionPer' => '100 г',
            'storageConditions' => 'При температурі від +15 до +20 °C',
            'shelfLife' => '18 місяців',
            'manufacturer' => null,
        ]));
});

test('food information is left out when there is none to show', function (ProductType $type, array $attributes) {
    Product::factory()->withVariant()->create(['type' => $type, 'slug' => ['uk' => 'tovar'], ...$attributes]);

    $this->get('/tovar')->assertInertia(fn (Assert $page) => $page->where('product.food', null));
})->with([
    'coffee without a label filled in' => [ProductType::Coffee, []],
    'an accessory' => [ProductType::Accessory, ['ingredients' => ['uk' => 'кераміка']]],
]);

test('the product schema names the brand and barcode of a grocery', function () {
    $tuna = Product::factory()->grocery()->withVariant(attributes: ['barcode' => '8004030044005'])->create(['slug' => ['uk' => 'tunets']]);
    $tuna->attributeValues()->attach(AttributeValue::factory()
        ->for(ProductAttribute::factory()->brand(), 'productAttribute')
        ->create(['value' => ['uk' => 'Mare Blu', 'ru' => 'Mare Blu']]));

    $response = $this->get('/tunets');

    $response->assertInertia(fn (Assert $page) => $page->where('product.facts.0', ['key' => 'brand', 'value' => 'Mare Blu']));

    expect(productSchema($response))
        ->toContain('"brand":{"@type":"Brand","name":"Mare Blu"}')
        ->toContain('"gtin":"8004030044005"');
});

test('the shop is the brand of its own coffee', function () {
    ethiopiaCoffee();

    expect(productSchema($this->get('/efiopiia-irhacheffe')))->toContain('"brand":{"@type":"Brand","name":"Vio"}');
});

test('an unbranded grocery has no brand, and an internal code is not a GTIN', function () {
    Product::factory()->grocery()->withVariant(attributes: ['barcode' => 'VIO-INTERNAL'])->create(['slug' => ['uk' => 'rys']]);

    expect(productSchema($this->get('/rys')))->not->toContain('"brand"')->not->toContain('"gtin"');
});

test('a pack taken off sale is shown and marked as out of stock', function () {
    $product = ethiopiaCoffee();
    $product->variants()->update(['availability' => Availability::OutOfStock, 'track_stock' => true, 'stock_qty' => 0]);

    $response = $this->get('/efiopiia-irhacheffe');

    $response->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.availability', ['value' => 'out_of_stock', 'label' => Availability::OutOfStock->getLabel()])
        ->where('product.variants.0.onOrder', null));

    expect(productSchema($response))->toContain('"availability":"https://schema.org/OutOfStock"');
});

test('a counted pack goes on order by itself once the shelf is empty, and is offered to Google as a back order', function () {
    $product = ethiopiaCoffee();
    $product->variants()->update(['track_stock' => true, 'stock_qty' => 0]);

    $response = $this->get('/efiopiia-irhacheffe');

    $response->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.availability', ['value' => 'on_order', 'label' => 'Під замовлення'])
        ->where('product.variants.0.onOrder', ['days' => ['min' => 3, 'max' => 6], 'inStock' => null]));

    expect(productSchema($response))->toContain('"availability":"https://schema.org/BackOrder"');
});

test('a counted pack is in stock while packs are left on the shelf', function () {
    $product = ethiopiaCoffee();
    $product->variants()->update(['track_stock' => true, 'stock_qty' => 3]);

    $this->get('/efiopiia-irhacheffe')->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.availability.value', 'in_stock')
        ->where('product.variants.0.onOrder', ['days' => ['min' => 3, 'max' => 6], 'inStock' => 3]));
});

test('a pack set to "on order" by hand is always brought from the supplier', function () {
    $product = ethiopiaCoffee();
    $product->variants()->update(['availability' => Availability::OnOrder]);

    $this->get('/efiopiia-irhacheffe')->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.availability.value', 'on_order')
        ->where('product.variants.0.onOrder', ['days' => ['min' => 3, 'max' => 6], 'inStock' => null]));
});

test('a product that is not for sale is not found', function (Closure $makeProduct, string $path) {
    $makeProduct();

    $this->get($path)->assertNotFound();
})->with([
    'inactive' => [fn () => Product::factory()->inactive()->withVariant()->create(['slug' => ['uk' => 'kava']]), '/kava'],
    'without active variants' => [fn () => Product::factory()->withVariant(attributes: ['is_active' => false])->create(['slug' => ['uk' => 'kava']]), '/kava'],
    'without a russian version, in russian' => [fn () => Product::factory()->withVariant()->create(['slug' => ['uk' => 'kava']]), '/ru/kava'],
]);

test('the coffee profile shows the roast, taste scales, notes and origin', function () {
    $product = ethiopiaCoffee();
    $flavor = ProductAttribute::factory()->create(['code' => ProductAttribute::FLAVOR]);
    $product->attributeValues()->attach(AttributeValue::factory()->for($flavor, 'productAttribute')->create([
        'value' => ['uk' => 'Бергамот', 'ru' => 'Бергамот'],
        'color' => '#c9a227',
    ]));
    $product->update([
        'roast_level' => RoastLevel::Light,
        'sca_score' => 87.5,
        'acidity' => 5,
        'body' => 2,
        'altitude_min' => 1900,
        'altitude_max' => 2200,
    ]);

    $this->get('/efiopiia-irhacheffe')
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.profile.roast', ['label' => RoastLevel::Light->getLabel(), 'step' => 1])
            ->where('product.profile.scaScore', '87.5')
            ->where('product.profile.scales', [['key' => 'acidity', 'value' => 5], ['key' => 'body', 'value' => 2]])
            ->where('product.profile.flavorNotes', [['label' => 'Бергамот', 'color' => '#c9a227']])
            ->where('product.facts', [
                ['key' => 'altitude', 'value' => '1900–2200 м'],
                ['key' => 'roast', 'value' => RoastLevel::Light->getLabel()],
            ]));
});

test('grinds are offered for coffee beans but not for drip bags', function (ProductType $type, int $grinds) {
    $product = ethiopiaCoffee();
    $product->update(['type' => $type]);
    $product->grindOptions()->attach(GrindOption::factory()->create());

    $this->get('/efiopiia-irhacheffe')
        ->assertInertia(fn (Assert $page) => $page->has('product.grindOptions', $grinds));
})->with([
    'coffee beans' => [ProductType::Coffee, 1],
    'drip bags' => [ProductType::Drip, 0],
]);

test('recommendations load after the page and fall back to the same category', function () {
    $product = ethiopiaCoffee();
    $sameCategory = Product::factory()->withVariant()->inCategory($product->primaryCategory)->create();
    $grinder = Product::factory()->withVariant()->create(['type' => ProductType::Accessory]);
    $product->crossSellProducts()->attach($grinder);

    $this->get('/efiopiia-irhacheffe')
        ->assertInertia(fn (Assert $page) => $page
            ->missing('recommendations')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('recommendations.crossSell.0.id', $grinder->id)
                ->has('recommendations.similar', 1)
                ->where('recommendations.similar.0.id', $sameCategory->id)));
});

test('a deleted product redirects to its category in each language', function () {
    ethiopiaCoffee()->delete();

    $this->get('/efiopiia-irhacheffe')->assertMovedPermanently()->assertRedirect(url('kava-v-zernakh'));
    $this->get('/ru/efiopiya-irgacheffe')->assertMovedPermanently()->assertRedirect(url('ru/kofe-v-zernah'));
});

test('a deleted product without a category redirects to the home page', function () {
    Product::factory()->withVariant()->create(['slug' => ['uk' => 'kava']])->delete();

    $this->get('/kava')->assertMovedPermanently()->assertRedirect(url('/'));
});
