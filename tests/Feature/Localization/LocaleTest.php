<?php

use App\Enums\Locale;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;

test('the locale is resolved from the url prefix only', function (string $path, Locale $expected) {
    expect(Locale::fromPath($path))->toBe($expected);
})->with([
    'root' => ['/', Locale::Uk],
    'empty' => ['', Locale::Uk],
    'ukrainian page' => ['kava-v-zernakh', Locale::Uk],
    'russian home' => ['ru', Locale::Ru],
    'russian page' => ['ru/kofe-v-zernah', Locale::Ru],
    'uppercase prefix' => ['RU/kofe', Locale::Ru],
    'prefix must be a whole segment' => ['rum-kava', Locale::Uk],
    'ru deeper in the path' => ['blog/ru', Locale::Uk],
    'default locale has no prefix' => ['uk/kava', Locale::Uk],
]);

test('locales expose seo attributes', function () {
    expect(Locale::default())->toBe(Locale::Uk)
        ->and(Locale::Uk->urlPrefix())->toBe('')
        ->and(Locale::Ru->urlPrefix())->toBe('ru')
        ->and(Locale::Uk->hreflang())->toBe('uk-UA')
        ->and(Locale::Ru->hreflang())->toBe('ru-UA')
        ->and(Locale::Uk->ogLocale())->toBe('uk_UA')
        ->and(Locale::Ru->shortLabel())->toBe('RU');
});

test('ukrainian is the default application locale', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'uk')
            ->where('translations', fn ($translations) => $translations['storefront.cart.title'] === 'Кошик'),
        );

    expect(app()->getLocale())->toBe('uk');
});

test('russian urls share russian props', function () {
    // Probe route: proves SetLocale runs before HandleInertiaRequests.
    Route::middleware('web')->get('ru/__locale-probe', fn () => Inertia::render('storefront/home'));

    $this->get('/ru/__locale-probe')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ru')
            ->where('translations', fn ($translations) => $translations['storefront.cart.title'] === 'Корзина'),
        );
});
