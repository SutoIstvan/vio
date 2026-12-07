<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * The <head> element laravel/head rendered for an Inertia page, found by its
 * data-inertia key ("title", "robots", "canonical", "og:locale", …).
 */
function headTag(TestResponse $response, string $key): ?string
{
    foreach ($response->inertiaProps('head') as $element) {
        if (str_contains($element, "data-inertia=\"{$key}\"")) {
            return $element;
        }
    }

    return null;
}

/**
 * The hreflang alternates of an Inertia page: hreflang => href.
 *
 * @return array<string, string>
 */
function hreflangLinks(TestResponse $response): array
{
    preg_match_all('/hreflang="([^"]+)" href="([^"]+)"/', implode("\n", $response->inertiaProps('head')), $matches);

    return array_combine($matches[1], $matches[2]);
}
