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

test('locales build site paths with their prefix', function (Locale $locale, string $path, string $expected) {
    expect($locale->path($path))->toBe($expected);
})->with([
    'ukrainian root' => [Locale::Uk, '', '/'],
    'ukrainian page' => [Locale::Uk, 'kava-v-zernakh', '/kava-v-zernakh'],
    'russian root' => [Locale::Ru, '', '/ru'],
    'russian page' => [Locale::Ru, '/kofe-v-zernah/', '/ru/kofe-v-zernah'],
]);

test('absolute urls keep the slash only on the site root', function () {
    expect(Locale::Uk->url())->toBe(url('/').'/')
        ->and(Locale::Ru->url())->toBe(url('ru'))
        ->and(Locale::Ru->url('kofe'))->toBe(url('ru/kofe'));
});

test('the locale prefix is stripped from request paths', function (Locale $locale, string $path, string $expected) {
    expect($locale->stripPrefix($path))->toBe($expected);
})->with([
    'ukrainian keeps the path' => [Locale::Uk, 'pro-nas', 'pro-nas'],
    'russian page' => [Locale::Ru, 'ru/o-nas', 'o-nas'],
    'russian root' => [Locale::Ru, 'ru', ''],
    'uppercase prefix' => [Locale::Ru, 'RU/o-nas', 'o-nas'],
    'prefix must be a whole segment' => [Locale::Ru, 'rum-kava', 'rum-kava'],
]);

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
