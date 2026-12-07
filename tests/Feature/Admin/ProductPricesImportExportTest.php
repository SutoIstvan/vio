<?php

use App\Enums\Availability;
use App\Filament\Exports\ProductVariantExporter;
use App\Filament\Imports\ProductVariantImporter;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an import updates the price and stock of a pack found by SKU and keeps empty cells', function () {
    $variant = ProductVariant::factory()->outOfStock()->create([
        'sku' => 'ETH-250',
        'price' => 39000,
        'compare_at_price' => 48000,
        'stock_qty' => 0,
    ]);

    ProductVariantImporter::test()
        ->import([
            'sku' => 'ETH-250',
            'price' => '420,50',
            'compare_at_price' => '',
            'stock_qty' => '12',
            'availability' => 'in_stock',
            'is_active' => '',
        ])
        ->assertImported();

    $variant->refresh();

    expect($variant->price)->toBe(42050)
        ->and($variant->compare_at_price)->toBe(48000)
        ->and($variant->stock_qty)->toBe(12)
        ->and($variant->availability)->toBe(Availability::InStock)
        ->and($variant->is_active)->toBeTrue();
});

test('an imported price is read in hryvnias the way people type it', function (string $price, int $kopecks) {
    $variant = ProductVariant::factory()->create(['sku' => 'ETH-250']);

    ProductVariantImporter::test()
        ->import(['sku' => 'ETH-250', 'price' => $price])
        ->assertImported();

    expect($variant->refresh()->price)->toBe($kopecks);
})->with([
    'whole hryvnias' => ['420', 42000],
    'decimal comma' => ['420,50', 42050],
    'currency word' => ['420.5 грн', 42050],
    'thousands and sign' => ['1 250 ₴', 125000],
]);

test('a row with an unknown SKU fails and changes nothing', function () {
    $variant = ProductVariant::factory()->create(['sku' => 'ETH-250', 'price' => 39000]);

    ProductVariantImporter::test()
        ->import(['sku' => 'ETH-1000', 'price' => '420'])
        ->assertHasRowFailure('Артикул «ETH-1000» не знайдено.');

    expect($variant->refresh()->price)->toBe(39000);
});

test('a price that is not a number is rejected', function () {
    $variant = ProductVariant::factory()->create(['sku' => 'ETH-250', 'price' => 39000]);

    ProductVariantImporter::test()
        ->import(['sku' => 'ETH-250', 'price' => 'договірна'])
        ->assertHasErrors(['price']);

    expect($variant->refresh()->price)->toBe(39000);
});

test('an exported pack has its prices in hryvnias in the columns the import reads', function () {
    $product = Product::factory()->create(['name' => ['uk' => 'Ефіопія Іргачеффе']]);
    $variant = ProductVariant::factory()->for($product)->create([
        'sku' => 'ETH-250',
        'net_quantity' => 250,
        'price' => 42050,
        'compare_at_price' => 48000,
        'stock_qty' => 7,
        'availability' => Availability::InStock,
    ]);

    expect(ProductVariantExporter::test()->export($variant))
        ->toBe(['ETH-250', 'Ефіопія Іргачеффе', '250 г', '420.50', '480', '7', 'in_stock', '1']);
});

test('the export from the product list holds the packs of the products the list shows', function () {
    Storage::fake('local');
    $ethiopia = Product::factory()->create(['name' => ['uk' => 'Ефіопія Іргачеффе']]);
    ProductVariant::factory()->for($ethiopia)->create(['sku' => 'ETH-250']);
    ProductVariant::factory()->for($ethiopia)->create(['sku' => 'ETH-1000']);
    $colombia = Product::factory()->create(['name' => ['uk' => 'Колумбія Уїла']]);
    ProductVariant::factory()->for($colombia)->create(['sku' => 'COL-250']);

    Livewire::test(ListProducts::class)
        ->searchTable('Ефіопія')
        ->callAction(ExportAction::class)
        ->assertHasNoFormErrors();

    $export = Export::sole();
    $disk = $export->getFileDisk();
    $rows = collect($disk->files($export->getFileDirectory()))
        ->reject(fn (string $file): bool => str_ends_with($file, 'headers.csv'))
        ->filter(fn (string $file): bool => str_ends_with($file, '.csv'))
        ->map(fn (string $file): string => (string) $disk->get($file))
        ->implode('');

    expect($rows)->toContain('ETH-250')->toContain('ETH-1000')->not->toContain('COL-250');
});
