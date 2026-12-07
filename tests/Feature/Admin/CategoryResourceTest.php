<?php

use App\Enums\Locale;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin creates a subcategory that lives under its parent address', function () {
    $beans = Category::factory()->withRussian()->create([
        'slug' => ['uk' => 'kava-v-zernakh', 'ru' => 'kofe-v-zernah'],
    ]);

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'parent_id' => $beans->id,
            'name' => ['uk' => 'Моносорти', 'ru' => 'Моносорта'],
            'slug' => ['uk' => 'monosorty', 'ru' => 'monosorta'],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $single = Category::query()->whereKeyNot($beans->id)->sole();

    expect($single->urlFor(Locale::Uk))->toBe(url('kava-v-zernakh/monosorty'))
        ->and($single->urlFor(Locale::Ru))->toBe(url('ru/kofe-v-zernah/monosorta'));
});

test('a subcategory may reuse a slug that is taken at the top level', function () {
    $beans = Category::factory()->create(['slug' => ['uk' => 'kava-v-zernakh']]);
    Product::factory()->create(['slug' => ['uk' => 'monosorty']]);

    Livewire::test(CreateCategory::class)
        ->fillForm(['parent_id' => $beans->id, 'name' => ['uk' => 'Моносорти'], 'slug' => ['uk' => 'monosorty']])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('a subcategory address that belongs to a landing of its parent is rejected', function () {
    $beans = Category::factory()->create(['slug' => ['uk' => 'kava-v-zernakh']]);
    FilterLanding::factory()->for($beans)->for(AttributeValue::factory())->create(['slug' => ['uk' => 'efiopiia']]);

    Livewire::test(CreateCategory::class)
        ->fillForm(['parent_id' => $beans->id, 'name' => ['uk' => 'Ефіопія'], 'slug' => ['uk' => 'efiopiia']])
        ->call('create')
        ->assertHasFormErrors(['slug.uk' => 'Ця адреса вже використовується іншою сторінкою.']);
});

test('a top-level category address used by a system route is rejected', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => ['uk' => 'Магазин'], 'slug' => ['uk' => 'shop']])
        ->call('create')
        ->assertHasFormErrors(['slug.uk' => 'Ця адреса зарезервована системною сторінкою сайту.']);
});

test('a category cannot be moved under itself or its subcategories', function () {
    $beans = Category::factory()->create();
    Category::factory()->childOf($beans)->create();
    $ground = Category::factory()->create();

    Livewire::test(EditCategory::class, ['record' => $beans->getRouteKey()])
        ->assertFormFieldExists('parent_id', fn (Select $field): bool => array_keys($field->getOptions()) === [$ground->id]);
});

test('a category with subcategories cannot be deleted', function () {
    $beans = Category::factory()->create();
    Category::factory()->childOf($beans)->create();

    Livewire::test(EditCategory::class, ['record' => $beans->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);
});
