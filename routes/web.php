<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'storefront/home')->name('home');
Route::inertia('shop', 'storefront/shop')->name('shop');
Route::get('product/{id}', fn (string $id) => Inertia::render('storefront/product', [
    'id' => $id,
]))->name('product.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
