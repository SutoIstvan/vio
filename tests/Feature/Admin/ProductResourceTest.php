<?php

use App\Enums\Availability;
use App\Enums\Locale;
use App\Enums\ProductType;
use App\Enums\Unit;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin creates a coffee with its pack priced in hryvnias, categories and characteristics', function () {
    $undoRepeaterFake = Repeater::fake();
    $category = Category::factory()->create(['name' => ['uk' => 'Кава в зернах']]);
    $ethiopia = AttributeValue::factory()
        ->for(ProductAttribute::factory()->country(), 'productAttribute')
        ->create(['value' => ['uk' => 'Ефіопія', 'ru' => 'Эфиопия']]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => ['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'],
            'slug' => ['uk' => 'efiopiia-irhacheffe', 'ru' => 'efiopiya-irgacheffe'],
            'type' => ProductType::Coffee,
            'is_active' => true,
            'primary_category_id' => $category->id,
            'categories' => [$category->id],
            'attribute_values_country' => [$ethiopia->id],
            'variants' => [[
                'sku' => 'ETH-250',
                'net_quantity' => 250,
                'price' => '420.50',
                'availability' => Availability::InStock,
                'stock_qty' => 0,
                'is_default' => true,
                'is_active' => true,
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();
    $product = Product::sole();

    expect($product->urlFor(Locale::Ru))->toBe(url('ru/efiopiya-irgacheffe'))
        ->and($product->variants->sole()->price)->toBe(42050)
        ->and($product->categories->modelKeys())->toBe([$category->id])
        ->and($product->attributeValues->modelKeys())->toBe([$ethiopia->id])
        ->and($product->search_text)->toContain('eth 250')->toContain('кава в зернах')->toContain('эфиопия');
});

test('product images are stored on the public disk', function () {
    Storage::fake('local');
    Storage::fake('public');
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => ['uk' => 'Ефіопія Іргачеффе'],
            'slug' => ['uk' => 'efiopiia-irhacheffe'],
            'images' => [UploadedFile::fake()->image('ethiopia.png')],
            'variants' => [[
                'sku' => 'ETH-250',
                'net_quantity' => 250,
                'price' => '420',
                'availability' => Availability::InStock,
                'stock_qty' => 0,
                'is_active' => true,
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();
    $media = Product::sole()->getFirstMedia('images');

    expect($media)->not->toBeNull()
        ->and($media->disk)->toBe('public');

    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
});

test('an admin creates olive oil sold by volume with its food information', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => ['uk' => 'Оливкова олія Extra Virgin'],
            'slug' => ['uk' => 'olyvkova-oliia-extra-virgin'],
            'type' => ProductType::Grocery,
            'unit' => Unit::Milliliter,
            'ingredients' => ['uk' => 'олія оливкова нерафінована'],
            'nutrition' => ['energy_kcal' => '824', 'fat' => '91.6'],
            'variants' => [[
                'sku' => 'OIL-500',
                'net_quantity' => 500,
                'price' => '420',
                'availability' => Availability::InStock->value,
                'stock_qty' => 0,
                'is_active' => true,
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();
    $oil = Product::sole();

    expect($oil->unit)->toBe(Unit::Milliliter)
        ->and($oil->variants->sole()->sizeLabel())->toBe('500 мл')
        ->and($oil->translation('ingredients', Locale::Uk))->toBe('олія оливкова нерафінована')
        ->and((float) $oil->nutrition['fat'])->toBe(91.6);
});

test('any product can be sold on order', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => ['uk' => 'Пармезан'],
            'slug' => ['uk' => 'parmezan'],
            'type' => ProductType::Grocery,
            'variants' => [[
                'sku' => 'CHS-200',
                'price' => '340',
                'availability' => Availability::OnOrder->value,
                'stock_qty' => 0,
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect(Product::sole()->variants->sole()->availability)->toBe(Availability::OnOrder);
});

test('a new pack counts its stock, so it goes on order by itself once sold out', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->assertSchemaStateSet(['variants.0.track_stock' => true]);

    $undoRepeaterFake();
});

test('only coffee can be roasted to order', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => ['uk' => 'Пармезан'],
            'slug' => ['uk' => 'parmezan'],
            'type' => ProductType::Grocery,
            'variants' => [[
                'sku' => 'CHS-200',
                'price' => '340',
                'availability' => Availability::RoastToOrder->value,
                'stock_qty' => 0,
            ]],
        ])
        ->call('create')
        ->assertHasFormErrors(['variants.0.availability']);

    $undoRepeaterFake();
});

test('editing a product shows its prices in hryvnias', function () {
    $product = Product::factory()->withVariant(42050)->create();
    $variant = $product->variants->sole();

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertSchemaStateSet(["variants.record-{$variant->id}.price" => '420.50']);
});

test('changing one characteristic keeps the values of the others', function () {
    $country = ProductAttribute::factory()->country()->create();
    $processing = ProductAttribute::factory()->create(['code' => ProductAttribute::PROCESSING]);
    $ethiopia = AttributeValue::factory()->for($country, 'productAttribute')->create();
    $kenya = AttributeValue::factory()->for($country, 'productAttribute')->create();
    $washed = AttributeValue::factory()->for($processing, 'productAttribute')->create();
    $product = Product::factory()->withVariant()->create();
    $product->attributeValues()->attach([$ethiopia->id, $washed->id]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertSchemaStateSet(['attribute_values_country' => [$ethiopia->id], 'attribute_values_processing' => [$washed->id]])
        ->fillForm(['attribute_values_country' => [$kenya->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->attributeValues()->pluck('attribute_values.id')->sort()->values()->all())
        ->toBe([$kenya->id, $washed->id]);
});

test('a product address that belongs to a category is rejected', function () {
    Category::factory()->create(['slug' => ['uk' => 'kava-v-zernakh']]);

    Livewire::test(CreateProduct::class)
        ->fillForm(['name' => ['uk' => 'Кава в зернах'], 'slug' => ['uk' => 'kava-v-zernakh']])
        ->call('create')
        ->assertHasFormErrors(['slug.uk' => 'Ця адреса вже використовується іншою сторінкою.']);
});

test('the product list finds products the way the storefront search does', function () {
    $ethiopia = Product::factory()->withVariant()->create(['name' => ['uk' => 'Ефіопія Іргачеффе']]);
    $colombia = Product::factory()->withVariant()->create(['name' => ['uk' => 'Колумбія Уїла']]);

    Livewire::test(ListProducts::class)
        ->searchTable('tasjgsz')
        ->assertCanSeeTableRecords([$ethiopia])
        ->assertCanNotSeeTableRecords([$colombia]);
});
