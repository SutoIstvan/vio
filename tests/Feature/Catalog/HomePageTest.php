<?php

use App\Models\Category;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('the home page shows the featured coffees and the menu categories', function () {
    $beans = Category::factory()->create(['name' => ['uk' => 'Кава в зернах'], 'slug' => ['uk' => 'kava-v-zernakh']]);
    Category::factory()->childOf($beans)->create();
    Category::factory()->create(['show_in_menu' => false]);
    Category::factory()->inactive()->create();
    $featured = Product::factory()->featured()->withVariant()->inCategory($beans)->create();
    Product::factory()->withVariant()->inCategory($beans)->create();
    Product::factory()->featured()->inactive()->withVariant()->create();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/home')
            ->has('featured', 1)
            ->where('featured.0.id', $featured->id)
            ->where('categories', [['name' => 'Кава в зернах', 'url' => url('kava-v-zernakh'), 'image' => null]])
            ->where('navigation.categories', [['label' => 'Кава в зернах', 'href' => url('kava-v-zernakh')]]));
});

test('the russian home page leaves out what has no russian version', function () {
    Category::factory()->create();
    Product::factory()->featured()->withVariant()->create();

    $this->get('/ru')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('featured', 0)
            ->has('categories', 0)
            ->has('navigation.categories', 0));
});
