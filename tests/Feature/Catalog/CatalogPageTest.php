<?php

use App\Enums\Availability;
use App\Enums\Locale;
use App\Enums\ProductType;
use App\Enums\RoastLevel;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Inertia\Testing\AssertableInertia as Assert;

function beansCategory(): Category
{
    return Category::factory()->withRussian()->create([
        'name' => ['uk' => 'Кава в зернах', 'ru' => 'Кофе в зернах'],
        'slug' => ['uk' => 'kava-v-zernakh', 'ru' => 'kofe-v-zernah'],
    ]);
}

/**
 * @return array{ethiopia: AttributeValue, kenya: AttributeValue}
 */
function countries(): array
{
    $country = ProductAttribute::factory()->country()->create();

    return [
        'ethiopia' => AttributeValue::factory()->for($country, 'productAttribute')->create([
            'value' => ['uk' => 'Ефіопія', 'ru' => 'Эфиопия'],
            'slug' => 'efiopiia',
        ]),
        'kenya' => AttributeValue::factory()->for($country, 'productAttribute')->create([
            'value' => ['uk' => 'Кенія', 'ru' => 'Кения'],
            'slug' => 'keniia',
        ]),
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function coffeeFrom(Category $category, AttributeValue $country, array $attributes = []): Product
{
    return Product::factory()
        ->withVariant()
        ->inCategory($category)
        ->hasAttached($country, relationship: 'attributeValues')
        ->create($attributes);
}

function ethiopiaLanding(Category $category, AttributeValue $ethiopia): FilterLanding
{
    return FilterLanding::factory()->for($category)->for($ethiopia)->create([
        'h1' => ['uk' => 'Ефіопська кава в зернах'],
        'slug' => ['uk' => 'efiopiia'],
    ]);
}

test('the catalog lists the products that are for sale', function () {
    $category = beansCategory();
    $forSale = Product::factory()->withVariant(42000)->inCategory($category)->create();
    Product::factory()->inactive()->withVariant()->inCategory($category)->create();
    Product::factory()->inCategory($category)->create();

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/catalog')
            ->where('listing.heading', 'Каталог')
            ->where('products.total', 1)
            ->where('products.data.0.name', $forSale->translation('name', Locale::Uk))
            ->where('products.data.0.url', url($forSale->translation('slug', Locale::Uk)))
            ->where('products.data.0.price', 42000)
            ->where('listing.subcategories.0.href', url('kava-v-zernakh')));
});

test('a category lists the products of its subcategories, which live under its address', function () {
    $beans = beansCategory();
    $single = Category::factory()->childOf($beans)->create([
        'name' => ['uk' => 'Моносорти'],
        'slug' => ['uk' => 'monosorty'],
    ]);
    Product::factory()->withVariant()->inCategory($single)->create();
    Product::factory()->withVariant()->inCategory($beans)->create();

    $this->get('/kava-v-zernakh/monosorty')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('listing.heading', 'Моносорти')->where('products.total', 1));

    $this->get('/kava-v-zernakh')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 2)
            ->where('listing.subcategories', [['label' => 'Моносорти', 'href' => url('kava-v-zernakh/monosorty')]]));
});

test('the catalog offers every category side by side with the number of its products', function () {
    $coffee = Category::factory()->create(['name' => ['uk' => 'Кава'], 'slug' => ['uk' => 'kava'], 'position' => 1]);
    $beans = Category::factory()->childOf($coffee)->create(['slug' => ['uk' => 'kava-v-zernakh']]);
    $cheese = Category::factory()->create(['name' => ['uk' => 'Сири'], 'slug' => ['uk' => 'syry'], 'position' => 2]);
    Category::factory()->create(['name' => ['uk' => 'Чай'], 'position' => 3]);
    Product::factory()->count(2)->withVariant()->inCategory($beans)->create();
    Product::factory()->withVariant()->inCategory($cheese)->create();

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('listing.categories', [
            'href' => url('shop'),
            'count' => 3,
            'current' => true,
            'items' => [
                ['label' => 'Кава', 'href' => url('kava'), 'count' => 2, 'selected' => false, 'current' => false, 'children' => []],
                ['label' => 'Сири', 'href' => url('syry'), 'count' => 1, 'selected' => false, 'current' => false, 'children' => []],
            ],
        ]));
});

