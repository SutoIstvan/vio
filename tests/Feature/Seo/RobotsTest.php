<?php

test('copies other than production are closed to crawlers', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nDisallow: /\n");
});

test('production hides private areas and announces the sitemap', function () {
    $this->app['env'] = 'production';

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee("Disallow: /admin\n", false)
        ->assertSee("Disallow: /ru/cart\n", false)
        ->assertSee('Sitemap: '.url('sitemap.xml'), false)
        ->assertDontSee("Disallow: /\n", false);
});
