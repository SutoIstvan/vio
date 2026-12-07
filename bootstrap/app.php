<?php

use App\Enums\Locale;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\RemoveTrailingSlash;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Laravel\Head\Facades\Head;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RemoveTrailingSlash::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'locale_hint_dismissed']);

        $middleware->web(append: [
            HandleAppearance::class,
            SetLocale::class, // must run before HandleInertiaRequests
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'noindex' => NoIndex::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Storefront error pages (404 always; others once debug mode is off)
        // render inside the shop layout, in the language of the URL.
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $status = $response->statusCode();
            $request = $response->request;

            $rendersErrorPage = $status === 404
                || (! config('app.debug') && in_array($status, [403, 419, 429, 500, 503], true));

            if (! $rendersErrorPage
                || $request->is('api/*', 'admin', 'admin/*', 'livewire*')
                || $request->expectsJson()
                || $request->hasHeader('X-Livewire')) {
                return null;
            }

            app()->setLocale(Locale::fromPath($request->path())->value);

            Head::title(__("storefront.errors.{$status}.title"))
                ->description(__("storefront.errors.{$status}.description"));

            return $response->render('storefront/error', ['status' => $status])->withSharedData();
        });
    })->create();