test('a category page opens its branch of the categories', function () {
    $coffee = Category::factory()->create(['name' => ['uk' => 'Кава'], 'slug' => ['uk' => 'kava'], 'position' => 1]);
    $beans = Category::factory()->childOf($coffee)->create(['name' => ['uk' => 'Кава в зернах'], 'slug' => ['uk' => 'kava-v-zernakh']]);
    $cheese = Category::factory()->create(['position' => 2]);
    Product::factory()->withVariant()->inCategory($beans)->create();
    Product::factory()->withVariant()->inCategory($cheese)->create();

    $this->get('/kava/kava-v-zernakh')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.categories.current', false)
            ->where('listing.categories.items.0.selected', true)
            ->where('listing.categories.items.0.current', false)
            ->where('listing.categories.items.0.children', [
                ['label' => 'Кава в зернах', 'href' => url('kava/kava-v-zernakh'), 'count' => 1, 'selected' => true, 'current' => true, 'children' => []],
            ])
            ->where('listing.categories.items.1.selected', false));
});

test('the whole catalog takes turns between the categories', function () {
    $coffee = Category::factory()->create(['position' => 1]);
    $cheese = Category::factory()->create(['position' => 2]);
    Product::factory()->count(3)->withVariant()->inCategory($coffee)->sequence(
        ['name' => ['uk' => 'Кава 1'], 'position' => 1],
        ['name' => ['uk' => 'Кава 2'], 'position' => 2],
        ['name' => ['uk' => 'Кава 3'], 'position' => 3],
    )->create();
    Product::factory()->withVariant()->inCategory($cheese)->create(['name' => ['uk' => 'Сир'], 'position' => 4]);

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data', fn ($cards) => collect($cards)->pluck('name')->all() === ['Кава 1', 'Сир', 'Кава 2', 'Кава 3']));
});

test('the whole catalog offers only the filters most categories share', function () {
    ['ethiopia' => $ethiopia, 'kenya' => $kenya] = countries();
    coffeeFrom(Category::factory()->create(), $ethiopia, ['roast_level' => RoastLevel::Light]);
    coffeeFrom(Category::factory()->create(), $ethiopia, ['roast_level' => RoastLevel::Dark]);
    Product::factory()->grocery()->withVariant()->inCategory(Category::factory()->create())->hasAttached($kenya, relationship: 'attributeValues')->create();
    Product::factory()->grocery()->withVariant()->inCategory(Category::factory()->create())->create();

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.facets', fn ($facets) => collect($facets)->pluck('key')->all() === ['country']));
});

test('a filter of a single category stays on the whole catalog while it is selected', function () {
    ['ethiopia' => $ethiopia, 'kenya' => $kenya] = countries();
    coffeeFrom(Category::factory()->create(), $ethiopia, ['roast_level' => RoastLevel::Light]);
    Product::factory()->grocery()->withVariant()->inCategory(Category::factory()->create())->hasAttached($kenya, relationship: 'attributeValues')->create();

    $this->get('/shop?roast=light')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 1)
            ->where('listing.facets', fn ($facets) => collect($facets)->pluck('key')->all() === ['country', 'roast']));
});

test('a category title names its lowest price', function () {
    $category = beansCategory();
    Product::factory()->withVariant(42000)->inCategory($category)->create();
    Product::factory()->withVariant(56000)->inCategory($category)->create();

    $response = $this->get('/kava-v-zernakh');

    expect(headTag($response, 'title'))->toContain('Кава в зернах — купити в Україні, ціна від 420');
});

test('a russian category lists only products with a russian version', function () {
    $category = beansCategory();
    Product::factory()->withRussian()->withVariant()->inCategory($category)->create();
    Product::factory()->withVariant()->inCategory($category)->create();

    $this->get('/ru/kofe-v-zernah')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('listing.heading', 'Кофе в зернах')->where('products.total', 1));
});

test('a subcategory of an inactive category is not found', function () {
    $beans = Category::factory()->inactive()->create(['slug' => ['uk' => 'kava-v-zernakh']]);
    $single = Category::factory()->childOf($beans)->create(['slug' => ['uk' => 'monosorty']]);
    Product::factory()->withVariant()->inCategory($single)->create();

    $this->get('/kava-v-zernakh/monosorty')->assertNotFound();
});

test('filters narrow the products, count each option and keep the page out of the index', function () {
    $category = beansCategory();
    ['ethiopia' => $ethiopia, 'kenya' => $kenya] = countries();
    coffeeFrom($category, $ethiopia, ['roast_level' => RoastLevel::Light]);
    coffeeFrom($category, $kenya, ['roast_level' => RoastLevel::Light]);
    coffeeFrom($category, $kenya, ['roast_level' => RoastLevel::Dark]);

    $response = $this->get('/kava-v-zernakh?country=keniia');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 2)
            ->where('listing.facets.0.key', 'country')
            ->where('listing.facets.0.values.0.value', 'efiopiia')
            ->where('listing.facets.0.values.0.count', 1)
            ->where('listing.facets.0.values.1.selected', true)
            ->where('listing.facets.1.key', 'roast')
            ->where('listing.facets.1.values', fn ($values) => collect($values)->pluck('count', 'value')->all() === ['light' => 1, 'dark' => 1])
            ->where('listing.activeFilters', [['label' => 'Кенія', 'href' => url('kava-v-zernakh')]]));

    expect(headTag($response, 'robots'))->toContain('noindex, follow');
});

