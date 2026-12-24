<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Support\Cart\CartData;
use App\Support\Cart\CartPricing;
use App\Support\Cart\CurrentCart;
use App\Support\FrontendTranslations;
use App\Support\Seo\AlternateUrls;
use App\Support\StorefrontNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = Locale::current();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => $locale->value,
            // Sent once per locale: the client keeps it across visits and
            // only receives a new dictionary when the language changes.
            'translations' => Inertia::once(fn () => app(FrontendTranslations::class)->for($locale))
                ->as("translations.{$locale->value}"),
            // Header and footer links; like the dictionary, sent once per locale.
            'navigation' => Inertia::once(fn () => app(StorefrontNavigation::class)->for($locale))
                ->as("navigation.{$locale->value}"),
            // Resolved after the controller ran: it may set the page's
            // language versions (AlternateUrls::set) for the UA / RU switcher.
            'localeUrls' => fn (): array => app(AlternateUrls::class)->forSwitcher(),
            // Priced anew on every response; free for visitors without a cart.
            'cart' => fn (): array => CartData::from(
                app(CartPricing::class)->price(app(CurrentCart::class)->find(), $locale),
                $locale,
            ),
            // The shop assistant's button and panel; null while it is off.
            'chat' => config('chat.enabled') ? ['maxLength' => (int) config('chat.limits.message_length')] : null,
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
