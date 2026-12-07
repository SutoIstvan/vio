<?php

use App\Http\Controllers\Storefront\ResolveUrlController;
use App\Http\Controllers\Storefront\RobotsController;
use App\Http\Controllers\Storefront\SitemapController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Head\Facades\Head;

Route::get('robots.txt', RobotsController::class)->name('robots');
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('sitemaps/{section}.xml', [SitemapController::class, 'show'])->name('sitemap.section');

Route::middleware(['auth', 'verified', 'noindex'])->group(function () {
    Route::get('dashboard', function () {
        Head::title(__('seo.account.dashboard'));

        return Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';

// Russian first, so "ru/…" can never be taken for a Ukrainian address.
Route::prefix('ru')->name('ru.')->group(__DIR__.'/storefront.php');
Route::group([], __DIR__.'/storefront.php');

// Pages, categories and products (the `urls` table), redirects and 404s.
Route::fallback(ResolveUrlController::class);
