<?php

namespace App\Support\Seo;

use App\Enums\Locale;
use Laravel\Head\Rendering\ResolvedHead;
use Laravel\Head\Rendering\TagRenderer;
use Laravel\Head\Tags\TagBuilder;

/**
 * Renders og:locale and the hreflang alternates of the current page.
 *
 * laravel/head evaluates Head::defaults() once at boot, before the locale is
 * known, so these locale-dependent tags are built at render time instead,
 * from the request's AlternateUrls. Registered with Head::extend().
 */
class HreflangTags extends TagBuilder
{
    public static function key(): string
    {
        return 'vio-hreflang';
    }

    /**
     * @return array<int, string>
     */
    public static function routeAttributeKeys(): array
    {
        return [];
    }

    /**
     * Render for page heads only. Every page head has a title (from
     * Head::defaults), while the separate Inertia "globals" head, rendered
     * alongside it in @head, has none — rendering there would duplicate tags.
     */
    public static function rendersWhenEmpty(ResolvedHead $head): bool
    {
        return $head->title() !== null;
    }

    public function overlayOn(?TagBuilder $base): static
    {
        return $this;
    }

    public function isEmpty(): bool
    {
        return true;
    }

    public function toTags(ResolvedHead $head, TagRenderer $tags): array
    {
        $current = Locale::current();
        $alternates = app(AlternateUrls::class)->all();

        $elements = [$tags->meta('property', 'og:locale', $current->ogLocale(), 'og:locale')];

        foreach (Locale::cases() as $locale) {
            if ($locale !== $current && isset($alternates[$locale->value])) {
                $elements[] = $tags->meta('property', 'og:locale:alternate', $locale->ogLocale(), 'og:locale:alternate:'.$locale->value);
            }
        }

        if (! $this->shouldRenderHreflang($head, $current, $alternates)) {
            return $elements;
        }

        foreach (Locale::cases() as $locale) {
            if (isset($alternates[$locale->value])) {
                $elements[] = $this->alternate($tags, $locale->hreflang(), $alternates[$locale->value]);
            }
        }

        $default = Locale::default()->value;

        if (isset($alternates[$default])) {
            $elements[] = $this->alternate($tags, 'x-default', $alternates[$default]);
        }

        return $elements;
    }

    /**
     * Hreflang belongs on indexable pages that have another language version
     * and that list themselves among the versions (a self-reference).
     *
     * @param  array<string, string>  $alternates
     */
    protected function shouldRenderHreflang(ResolvedHead $head, Locale $current, array $alternates): bool
    {
        $robots = strtolower($head->robots() ?? '');

        if (str_contains($robots, 'noindex') || str_contains($robots, 'none')) {
            return false;
        }

        return count($alternates) > 1 && isset($alternates[$current->value]);
    }

    protected function alternate(TagRenderer $tags, string $hreflang, string $url): string
    {
        return $tags->linkWithAttributes('alternate', ['hreflang' => $hreflang, 'href' => $url], 'alternate:'.$hreflang);
    }
}
