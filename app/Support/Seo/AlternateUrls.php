<?php

namespace App\Support\Seo;

use App\Enums\Locale;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Arr;

/**
 * The language versions of the current page (request scoped).
 *
 * Pages served by a named route ("shop" / "ru.shop") get their versions
 * automatically; pages resolved from the `urls` table (CMS pages, products,
 * categories) set theirs in the controller. The result feeds the hreflang
 * tags (HreflangTags) and the UA / RU language switcher.
 */
class AlternateUrls
{
    /**
     * @var array<string, string>|null
     */
    protected ?array $urls = null;

    public function __construct(
        protected Router $router,
        protected UrlGenerator $url,
    ) {}

    /**
     * @param  array<string, string>  $urls  Absolute URLs keyed by locale value.
     */
    public function set(array $urls): void
    {
        $this->urls = array_map($this->normalize(...), $urls);
    }

    /**
     * Absolute URLs of the versions that exist, keyed by locale value.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->urls ??= $this->fromCurrentRoute();
    }

    /**
     * Where the language switcher leads for each locale: the same page in
     * that language, or that language's home page when there is no version.
     *
     * @return array<string, string>
     */
    public function forSwitcher(): array
    {
        $alternates = $this->all();
        $urls = [];

        foreach (Locale::cases() as $locale) {
            $urls[$locale->value] = $alternates[$locale->value] ?? $locale->url();
        }

        return $urls;
    }

    /**
     * @return array<string, string>
     */
    protected function fromCurrentRoute(): array
    {
        $route = $this->router->current();

        if (! $route instanceof Route || ($name = $route->getName()) === null) {
            return [];
        }

        $baseName = $name;

        foreach (Locale::cases() as $locale) {
            $prefix = $locale->routeNamePrefix();

            if ($prefix !== '' && str_starts_with($name, $prefix)) {
                $baseName = substr($name, strlen($prefix));
            }
        }

        // Only URI parameters: Route::inertia() also keeps the component
        // name among the route parameters, which must not leak into URLs.
        $parameters = Arr::only($route->parameters(), $route->parameterNames());
        $urls = [];

        foreach (Locale::cases() as $locale) {
            $localizedName = $locale->routeNamePrefix().$baseName;

            // Only routes registered for every locale are language versions.
            if (! $this->router->has($localizedName)) {
                return [];
            }

            $urls[$locale->value] = $this->normalize(
                $this->url->route($localizedName, $parameters),
            );
        }

        return $urls;
    }

    /**
     * The site root keeps its trailing slash, like the canonical URL.
     */
    protected function normalize(string $url): string
    {
        return parse_url($url, PHP_URL_PATH) === null ? $url.'/' : $url;
    }
}
