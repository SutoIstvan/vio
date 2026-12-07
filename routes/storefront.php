<?php

use App\Http\Controllers\Storefront\HomeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Storefront routes
|--------------------------------------------------------------------------
|
| Registered twice by routes/web.php: under "/ru" with "ru." names, and at
| the site root with plain names for Ukrainian (the default language).
| System pages keep the same English slug in both languages.
|
| Content addresses (pages, categories, products) are not routes: they
| live in the `urls` table and are resolved by the fallback route.
|
*/

Route::get('/', HomeController::class)->name('home');

// Template pages, replaced by the catalog in stage 2.
Route::inertia('shop', 'storefront/shop')->name('shop');
Route::get('product/{id}', fn (string $id) => Inertia::render('storefront/product', [
    'id' => $id,
]))->name('product.show');
