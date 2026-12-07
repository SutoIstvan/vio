<?php

use App\Enums\Locale;
use App\Support\FrontendTranslations;

test('ukrainian and russian dictionaries have exactly the same keys', function () {
    $translations = app(FrontendTranslations::class);

    $uk = array_keys($translations->for(Locale::Uk));
    $ru = array_keys($translations->for(Locale::Ru));

    expect($uk)->not->toBeEmpty()
        ->and(array_values(array_diff($uk, $ru)))->toBe([], 'Missing in lang/ru')
        ->and(array_values(array_diff($ru, $uk)))->toBe([], 'Missing in lang/uk');
});

test('no translation is left empty', function (Locale $locale) {
    $empty = array_keys(array_filter(
        app(FrontendTranslations::class)->for($locale),
        fn (string $line) => trim($line) === '',
    ));

    expect($empty)->toBe([]);
})->with(Locale::cases());

test('plural strings have three forms in both languages', function (Locale $locale) {
    foreach (app(FrontendTranslations::class)->for($locale) as $key => $line) {
        if (str_contains($line, '|')) {
            expect(substr_count($line, '|') + 1)->toBe(3, "{$locale->value}: {$key}");
        }
    }
})->with(Locale::cases());

test('plural strings follow ukrainian and russian rules', function () {
    expect(trans_choice('storefront.cart.items_count', 1, locale: 'uk'))->toBe('1 товар')
        ->and(trans_choice('storefront.cart.items_count', 3, locale: 'uk'))->toBe('3 товари')
        ->and(trans_choice('storefront.cart.items_count', 11, locale: 'uk'))->toBe('11 товарів')
        ->and(trans_choice('storefront.cart.items_count', 22, locale: 'ru'))->toBe('22 товара')
        ->and(trans_choice('storefront.cart.items_count', 25, locale: 'ru'))->toBe('25 товаров');
});
