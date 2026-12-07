<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the application locale from the URL prefix ("/ru/..." → ru,
 * everything else → uk).
 *
 * The locale is taken from the URL only — never from IP, cookies or the
 * Accept-Language header — so Googlebot always sees the same content for
 * the same URL. Runs before HandleInertiaRequests so shared props are
 * built in the right language.
 */
class SetLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(Locale::fromPath($request->path())->value);

        return $next($request);
    }
}
