<?php

namespace App\Models\Concerns;

use App\Enums\Locale;
use App\Models\Url;
use App\Support\Seo\Sitemap;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/**
 * Gives a model its own storefront addresses (one per locale) in the `urls`
 * table, resolved by App\Http\Controllers\Storefront\ResolveUrlController.
 *
 * Changing a slug keeps the old address as a non-primary row, so old links
 * answer with a single 301 to the new address instead of a 404.
 *
 * @mixin Model
 */
trait HasUrls
{
    public static function bootHasUrls(): void
    {
        static::saved(function (Model $model): void {
            /** @var Model&self $model */
            $model->syncUrls();
        });

        static::deleted(function (Model $model): void {
            /** @var Model&self $model */
            $model->urls()->delete();

            Sitemap::flush();
        });
    }

    /**
     * The path of this model in the given locale (without the locale
     * prefix), or null when the model has no version in that locale.
     */
    abstract public function urlPathFor(Locale $locale): ?string;

    /**
     * Whether visitors may see the model in the given locale.
     */
    abstract public function isPublishedIn(Locale $locale): bool;

    /**
     * @return MorphMany<Url, $this>
     */
    public function urls(): MorphMany
    {
        return $this->morphMany(Url::class, 'urlable');
    }

    public function primaryUrl(Locale $locale): ?Url
    {
        return $this->urls->first(fn (Url $url): bool => $url->is_primary && $url->locale === $locale);
    }

    /**
     * Absolute URL in the given locale, or null when that version isn't published.
     */
    public function urlFor(Locale $locale): ?string
    {
        return $this->isPublishedIn($locale) ? $this->primaryUrl($locale)?->toUrl() : null;
    }

    /**
     * Absolute URLs of every published language version, keyed by locale.
     *
     * @return array<string, string>
     */
    public function localizedUrls(): array
    {
        $urls = [];

        foreach (Locale::cases() as $locale) {
            if (($url = $this->urlFor($locale)) !== null) {
                $urls[$locale->value] = $url;
            }
        }

        return $urls;
    }

    /**
     * Make the `urls` rows match the model's current paths.
     */
    public function syncUrls(): void
    {
        DB::transaction(function (): void {
            foreach (Locale::cases() as $locale) {
                $this->syncUrlFor($locale, $this->urlPathFor($locale));
            }
        });

        $this->unsetRelation('urls');

        Sitemap::flush();
    }

    protected function syncUrlFor(Locale $locale, ?string $path): void
    {
        $current = $this->urls()->where('locale', $locale)->primary()->first();

        if ($current?->path === $path) {
            return;
        }

        // Demote the live address: it now redirects to the new one (or, when
        // this language version was removed, to the default-locale version).
        $current?->update(['is_primary' => false]);

        if ($path === null) {
            return;
        }

        // An old, redirect-only address of another model may be reused.
        Url::query()
            ->where('locale', $locale)
            ->where('path', $path)
            ->where('is_primary', false)
            ->whereNot(fn ($query) => $query
                ->where('urlable_type', $this->getMorphClass())
                ->where('urlable_id', $this->getKey()))
            ->delete();

        $this->urls()->updateOrCreate(
            ['locale' => $locale, 'path' => $path],
            ['is_primary' => true],
        );
    }
}