test('a filter value with a landing page redirects there and keeps the sort order', function () {
    $category = beansCategory();
    ['ethiopia' => $ethiopia] = countries();
    ethiopiaLanding($category, $ethiopia);

    $this->get('/kava-v-zernakh?country=efiopiia&sort=price_asc')
        ->assertMovedPermanently()
        ->assertRedirect(url('kava-v-zernakh/efiopiia').'?sort=price_asc');
});

test('filter options with a landing page link to it', function () {
    $category = beansCategory();
    ['ethiopia' => $ethiopia, 'kenya' => $kenya] = countries();
    coffeeFrom($category, $ethiopia);
    coffeeFrom($category, $kenya);
    ethiopiaLanding($category, $ethiopia);

    $this->get('/kava-v-zernakh')
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.facets.0.values.0.href', url('kava-v-zernakh/efiopiia'))
            ->where('listing.facets.0.values.1.href', url('kava-v-zernakh?country=keniia'))
            ->where('listing.landingLinks', [['label' => 'Ефіопська кава в зернах', 'href' => url('kava-v-zernakh/efiopiia')]]));
});

test('a landing page is an indexable category narrowed to its filter value', function () {
    $category = beansCategory();
    ['ethiopia' => $ethiopia, 'kenya' => $kenya] = countries();
    coffeeFrom($category, $ethiopia);
    coffeeFrom($category, $kenya);
    ethiopiaLanding($category, $ethiopia);

    $response = $this->get('/kava-v-zernakh/efiopiia');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/catalog')
            ->where('listing.heading', 'Ефіопська кава в зернах')
            ->where('products.total', 1)
            ->where('listing.facets.0.values.0.selected', true)
            ->where('listing.facets.0.values.0.href', url('kava-v-zernakh'))
            ->where('listing.categories.items.0.selected', true)
            ->where('listing.categories.items.0.current', false)
            ->where('breadcrumbs.1', ['label' => 'Кава в зернах', 'href' => url('kava-v-zernakh')]));

    expect(headTag($response, 'robots'))->toContain('index, follow')
        ->and(headTag($response, 'canonical'))->toContain('href="'.url('kava-v-zernakh/efiopiia').'"');
});

test('products are sorted by price on request', function () {
    $category = beansCategory();
    Product::factory()->withVariant(56000)->inCategory($category)->create(['name' => ['uk' => 'Дорожча']]);
    Product::factory()->withVariant(42000)->inCategory($category)->create(['name' => ['uk' => 'Дешевша']]);

    $response = $this->get('/kava-v-zernakh?sort=price_asc');

    $response->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.name', 'Дешевша')
        ->where('products.data.1.name', 'Дорожча')
        ->where('listing.sortOptions.2', ['value' => 'price_asc', 'selected' => true, 'href' => url('kava-v-zernakh?sort=price_asc')]));

    expect(headTag($response, 'robots'))->toContain('noindex, follow');
});

test('further pages are indexable with their number in the title and a self canonical', function () {
    $category = beansCategory();
    Product::factory()->count(13)->withRussian()->withVariant()->inCategory($category)->create();

    $response = $this->get('/kava-v-zernakh?page=2');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.current_page', 2)
            ->has('products.data', 1)
            ->where('products.prev_page_url', url('kava-v-zernakh?page=1')));

    expect(headTag($response, 'title'))->toContain(' — сторінка 2')
        ->and(headTag($response, 'canonical'))->toContain('href="'.url('kava-v-zernakh?page=2').'"')
        ->and(headTag($response, 'robots'))->toContain('index, follow')
        ->and(hreflangLinks($response))->toBe([
            'uk-UA' => url('kava-v-zernakh?page=2'),
            'ru-UA' => url('ru/kofe-v-zernah?page=2'),
            'x-default' => url('kava-v-zernakh?page=2'),
        ]);
});

test('a page beyond the last one is not found', function () {
    $category = beansCategory();
    Product::factory()->withVariant()->inCategory($category)->create();

    $this->get('/kava-v-zernakh?page=2')->assertNotFound();
});

