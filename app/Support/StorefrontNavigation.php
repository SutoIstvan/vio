<?php

namespace App\Support;

use App\Enums\Locale;
use App\Models\Category;
use App\Models\Page;

/**
 * Links of the header and footer: top-level catalog categories and the
 * content pages, in one language. Shared with every storefront page.
 */
class StorefrontNavigation
{
    /**
     * @return array{categories: list<array{label: string, href: string}>, pages: list<array{label: string, href: string}>}
     */
    public function for(Locale $locale): array
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->where('show_in_menu', true)
            ->with('urls')
            ->ordered()
            ->get();

        $pages = Page::query()->where('is_published', true)->with('urls')->orderBy('id')->get();

        return [
            'categories' => $this->links($categories, 'name', $locale),
            'pages' => $this->links($pages, 'title', $locale),
        ];
    }

    /**
     * @param  iterable<Category|Page>  $models
     * @return list<array{label: string, href: string}>
     */
    protected function links(iterable $models, string $labelAttribute, Locale $locale): array
    {
        $links = [];

        foreach ($models as $model) {
            if (($url = $model->urlFor($locale)) !== null) {
                $links[] = ['label' => (string) $model->translation($labelAttribute, $locale), 'href' => $url];
            }
        }

        return $links;
    }
}
