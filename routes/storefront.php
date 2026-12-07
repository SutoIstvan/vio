<?php

use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\SearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront routes
|--------------------------------------------------------------------------
|
| Registered twice by routes/web.php: under "/ru" with "ru." names, and at
| the site root with plain names for Ukrainian (the default language).
| System pages keep the same English slug in both languages.
|
| Content addresses (pages, categories, landings, products) are not
| routes: they live in the `urls` table and are resolved by the fallback.
|
*/

Route::get('/', HomeController::class)->name('home');

Route::get('shop', [CatalogController::class, 'index'])->name('shop');

Route::get('search', [SearchController::class, 'index'])->middleware('noindex')->name('search');
Route::get('search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
