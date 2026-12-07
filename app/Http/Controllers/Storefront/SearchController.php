<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Catalog\ProductCards;
use App\Support\Search\ProductSearch;
use App\Support\Search\SearchQuery;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

/**
 * The search page (/search?q=, noindex) and the header autocomplete.
 */
class SearchController extends Controller
{
    protected const int RESULTS = 48;

    protected const int SUGGESTED_PRODUCTS = 6;

    protected const int SUGGESTED_CATEGORIES = 3;

    public function __construct(protected ProductSearch $search) {}

    public function index(Request $request): Response
    {
        $locale = Locale::current();
        $query = $this->terms($request);

        Head::title($query === '' ? __('seo.search.title') : __('seo.search.results', ['query' => $query]));

        return Inertia::render('storefront/search', [
            'query' => $query,
            'products' => ProductCards::many($this->products($query, $locale, self::RESULTS), $locale),
        ]);
    }

    /**
     * Products and categories for the search box, as JSON.
     */
    public function suggest(Request $request): JsonResponse
    {
        $locale = Locale::current();
        $query = $this->terms($request);

        $products = array_map(fn (array $card): array => [
            'name' => $card['name'],
            'url' => $card['url'],
            'image' => $card['image'],
            'price' => $card['price'],
            'hasPriceRange' => $card['hasPriceRange'],
        ], ProductCards::many($this->products($query, $locale, self::SUGGESTED_PRODUCTS), $locale));

        return response()->json([
            'query' => $query,
            'products' => $products,
            'categories' => $query === '' ? [] : $this->categories($query, $locale),
        ]);
    }

    protected function terms(Request $request): string
    {
        $query = $request->query('q');

        return is_string($query) ? mb_substr(trim($query), 0, 100) : '';
    }

    /**
     * @return Collection<int, Product>
     */
    protected function products(string $query, Locale $locale, int $limit): Collection
    {
        if ($query === '') {
            return new Collection;
        }

        return $this->search->apply(Product::query()->visibleIn($locale), $query)
            ->with(ProductCards::relations())
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->limit($limit)
            ->get();
    }

    /**
     * Published categories whose name (in either language) matches.
     *
     * @return list<array{name: string, url: string}>
     */
    protected function categories(string $query, Locale $locale): array
    {
        $matches = [];

        foreach (Category::query()->where('is_active', true)->with(['urls', 'parent'])->orderBy('position')->get() as $category) {
            $url = $category->urlFor($locale);
            $names = implode(' ', array_filter($category->getTranslations('name'), is_string(...)));

            if ($url !== null && SearchQuery::matches($names, $query)) {
                $matches[] = ['name' => (string) $category->translation('name', $locale), 'url' => $url];
            }

            if (count($matches) === self::SUGGESTED_CATEGORIES) {
                break;
            }
        }

        return $matches;
    }
}
