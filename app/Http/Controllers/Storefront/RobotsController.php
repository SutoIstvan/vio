<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * robots.txt. Only production may be crawled; local and staging copies
 * are closed so they never compete with the real shop in Google.
 */
class RobotsController extends Controller
{
    /**
     * Private areas. Catalog filters stay open on purpose: they carry
     * `noindex`, which Google can only see if it may crawl them.
     *
     * @var list<string>
     */
    private const array DISALLOWED_PATHS = [
        '/admin',
        '/livewire',
        '/dashboard',
        '/settings',
        '/cart',
        '/ru/cart',
        '/checkout',
        '/ru/checkout',
        '/account',
        '/ru/account',
        '/api/',
    ];

    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        if (app()->isProduction()) {
            foreach (self::DISALLOWED_PATHS as $path) {
                $lines[] = "Disallow: {$path}";
            }

            $lines[] = '';
            $lines[] = 'Sitemap: '.url('sitemap.xml');
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
