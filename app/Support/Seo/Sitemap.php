<?php

namespace App\Support\Seo;

use App\Enums\Locale;
use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\Page;
use App\Models\Product;
use App\Support\Media\ResponsivePicture;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use XMLWriter;

/**
 * XML sitemaps: an index at /sitemap.xml and one file per section at
 * /sitemaps/{section}.xml. Every address lists its language versions as
 * xhtml:link alternates, so Google pairs the Ukrainian and Russian pages.
 *
 * The XML is cached until a model with URLs changes (see HasUrls).
 *
 * @phpstan-type SitemapEntry array{urls: array<string, string>, lastmod: CarbonInterface|null, images?: list<string>}
 */
class Sitemap
{
    /**
     * @var list<string>
     */
    public const array SECTIONS = ['pages', 'categories', 'products'];

    public static function flush(): void
    {
        Cache::forget(self::cacheKey('index'));

        foreach (self::SECTIONS as $section) {
            Cache::forget(self::cacheKey($section));
        }
    }

    public static function hasSection(string $section): bool
    {
        return in_array($section, self::SECTIONS, true);
    }

    public function index(): string
    {
        return Cache::remember(self::cacheKey('index'), now()->addDay(), function (): string {
            $xml = $this->startDocument('sitemapindex');

            foreach (self::SECTIONS as $section) {
                $lastModified = collect($this->entries($section))->pluck('lastmod')->filter()->max();

                $xml->startElement('sitemap');
                $xml->writeElement('loc', url("sitemaps/{$section}.xml"));

                if ($lastModified instanceof CarbonInterface) {
                    $xml->writeElement('lastmod', $lastModified->toAtomString());
                }

                $xml->endElement();
            }

            return $this->endDocument($xml);
        });
    }

    public function section(string $section): string
    {
        return Cache::remember(self::cacheKey($section), now()->addDay(), function () use ($section): string {
            $xml = $this->startDocument('urlset');
            $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
            $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');

            foreach ($this->entries($section) as $entry) {
                foreach ($entry['urls'] as $url) {
                    $this->writeUrl($xml, $url, $entry);
                }
            }

            return $this->endDocument($xml);
        });
    }

    /**
     * @return list<SitemapEntry>
     */
    protected function entries(string $section): array
    {
        return match ($section) {
            'pages' => [...$this->homePages(), ...$this->contentPages()],
            'categories' => [...$this->categories(), ...$this->landings()],
            'products' => $this->products(),
            default => [],
        };
    }

    /**
     * @return list<SitemapEntry>
     */
    protected function homePages(): array
    {
        $urls = [];

        foreach (Locale::cases() as $locale) {
            $urls[$locale->value] = $locale->url();
        }

        return [['urls' => $urls, 'lastmod' => null]];
    }

    /**
     * @return list<SitemapEntry>
     */
    protected function contentPages(): array
    {
        $entries = [];

        foreach (Page::query()->where('is_published', true)->with('urls')->lazyById() as $page) {
            $urls = $page->localizedUrls();

            if ($urls !== []) {
                $entries[] = ['urls' => $urls, 'lastmod' => $page->updated_at];
            }
        }

        return $entries;
    }

    /**
     * @return list<SitemapEntry>
     */
    protected function categories(): array
    {
        $entries = [];

        foreach (Category::query()->where('is_active', true)->with(['urls', 'parent'])->lazyById() as $category) {
            $urls = $category->localizedUrls();

            if ($urls !== []) {
                $entries[] = ['urls' => $urls, 'lastmod' => $category->updated_at];
            }
        }

        return $entries;
    }

    /**
     * @return list<SitemapEntry>
     */
    protected function landings(): array
    {
        $entries = [];

        foreach (FilterLanding::query()->where('is_active', true)->with(['urls', 'category.parent'])->lazyById() as $landing) {
            $urls = $landing->localizedUrls();

            if ($urls !== []) {
                $entries[] = ['urls' => $urls, 'lastmod' => $landing->updated_at];
            }
        }

        return $entries;
    }

    /**
     * Products with their photos (Google Images).
     *
     * @return list<SitemapEntry>
     */
    protected function products(): array
    {
        $entries = [];
        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('variants', fn ($query) => $query->where('is_active', true))
            ->with(['urls', 'media'])
            ->lazyById();

        foreach ($products as $product) {
            $urls = $product->localizedUrls();

            if ($urls !== []) {
                $entries[] = [
                    'urls' => $urls,
                    'lastmod' => $product->updated_at,
                    'images' => array_values($product->getMedia('images')->map(ResponsivePicture::url(...))->all()),
                ];
            }
        }

        return $entries;
    }

    /**
     * @param  SitemapEntry  $entry
     */
    protected function writeUrl(XMLWriter $xml, string $url, array $entry): void
    {
        $xml->startElement('url');
        $xml->writeElement('loc', $url);

        if ($entry['lastmod'] !== null) {
            $xml->writeElement('lastmod', $entry['lastmod']->toAtomString());
        }

        foreach ($entry['images'] ?? [] as $image) {
            $xml->startElement('image:image');
            $xml->writeElement('image:loc', $image);
            $xml->endElement();
        }

        if (count($entry['urls']) > 1) {
            foreach (Locale::cases() as $locale) {
                if (isset($entry['urls'][$locale->value])) {
                    $this->writeAlternate($xml, $locale->hreflang(), $entry['urls'][$locale->value]);
                }
            }

            $default = Locale::default()->value;

            if (isset($entry['urls'][$default])) {
                $this->writeAlternate($xml, 'x-default', $entry['urls'][$default]);
            }
        }

        $xml->endElement();
    }

    protected function writeAlternate(XMLWriter $xml, string $hreflang, string $url): void
    {
        $xml->startElement('xhtml:link');
        $xml->writeAttribute('rel', 'alternate');
        $xml->writeAttribute('hreflang', $hreflang);
        $xml->writeAttribute('href', $url);
        $xml->endElement();
    }

    protected function startDocument(string $root): XMLWriter
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($root);
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        return $xml;
    }

    protected function endDocument(XMLWriter $xml): string
    {
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    protected static function cacheKey(string $section): string
    {
        return "sitemap:{$section}";
    }
}
