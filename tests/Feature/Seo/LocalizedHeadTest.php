<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

test('the russian home page is served under /ru with its own head', function () {
    $response = $this->get('/ru');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('storefront/home')->where('locale', 'ru'));

    expect(headTag($response, 'title'))->toContain('Vio — кофе, сыры, сладости и бакалея с доставкой по Украине</title>')
        ->and(headTag($response, 'canonical'))->toContain('href="'.url('ru').'"')
        ->and(headTag($response, 'og:locale'))->toContain('content="ru_UA"')
        ->and(headTag($response, 'og:locale:alternate:uk'))->toContain('content="uk_UA"');
});

test('pages of both languages point at each other with hreflang', function (string $path) {
    $response = $this->get($path);

    expect(hreflangLinks($response))->toBe([
        'uk-UA' => url('/').'/',
        'ru-UA' => url('ru'),
        'x-default' => url('/').'/',
    ]);
})->with([
    'ukrainian version' => '/',
    'russian version' => '/ru',
]);

test('the home page describes the shop with organization and website schemas', function () {
    $response = $this->get('/');

    $schemas = collect($response->inertiaProps('head'))
        ->filter(fn (string $element) => str_contains($element, 'application/ld+json'))
        ->implode("\n");

    expect($schemas)->toContain('"@type":"Organization"')
        ->and($schemas)->toContain('"@type":"WebSite"')
        ->and($schemas)->toContain('"inLanguage":"uk-UA"');
});

test('the language switcher leads to the same page in the other language', function () {
    $this->get('/ru/shop')
        ->assertInertia(fn (Assert $page) => $page->where('localeUrls', [
            'uk' => url('shop'),
            'ru' => url('ru/shop'),
        ]));
});

test('pages without a russian version switch to the russian home page', function () {
    $this->get('/login')
        ->assertInertia(fn (Assert $page) => $page->where('localeUrls', [
            'uk' => url('/').'/',
            'ru' => url('ru'),
        ]));
});

test('account pages are noindex and carry no hreflang', function () {
    $response = $this->get('/login');

    expect(headTag($response, 'robots'))->toContain('content="noindex, follow"')
        ->and(headTag($response, 'title'))->toContain('Вхід | Vio</title>')
        ->and(hreflangLinks($response))->toBe([]);
});

/**
 * Send a raw request through the HTTP kernel. The test client's get() and
 * post() strip the trailing slash from the URL before sending it.
 *
 * @param  array<string, string>  $data
 */
function requestWithTrailingSlash(string $method, string $path, array $data = []): TestResponse
{
    return TestResponse::fromBaseResponse(
        app(Kernel::class)->handle(Request::create(url('/').$path, $method, $data)),
    );
}

test('a trailing slash redirects permanently to the address without it', function () {
    requestWithTrailingSlash('GET', '/ru/shop/?utm_source=test')
        ->assertMovedPermanently()
        ->assertRedirect(url('ru/shop').'?utm_source=test');
});

test('form submissions to an address with a trailing slash are not redirected', function () {
    // A 301 would turn the POST into a GET and lose the form data, so the
    // request reaches the login handler, which rejects the credentials.
    requestWithTrailingSlash('POST', '/login/', ['email' => 'nobody@vio.test', 'password' => 'wrong-password'])
        ->assertFound()
        ->assertSessionHasErrors('email');
});
