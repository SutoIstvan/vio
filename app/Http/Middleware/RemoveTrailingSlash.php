<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "/kava/" → 301 "/kava". Laravel matches both forms, which would leave
 * every page reachable at two addresses (duplicate content).
 */
class RemoveTrailingSlash
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if ($path === '/' || ! str_ends_with($path, '/') || ! $request->isMethodSafe()) {
            return $next($request);
        }

        $url = $request->getSchemeAndHttpHost().$request->getBaseUrl().(rtrim($path, '/') ?: '/');
        $query = $request->getQueryString();

        return redirect()->to($query === null ? $url : $url.'?'.$query, 301);
    }
}
