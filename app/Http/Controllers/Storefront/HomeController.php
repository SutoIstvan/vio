<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Catalog\ProductCards;
use App\Support\Media\ResponsivePicture;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

/**
 * @phpstan-import-type PictureData from ResponsivePicture
 */
class HomeController extends Controller
{
    /**
     * How many products the "Хіти продажів" block shows.
     */
    protected const int FEATURED = 8;

    public function __invoke(): Response
    {
        $locale = Locale::current();

        Head::title(__('seo.home.title'), exact: true)
            ->description(__('seo.home.description'))
            ->schema(Schema::organization()
                ->name(config('app.name'))
                ->url(Locale::default()->url())
                ->logo(asset('apple-touch-icon.png')))
            ->schema(Schema::webSite()
                ->name(config('app.name'))
                ->url($locale->url())
                ->set('inLanguage', $locale->hreflang()));

        return Inertia::render('storefront/home', [
            'featured' => ProductCards::many($this->featured($locale), $locale),
            'categories' => $this->categories($locale),
        ]);
    }

    /**
     * @return iterable<Product>
     */
    protected function featured(Locale $locale): iterable
    {
        return Product::query()
            ->visibleIn($locale)
            ->where('is_featured', true)
            ->with(ProductCards::relations())
            ->orderBy('position')
            ->limit(self::FEATURED)
            ->get();
    }

    /**
     * Top-level menu categories as tiles.
     *
     * @return list<array{name: string, url: string, image: PictureData|null}>
     */
    protected function categories(Locale $locale): array
    {
        $tiles = [];

        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->where('show_in_menu', true)
            ->with(['urls', 'media'])
            ->ordered()
            ->get();

        foreach ($categories as $category) {
            if (($url = $category->urlFor($locale)) === null) {
                continue;
            }

            $name = (string) $category->translation('name', $locale);
            $image = $category->getFirstMedia('image');

            $tiles[] = [
                'name' => $name,
                'url' => $url,
                'image' => $image === null ? null : ResponsivePicture::fromMedia($image, $name),
            ];
        }

        return $tiles;
    }
}