test('the in-stock switch hides products that are sold out or only on order', function () {
    $category = beansCategory();
    Product::factory()->withVariant()->inCategory($category)->create();
    Product::factory()->withVariant(attributes: ['track_stock' => true, 'stock_qty' => 0])->inCategory($category)->create();
    Product::factory()->withVariant(attributes: ['availability' => Availability::OnOrder])->inCategory($category)->create();

    $this->get('/kava-v-zernakh?in_stock=1')
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 1)
            ->where('listing.inStock', ['selected' => true, 'count' => 1, 'href' => url('kava-v-zernakh')]));
});

test('a price range in hryvnias narrows the products and keeps the page out of the index', function () {
    $category = beansCategory();
    Product::factory()->withVariant(30000)->inCategory($category)->create();
    Product::factory()->withVariant(42000)->inCategory($category)->create(['name' => ['uk' => 'Середня']]);
    Product::factory()->withVariant(55950)->inCategory($category)->create();

    $response = $this->get('/kava-v-zernakh?price_from=400&price_to=500');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 1)
            ->where('products.data.0.name', 'Середня')
            ->where('listing.price', ['min' => 300, 'max' => 560, 'from' => 400, 'to' => 500, 'url' => url('kava-v-zernakh')])
            ->where('listing.activeFilters', [['label' => '400–500 ₴', 'href' => url('kava-v-zernakh')]]));

    expect(headTag($response, 'robots'))->toContain('noindex, follow');
});

test('a price range entered the wrong way round is swapped', function () {
    $category = beansCategory();
    Product::factory()->withVariant(30000)->inCategory($category)->create();
    Product::factory()->withVariant(42000)->inCategory($category)->create();

    $this->get('/kava-v-zernakh?price_from=500&price_to=400')
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 1)
            ->where('listing.price.from', 400)
            ->where('listing.price.to', 500));
});

test('a filter value with a landing page stays on the category when a price is set too', function () {
    $category = beansCategory();
    ['ethiopia' => $ethiopia] = countries();
    coffeeFrom($category, $ethiopia);
    ethiopiaLanding($category, $ethiopia);

    $this->get('/kava-v-zernakh?country=efiopiia&price_from=100')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 1)
            ->where('listing.activeFilters.0.href', url('kava-v-zernakh?price_from=100'))
            ->where('listing.activeFilters.1', ['label' => 'від 100 ₴', 'href' => url('kava-v-zernakh/efiopiia')]));
});

test('a filter with a single option is still offered', function () {
    $category = beansCategory();
    ['ethiopia' => $ethiopia] = countries();
    coffeeFrom($category, $ethiopia);

    $this->get('/kava-v-zernakh')
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.facets.0.key', 'country')
            ->has('listing.facets.0.values', 1));
});

test('renaming a category moves its subcategories and landings and redirects their old addresses', function () {
    $beans = beansCategory();
    $single = Category::factory()->childOf($beans)->create(['slug' => ['uk' => 'monosorty']]);
    Product::factory()->withVariant()->inCategory($single)->create();
    ['ethiopia' => $ethiopia] = countries();
    ethiopiaLanding($beans, $ethiopia);

    $beans->update(['slug' => ['uk' => 'zernova-kava', 'ru' => 'kofe-v-zernah']]);

    $this->get('/zernova-kava/monosorty')->assertOk();
    $this->get('/kava-v-zernakh/monosorty')->assertMovedPermanently()->assertRedirect(url('zernova-kava/monosorty'));
    $this->get('/kava-v-zernakh/efiopiia')->assertMovedPermanently()->assertRedirect(url('zernova-kava/efiopiia'));
});

test('a product stays out of the listings once all its variants are switched off', function () {
    $category = beansCategory();
    $product = Product::factory()->withVariant()->inCategory($category)->create();

    ProductVariant::query()->whereBelongsTo($product)->update(['is_active' => false]);

    $this->get('/kava-v-zernakh')->assertInertia(fn (Assert $page) => $page->where('products.total', 0));
});

test('a quick add from a card takes the first grind of coffee sold in grinds', function (ProductType $type, bool $withGrind) {
    $product = Product::factory()->withVariant()->create(['type' => $type]);
    [$whole, $espresso] = GrindOption::factory(2)->sequence(['position' => 1], ['position' => 2])->create();
    $product->grindOptions()->attach([$espresso->id, $whole->id]);

    $this->get('/shop')->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.defaultVariant.grindId', $withGrind ? $whole->id : null));
})->with([
    'beans' => [ProductType::Coffee, true],
    'drip bags' => [ProductType::Drip, false],
]);
