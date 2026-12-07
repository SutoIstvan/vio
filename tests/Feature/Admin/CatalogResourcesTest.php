<?php

use App\Enums\Locale;
use App\Filament\Resources\FilterLandings\Pages\CreateFilterLanding;
use App\Filament\Resources\ProductAttributes\Pages\CreateProductAttribute;
use App\Filament\Resources\ProductAttributes\Pages\EditProductAttribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\ProductAttribute;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin creates a landing page under its category address', function () {
    $beans = Category::factory()->create(['slug' => ['uk' => 'kava-v-zernakh']]);
    $ethiopia = AttributeValue::factory()->for(ProductAttribute::factory()->country(), 'productAttribute')->create();

    Livewire::test(CreateFilterLanding::class)
        ->fillForm([
            'category_id' => $beans->id,
            'attribute_value_id' => $ethiopia->id,
            'h1' => ['uk' => 'Ефіопська кава в зернах'],
            'slug' => ['uk' => 'efiopiia'],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(FilterLanding::sole()->urlFor(Locale::Uk))->toBe(url('kava-v-zernakh/efiopiia'));
});

test('a second landing for the same category and filter value is rejected', function () {
    $landing = FilterLanding::factory()
        ->for(AttributeValue::factory()->for(ProductAttribute::factory()->country(), 'productAttribute'))
        ->create();

    Livewire::test(CreateFilterLanding::class)
        ->fillForm([
            'category_id' => $landing->category_id,
            'attribute_value_id' => $landing->attribute_value_id,
            'h1' => ['uk' => 'Ще одна сторінка'],
            'slug' => ['uk' => 'shche-odna'],
        ])
        ->call('create')
        ->assertHasFormErrors(['attribute_value_id' => 'Для цієї категорії така сторінка вже є.']);
});

test('an admin creates a characteristic with its values in both languages', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProductAttribute::class)
        ->fillForm([
            'code' => 'variety',
            'name' => ['uk' => 'Сорт', 'ru' => 'Сорт'],
            'is_filterable' => true,
            'values' => [
                ['value' => ['uk' => 'Гейша', 'ru' => 'Гейша'], 'slug' => 'geisha'],
                ['value' => ['uk' => 'Бурбон', 'ru' => 'Бурбон'], 'slug' => 'burbon'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();
    $values = ProductAttribute::sole()->values;

    expect($values->pluck('slug')->all())->toBe(['geisha', 'burbon'])
        ->and($values->first()->translation('value', Locale::Ru))->toBe('Гейша');
});

test('value slugs of one characteristic must differ', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProductAttribute::class)
        ->fillForm([
            'code' => 'variety',
            'name' => ['uk' => 'Сорт'],
            'values' => [
                ['value' => ['uk' => 'Гейша'], 'slug' => 'geisha'],
                ['value' => ['uk' => 'Гейша Панама'], 'slug' => 'geisha'],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['values.1.slug' => 'Поле у адресі містить значення, яке дублюється.']);

    $undoRepeaterFake();
    $this->assertDatabaseCount('product_attributes', 0);
});

test('characteristics the storefront relies on cannot be deleted', function () {
    $country = ProductAttribute::factory()->country()->create();

    Livewire::test(EditProductAttribute::class, ['record' => $country->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);
});
