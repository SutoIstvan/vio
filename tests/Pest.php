<?php

use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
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

/**
 * Answers Nova Poshta API calls by "Model.method": a list is the `data` of
 * a successful answer, a string is an error, a closure gets the method
 * properties and returns either. Any other request fails the test.
 *
 * @param  array<string, list<array<string, mixed>>|string|Closure(array<string, mixed>): (list<array<string, mixed>>|string)>  $answers
 */
function fakeNovaPoshta(array $answers): void
{
    config(['novaposhta.api_key' => 'test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'api.novaposhta.ua/*' => function (Request $request) use ($answers) {
            $method = $request['modelName'].'.'.$request['calledMethod'];

            if (! array_key_exists($method, $answers)) {
                throw new RuntimeException("Unexpected Nova Poshta call {$method}");
            }

            $answer = $answers[$method];
            $answer = $answer instanceof Closure ? $answer((array) $request['methodProperties']) : $answer;

            return Http::response(is_string($answer)
                ? ['success' => false, 'data' => [], 'errors' => [$answer], 'errorCodes' => ['20000000000']]
                : ['success' => true, 'data' => $answer, 'errors' => []]);
        },
    ]);
}

/**
 * A product sold in both languages with the given characteristics:
 * ['flavor' => ['horikh' => 'Горіх']]. No description unless given.
 *
 * @param  array<string, array<string, string>>  $characteristics
 * @param  array<string, mixed>  $attributes
 */
function describedProduct(string $name, array $characteristics = [], array $attributes = [], int $price = 42000): Product
{
    $product = Product::factory()->withRussian()->withVariant($price)->create([
        'name' => ['uk' => $name, 'ru' => $name],
        'short_description' => null,
        'roast_level' => null,
        ...$attributes,
    ]);

    foreach ($characteristics as $code => $values) {
        $attribute = ProductAttribute::query()->firstOrCreate(['code' => $code], ['name' => ['uk' => $code, 'ru' => $code]]);

        foreach ($values as $slug => $label) {
            $value = $attribute->values()->firstOrCreate(['slug' => $slug], ['value' => ['uk' => $label, 'ru' => $label]]);
            $product->attributeValues()->attach($value);
        }
    }

    $product->refreshSearchText();

    return $product;
}

/**
 * The Nova Poshta calls sent, in order: "Model.method" => properties.
 *
 * @return list<array{0: string, 1: array<string, mixed>}>
 */
function novaPoshtaCalls(): array
{
    return Http::recorded()
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), 'api.novaposhta.ua'))
        ->map(fn (array $pair): array => [$pair[0]['modelName'].'.'.$pair[0]['calledMethod'], (array) $pair[0]['methodProperties']])
        ->values()
        ->all();
}
