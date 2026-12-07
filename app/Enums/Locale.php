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
