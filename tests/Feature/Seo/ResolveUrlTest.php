<?php

use App\Enums\Locale;
use App\Models\NotFoundLog;
use App\Models\Page;
use App\Models\Redirect;
use Inertia\Testing\AssertableInertia as Assert;

function aboutPage(): Page
{
    return Page::factory()->create([
        'title' => ['uk' => 'Про нас', 'ru' => 'О нас'],
        'slug' => ['uk' => 'pro-nas', 'ru' => 'o-nas'],
        'body' => ['uk' => '<p>Обсмажуємо каву щотижня.</p>', 'ru' => '<p>Обжариваем кофе каждую неделю.</p>'],
    ]);
}

describe('content pages', function () {
    test('a page is served at its address in each language', function (string $path, string $title, string $body) {
        aboutPage();

        $response = $this->get($path);

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/page')
                ->where('page.title', $title)
                ->where('page.body', $body));

        expect(headTag($response, 'title'))->toContain("{$title} | Vio</title>")
            ->and(headTag($response, 'canonical'))->toContain('href="'.url($path).'"')
            ->and(hreflangLinks($response))->toBe([
                'uk-UA' => url('pro-nas'),
                'ru-UA' => url('ru/o-nas'),
                'x-default' => url('pro-nas'),
            ]);
    })->with([
        'ukrainian' => ['/pro-nas', 'Про нас', '<p>Обсмажуємо каву щотижня.</p>'],
        'russian' => ['/ru/o-nas', 'О нас', '<p>Обжариваем кофе каждую неделю.</p>'],
    ]);

    test('the meta title and description fields override the defaults', function () {
        Page::factory()->create([
            'slug' => ['uk' => 'dostavka'],
            'meta_title' => ['uk' => 'Доставка кави по Україні'],
            'meta_description' => ['uk' => 'Нова пошта за 1–2 дні.'],
        ]);

        $response = $this->get('/dostavka');

        expect(headTag($response, 'title'))->toContain('Доставка кави по Україні | Vio</title>')
            ->and(headTag($response, 'description'))->toContain('content="Нова пошта за 1–2 дні."');
    });

    test('a page without a russian version has no hreflang and no russian address', function () {
        Page::factory()->create(['slug' => ['uk' => 'kontakty']]);

        $response = $this->get('/kontakty');

        expect(hreflangLinks($response))->toBe([]);
        $response->assertInertia(fn (Assert $page) => $page->where('localeUrls.ru', url('ru')));
        $this->get('/ru/kontakty')->assertNotFound();
    });

    test('a draft page is not found', function () {
        Page::factory()->draft()->create(['slug' => ['uk' => 'chernetka']]);

        $this->get('/chernetka')->assertNotFound();
    });

    test('the body is sanitized before it reaches the page', function () {
        Page::factory()->create([
            'slug' => ['uk' => 'xss'],
            'body' => ['uk' => '<p>Текст</p><script>alert(1)</script>'],
        ]);

        $this->get('/xss')
            ->assertInertia(fn (Assert $page) => $page->where('page.body', fn (string $body) => ! str_contains($body, '<script')));
    });
});

