<?php

use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\Page;
use App\Models\Product;

test('the sitemap index lists every section', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.url('sitemaps/pages.xml').'</loc>', false);
});

test('each language version is listed with its alternates', function () {
    Page::factory()->withRussian()->create([
        'slug' => ['uk' => 'pro-nas', 'ru' => 'o-nas'],
    ]);

    $xml = $this->get('/sitemaps/pages.xml')->assertOk()->getContent();

    $urls = simplexml_load_string($xml);
    $urls->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $urls->registerXPathNamespace('xhtml', 'http://www.w3.org/1999/xhtml');

    $russian = $urls->xpath('//s:url[s:loc="'.url('ru/o-nas').'"]')[0];
    $alternates = collect($russian->xpath('xhtml:link'))
        ->mapWithKeys(fn (SimpleXMLElement $link) => [(string) $link['hreflang'] => (string) $link['href']]);

    expect($urls->xpath('//s:url[s:loc="'.url('pro-nas').'"]'))->toHaveCount(1)
        ->and($urls->xpath('//s:url[s:loc="'.url('/').'/"]'))->toHaveCount(1)
        ->and($urls->xpath('//s:url[s:loc="'.url('ru').'"]'))->toHaveCount(1)
        ->and((string) $russian->lastmod)->not->toBeEmpty()
        ->and($alternates->all())->toBe([
            'uk-UA' => url('pro-nas'),
            'ru-UA' => url('ru/o-nas'),
            'x-default' => url('pro-nas'),
        ]);
});

test('drafts and missing translations stay out of the sitemap', function () {
    Page::factory()->draft()->create(['slug' => ['uk' => 'chernetka']]);
    Page::factory()->create(['slug' => ['uk' => 'tilky-ukrainskoiu']]);

    $this->get('/sitemaps/pages.xml')
        ->assertDontSee(url('chernetka'))
        ->assertSee('<loc>'.url('tilky-ukrainskoiu').'</loc>', false)
        ->assertDontSee('/ru/tilky-ukrainskoiu');
});

test('the cached sitemap is refreshed when a page changes', function () {
    $page = Page::factory()->create(['slug' => ['uk' => 'stara-adresa']]);
    $this->get('/sitemaps/pages.xml')->assertSee(url('stara-adresa'));

    $page->update(['slug' => ['uk' => 'nova-adresa']]);

    $this->get('/sitemaps/pages.xml')
        ->assertSee(url('nova-adresa'))
        ->assertDontSee(url('stara-adresa'));
});

test('categories with their landings and products that are for sale have sections of their own', function () {
    $beans = Category::factory()->create(['slug' => ['uk' => 'kava-v-zernakh']]);
    FilterLanding::factory()->for($beans)->create(['slug' => ['uk' => 'efiopiia']]);
    Product::factory()->withVariant()->create(['slug' => ['uk' => 'efiopiia-irhacheffe']]);
    Product::factory()->create(['slug' => ['uk' => 'bez-variantiv']]);

    $this->get('/sitemap.xml')
        ->assertSee('<loc>'.url('sitemaps/categories.xml').'</loc>', false)
        ->assertSee('<loc>'.url('sitemaps/products.xml').'</loc>', false);

    $this->get('/sitemaps/categories.xml')
        ->assertOk()
        ->assertSee('<loc>'.url('kava-v-zernakh').'</loc>', false)
        ->assertSee('<loc>'.url('kava-v-zernakh/efiopiia').'</loc>', false);

    $this->get('/sitemaps/products.xml')
        ->assertOk()
        ->assertSee('<loc>'.url('efiopiia-irhacheffe').'</loc>', false)
        ->assertDontSee(url('bez-variantiv'));
});

test('an unknown sitemap section is not found', function () {
    $this->get('/sitemaps/unknown.xml')->assertNotFound();
});
