<?php

use App\Models\Category;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * "Ефіопія Іргачеффе" in "Кава в зернах", next to a Colombian coffee.
 */
function searchableCatalog(): Product
{
    $category = Category::factory()->withRussian()->create([
        'name' => ['uk' => 'Кава в зернах', 'ru' => 'Кофе в зернах'],
        'slug' => ['uk' => 'kava-v-zernakh', 'ru' => 'kofe-v-zernah'],
    ]);

    Product::factory()->withVariant()->inCategory($category)->create([
        'name' => ['uk' => 'Колумбія Уїла'],
        'slug' => ['uk' => 'kolumbiia-uila'],
    ]);

    return Product::factory()
        ->withVariant(42000, ['sku' => 'ETH-250'])
        ->inCategory($category)
        ->create([
            'name' => ['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'],
            'slug' => ['uk' => 'efiopiia-irhacheffe', 'ru' => 'efiopiya-irgacheffe'],
        ]);
}

test('the search finds a product however the visitor typed it', function (string $query) {
    $ethiopia = searchableCatalog();

    $this->get('/search?q='.urlencode($query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/search')
            ->where('query', $query)
            ->has('products', 1)
            ->where('products.0.id', $ethiopia->id));
})->with([
    'ukrainian name' => ['ефіопія'],
    'russian name' => ['Эфиопия'],
    'english synonym' => ['ethiopia'],
    'wrong keyboard layout' => ['tasjgsz'],
    'latin transliteration' => ['irhacheffe'],
    'another word ending' => ['ефіопію'],
    'sku' => ['eth-250'],
    'several words' => ['іргачеффе ефіопія'],
]);

test('groceries are found by the words of either language', function (string $name, string $query) {
    $product = Product::factory()->grocery()->withVariant()->create(['name' => ['uk' => $name]]);

    $this->get('/search?q='.urlencode($query))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.id', $product->id));
})->with([
    'russian "масло" for "олія"' => ['Оливкова олія Extra Virgin', 'оливковое масло'],
    '"маслины" for olives' => ['Оливки Каламата', 'маслины'],
    '"паста" for macaroni' => ['Макарони пенне', 'паста'],
    'english name' => ['Тунець в олії', 'tuna'],
]);

test('the search page is noindex and names the query in its title', function () {
    searchableCatalog();

    $response = $this->get('/search?q=кенія');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page->has('products', 0));

    expect(headTag($response, 'title'))->toContain('Пошук: кенія')
        ->and(headTag($response, 'robots'))->toContain('noindex');
});

test('products are found by the new name of their category', function () {
    $ethiopia = searchableCatalog();

    $ethiopia->primaryCategory->update(['name' => ['uk' => 'Моносорти', 'ru' => 'Моносорта']]);

    $this->get('/search?q=моносорти')
        ->assertInertia(fn (Assert $page) => $page->has('products', 2));
});

test('products that are not for sale are not found', function () {
    searchableCatalog()->update(['is_active' => false]);

    $this->get('/search?q=ефіопія')
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

test('suggestions offer products and categories as the visitor types', function () {
    searchableCatalog();

    $this->getJson('/search/suggest?q=зерна')
        ->assertOk()
        ->assertJsonPath('categories', [['name' => 'Кава в зернах', 'url' => url('kava-v-zernakh')]])
        ->assertJsonCount(2, 'products');

    $this->getJson('/search/suggest?q=ефіоп')
        ->assertOk()
        ->assertJsonPath('products.0.name', 'Ефіопія Іргачеффе')
        ->assertJsonPath('products.0.url', url('efiopiia-irhacheffe'))
        ->assertJsonPath('products.0.price', 42000);
});

test('russian suggestions lead to russian pages', function () {
    searchableCatalog();

    $this->getJson('/ru/search/suggest?q=эфиопия')
        ->assertOk()
        ->assertJsonPath('products.0.name', 'Эфиопия Иргачеффе')
        ->assertJsonPath('products.0.url', url('ru/efiopiya-irgacheffe'));
});

test('an empty query suggests nothing', function () {
    searchableCatalog();

    $this->getJson('/search/suggest?q=')
        ->assertOk()
        ->assertExactJson(['query' => '', 'products' => [], 'categories' => []]);
});