describe('moved addresses', function () {
    test('an old slug redirects permanently to the current one, keeping the query', function () {
        $page = aboutPage();
        $page->update(['slug' => ['uk' => 'nasha-istoriia', 'ru' => 'o-nas']]);

        $this->get('/pro-nas?utm_source=ig')
            ->assertMovedPermanently()
            ->assertRedirect(url('nasha-istoriia').'?utm_source=ig');
    });

    test('renaming twice still takes one hop to the live address', function () {
        $page = aboutPage();
        $page->update(['slug' => ['uk' => 'istoriia', 'ru' => 'o-nas']]);
        $page->update(['slug' => ['uk' => 'nasha-istoriia', 'ru' => 'o-nas']]);

        $this->get('/pro-nas')->assertRedirect(url('nasha-istoriia'));
        $this->get('/istoriia')->assertRedirect(url('nasha-istoriia'));
    });

    test('an address with capital letters redirects to the lowercase one', function () {
        aboutPage();

        $this->get('/RU/O-Nas')
            ->assertMovedPermanently()
            ->assertRedirect(url('ru/o-nas'));
    });

    test('a removed russian version sends its visitors to the ukrainian page', function () {
        $page = aboutPage();
        $page->update(['title' => ['uk' => 'Про нас', 'ru' => null], 'slug' => ['uk' => 'pro-nas', 'ru' => null]]);

        $this->get('/ru/o-nas')
            ->assertMovedPermanently()
            ->assertRedirect(url('pro-nas'));
    });

    test('a new page may take over an old address of another page', function () {
        $first = aboutPage();
        $first->update(['slug' => ['uk' => 'nasha-istoriia', 'ru' => 'o-nas']]);

        $second = Page::factory()->create(['slug' => ['uk' => 'pro-nas']]);

        expect($second->fresh()->urlFor(Locale::Uk))->toBe(url('pro-nas'));
        $this->get('/pro-nas')->assertOk();
    });

    test('deleting a page frees its addresses', function () {
        $page = aboutPage();

        $page->delete();

        $this->assertDatabaseMissing('urls', ['urlable_type' => 'page', 'urlable_id' => $page->id]);
        $this->get('/pro-nas')->assertNotFound();
    });
});

describe('manual redirects', function () {
    test('a redirect sends visitors to its target and counts the hit', function () {
        $redirect = Redirect::factory()->create(['from_path' => '/old-shop/kava', 'to_path' => '/ru']);

        $this->get('/old-shop/kava?ref=mail')
            ->assertMovedPermanently()
            ->assertRedirect(url('ru').'?ref=mail');

        expect($redirect->fresh())
            ->hits->toBe(1)
            ->last_hit_at->not->toBeNull();
    });

    test('a temporary redirect answers with 302', function () {
        Redirect::factory()->temporary()->create(['from_path' => '/sale', 'to_path' => 'https://example.com/promo']);

        $this->get('/sale')
            ->assertFound()
            ->assertRedirect('https://example.com/promo');
    });

    test('a live page wins over a redirect from the same address', function () {
        aboutPage();
        Redirect::factory()->create(['from_path' => '/pro-nas', 'to_path' => '/']);

        $this->get('/pro-nas')->assertOk();
    });
});

describe('not found', function () {
    test('an unknown address renders the storefront 404 page in the language of the url', function (string $path, string $locale, string $title) {
        $response = $this->get($path);

        $response->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/error')
                ->where('status', 404)
                ->where('locale', $locale));

        expect(headTag($response, 'title'))->toContain("{$title} | Vio</title>")
            ->and(headTag($response, 'robots'))->toContain('content="noindex, follow"')
            ->and(hreflangLinks($response))->toBe([]);
    })->with([
        'ukrainian' => ['/nema-takoi', 'uk', 'Сторінку не знайдено'],
        'russian' => ['/ru/net-takoy', 'ru', 'Страница не найдена'],
    ]);

    test('404s are logged with their hit count and referer', function () {
        $this->get('/stara-akciia', ['referer' => 'https://google.com/']);
        $this->get('/Stara-Akciia');

        expect(NotFoundLog::sole())
            ->path->toBe('/stara-akciia')
            ->hits->toBe(2)
            ->referer->toBe('https://google.com/');
    });

    test('scanner and asset requests are not logged', function (string $path) {
        $this->get($path)->assertNotFound();

        $this->assertDatabaseCount('not_found_logs', 0);
    })->with([
        'php probe' => '/wp-login.php',
        'dotfile' => '/.env',
        'missing asset' => '/images/logo.png',
    ]);

    test('log entries nobody requested for 90 days are pruned', function () {
        $stale = NotFoundLog::factory()->create(['last_seen_at' => now()->subDays(91)]);
        $recent = NotFoundLog::factory()->create(['last_seen_at' => now()->subDays(89)]);

        $this->artisan('model:prune', ['--model' => NotFoundLog::class])->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelExists($recent);
    });
});
