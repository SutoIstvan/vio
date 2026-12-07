<?php

namespace App\Models\Contracts;

use App\Enums\Locale;

/**
 * A model with its own storefront addresses in the `urls` table
 * (implemented by App\Models\Concerns\HasUrls).
 */
interface Addressable
{
    /**
     * The path in the given locale (without the locale prefix), or null
     * when the model has no version in that locale.
     */
    public function urlPathFor(Locale $locale): ?string;

    /**
     * Whether visitors may see the model in the given locale.
     */
    public function isPublishedIn(Locale $locale): bool;

    /**
     * Absolute URL in the given locale, or null when that version isn't published.
     */
    public function urlFor(Locale $locale): ?string;

    /**
     * Absolute URLs of every published language version, keyed by locale.
     *
     * @return array<string, string>
     */
    public function localizedUrls(): array;

    public function syncUrls(): void;
}
