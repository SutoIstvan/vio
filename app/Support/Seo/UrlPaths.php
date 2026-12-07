<?php

namespace App\Support\Seo;

use App\Enums\Locale;
use App\Models\Url;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;

/**
 * Checks whether a storefront path may be given to a page, category or product.
 */
class UrlPaths
{
    /**
     * A slug: lowercase Latin letters and digits separated by single hyphens.
     */
    public const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function __construct(protected Router $router) {}

    /**
     * First path segments already used by application routes ("cart",
     * "admin", "ru", …) in the given locale.
     *
     * @return list<string>
     */
    public function reservedSegments(Locale $locale): array
    {
        $prefix = $locale->urlPrefix();
        $segments = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $uri = trim($route->uri(), '/');

            if ($prefix !== '') {
                if (! str_starts_with($uri, $prefix.'/')) {
                    continue;
                }

                $uri = substr($uri, strlen($prefix) + 1);
            }

            $segment = explode('/', $uri, 2)[0];

            if ($segment !== '' && ! str_starts_with($segment, '{')) {
                $segments[$segment] = true;
            }
        }

        return array_keys($segments);
    }

    public function isReserved(Locale $locale, string $path): bool
    {
        $segment = explode('/', trim($path, '/'), 2)[0];

        return in_array($segment, $this->reservedSegments($locale), true);
    }

    /**
     * Whether another model already lives at this path. Old (redirect-only)
     * addresses don't count: a new page may take them over.
     */
    public function isTaken(Locale $locale, string $path, ?Model $ignore = null): bool
    {
        return Url::query()
            ->where('locale', $locale)
            ->where('path', trim($path, '/'))
            ->primary()
            ->when($ignore?->exists, fn ($query) => $query->whereNot(fn ($query) => $query
                ->where('urlable_type', $ignore?->getMorphClass())
                ->where('urlable_id', $ignore?->getKey())))
            ->exists();
    }
}
