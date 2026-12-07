<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Head\Facades\Head;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a page out of search results (cart, checkout, account, search).
 * Links on it are still followed. Hreflang tags are dropped automatically
 * for such pages (see App\Support\Seo\HreflangTags).
 */
class NoIndex
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Head::robots('noindex, follow');

        return $next($request);
    }
}
