<?php

namespace App\Enums;

/**
 * Storefront languages.
 *
 * Ukrainian is the default and lives at the site root (required by the
 * state-language law); Russian is an additional version under "/ru".
 */
enum Locale: string
{
    case Uk = 'uk';
    case Ru = 'ru';

    public static function default(): self
    {
        return self::Uk;
    }

    public static function current(): self
    {
        return self::tryFrom(app()->getLocale()) ?? self::default();
    }

    /**
     * Resolve the locale from a request path such as "ru/kofe-v-zernah".
     */
    public static function fromPath(string $path): self
    {
        $segment = strtolower(explode('/', trim($path, '/'), 2)[0]);

        foreach (self::cases() as $locale) {
            if (! $locale->isDefault() && $segment === $locale->urlPrefix()) {
                return $locale;
            }
        }

        return self::default();
    }

    public function isDefault(): bool
    {
        return $this === self::default();
    }

    /**
     * The URL prefix of this locale; empty for the default locale.
     */
    public function urlPrefix(): string
    {
        return $this->isDefault() ? '' : $this->value;
    }

    /**
     * The route name prefix of this locale: "home" is Ukrainian, "ru.home" Russian.
     */
    public function routeNamePrefix(): string
    {
        return $this->isDefault() ? '' : $this->value.'.';
    }

    /**
     * Site-relative path in this locale: "kava" becomes "/kava" or "/ru/kava".
     */
    public function path(string $path = ''): string
    {
        $segments = array_filter([$this->urlPrefix(), trim($path, '/')], fn (string $segment): bool => $segment !== '');

        return '/'.implode('/', $segments);
    }

    /**
     * Absolute URL in this locale. The site root keeps its slash, matching
     * the canonical URL that laravel/head renders for it.
     */
    public function url(string $path = ''): string
    {
        $url = url($this->path($path));

        return parse_url($url, PHP_URL_PATH) === null ? $url.'/' : $url;
    }

    /**
     * Remove this locale's prefix from a request path: "ru/kofe" becomes "kofe".
     */
    public function stripPrefix(string $path): string
    {
        $path = trim($path, '/');
        $prefix = $this->urlPrefix();

        if ($prefix === '' || strcasecmp($path, $prefix) === 0) {
            return $prefix === '' ? $path : '';
        }

        return strncasecmp($path, $prefix.'/', strlen($prefix) + 1) === 0
            ? substr($path, strlen($prefix) + 1)
            : $path;
    }

    /**
     * Value for hreflang attributes. The region pins both versions to
     * Ukrainian users, since the store only ships within Ukraine.
     */
    public function hreflang(): string
    {
        return $this->value.'-UA';
    }

    public function ogLocale(): string
    {
        return $this->value.'_UA';
    }

    /**
     * Short label for the language switcher. Text only — never flags.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Uk => 'UA',
            self::Ru => 'RU',
        };
    }

    /**
     * The language name written in that language.
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::Uk => 'Українська',
            self::Ru => 'Русский',
        };
    }
}
