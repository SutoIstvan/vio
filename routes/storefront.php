<?php

use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CartItemController;
use App\Http\Controllers\Storefront\CartPromoCodeController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\ChatController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\NovaPoshtaController;
use App\Http\Controllers\Storefront\OrderConfirmationController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Middleware\EnsureChatIsEnabled;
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

Route::get('cart', CartController::class)->middleware('noindex')->name('cart');

Route::middleware('throttle:60,1')->group(function () {
    Route::post('cart/items', [CartItemController::class, 'store'])->name('cart.items.store');
    Route::patch('cart/items/{item}', [CartItemController::class, 'update'])->name('cart.items.update');
    Route::delete('cart/items/{item}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');
});

// Few tries a minute: codes must not be guessable by brute force.
Route::post('cart/promo-code', [CartPromoCodeController::class, 'store'])->middleware('throttle:10,1')->name('cart.promo-code.store');
Route::delete('cart/promo-code', [CartPromoCodeController::class, 'destroy'])->name('cart.promo-code.destroy');

Route::get('checkout', [CheckoutController::class, 'show'])->middleware('noindex')->name('checkout');
// Validation errors count too: enough tries to fix a typo, too few for spam.
Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('checkout/thank-you/{order}', OrderConfirmationController::class)->middleware('noindex')->name('checkout.confirmation');

// The shop assistant. A message costs money: limits are in config/chat.php.
Route::middleware([EnsureChatIsEnabled::class, 'noindex'])->group(function () {
    Route::get('chat', [ChatController::class, 'show'])->middleware('throttle:60,1')->name('chat');
    Route::post('chat', [ChatController::class, 'store'])->middleware('throttle:chat')->name('chat.store');
    Route::delete('chat', [ChatController::class, 'destroy'])->name('chat.destroy');
});

// Nova Poshta comboboxes of checkout: one request per keystroke pause.
Route::middleware(['throttle:120,1', 'noindex'])->prefix('checkout/np')->name('checkout.np.')->group(function () {
    Route::get('cities', [NovaPoshtaController::class, 'cities'])->name('cities');
    Route::get('warehouses', [NovaPoshtaController::class, 'warehouses'])->name('warehouses');
    Route::get('streets', [NovaPoshtaController::class, 'streets'])->middleware('throttle:30,1')->name('streets');
    Route::get('estimate', [NovaPoshtaController::class, 'estimate'])->middleware('throttle:30,1')->name('estimate');
});
