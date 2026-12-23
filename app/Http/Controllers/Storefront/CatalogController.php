<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FilterLanding;
use App\Models\Product;
use App\Support\Catalog\CategoryNavigation;
use App\Support\Catalog\ProductListing;
use App\Support\Money;
use App\Support\Seo\AlternateUrls;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

/**
 * Catalog listings: the whole catalog (/shop), categories and filter
 * landings. Categories and landings are reached through
 * ResolveUrlController, never through routes of their own.
 *
 * @phpstan-type ListingTexts array{heading: string, title: string|null, description: string|null, intro: string|null, seoText: string|null}
 */
class CatalogController extends Controller
{
    public function __construct(protected AlternateUrls $alternates) {}

    public function index(Request $request): Response
    {
        $locale = Locale::current();
        $baseUrl = route($locale->routeNamePrefix().'shop');

        $listing = new ProductListing(
            Product::query()->visibleIn($locale),
            $locale,
            $baseUrl,
            $request->query(),
            wholeCatalog: true,
        );

        return $this->render($request, $listing, new CategoryNavigation($locale), [
            'heading' => __('seo.catalog.heading'),
            'title' => __('seo.catalog.title'),
            'description' => __('seo.catalog.description'),
            'intro' => null,
            'seoText' => null,
        ], [
            ['label' => __('seo.catalog.heading'), 'href' => null],
        ], $this->categoryLinks(Category::query()->whereNull('parent_id')->where('show_in_menu', true), $locale), []);
    }

    public function category(Category $category, Request $request): Response|RedirectResponse
    {
        $locale = Locale::current();

        abort_unless($category->isPublishedIn($locale), 404);

        $listing = $this->listingOf($category, $request, $locale);

        // "?country=efiopiia" has its own landing page: one address per content.
        if (($landingUrl = $listing->landingUrl()) !== null) {
            $query = array_filter(['sort' => $request->query('sort'), 'page' => $request->query('page')], is_string(...));

            return redirect()->to($query === [] ? $landingUrl : $landingUrl.'?'.http_build_query($query), 301);
        }

        $this->alternates->set($category->localizedUrls());

        return $this->render($request, $listing, new CategoryNavigation($locale, $category), $this->texts($category, $locale), [
            ...$this->categoryCrumbs($category, $locale),
            ['label' => (string) $category->translation('name', $locale), 'href' => null],
        ], $this->categoryLinks($category->children(), $locale), $this->landingLinks($category, $locale));
    }

    public function landing(FilterLanding $landing, Request $request): Response
    {
        $locale = Locale::current();

        abort_unless($landing->isPublishedIn($locale), 404);

        $category = $landing->category;
        $value = $landing->attributeValue->load('productAttribute');
        $listing = $this->listingOf($category, $request, $locale, [(string) $value->productAttribute?->code, $value->slug]);

        $this->alternates->set($landing->localizedUrls());

        $heading = (string) $landing->translation('h1', $locale);

        return $this->render($request, $listing, new CategoryNavigation($locale, $category, isCategoryPage: false), [
            'heading' => $heading,
            'title' => $landing->translation('meta_title', $locale),
            'description' => $landing->translation('meta_description', $locale),
            'intro' => $landing->translation('description', $locale),
            'seoText' => $landing->translation('seo_text', $locale),
        ], [
            ...$this->categoryCrumbs($category, $locale),
            ['label' => (string) $category->translation('name', $locale), 'href' => $category->urlFor($locale)],
            ['label' => $heading, 'href' => null],
        ], [], $this->landingLinks($category, $locale, except: $landing));
    }

    /**
     * @param  array{0: string, 1: string}|null  $preset
     */
    protected function listingOf(Category $category, Request $request, Locale $locale, ?array $preset = null): ProductListing
    {
        $categoryIds = $category->selfAndDescendantIds();

        return new ProductListing(
            Product::query()
                ->visibleIn($locale)
                ->whereHas('categories', fn (Builder $query) => $query->whereIn('categories.id', $categoryIds)),
            $locale,
            (string) $category->urlFor($locale),
            $request->query(),
            $this->landingUrls($category, $locale),
            $preset,
        );
    }

    /**
     * @param  ListingTexts  $texts
     * @param  list<array{label: string, href: string|null}>  $crumbs  Without the home page.
     * @param  list<array{label: string, href: string}>  $subcategories
     * @param  list<array{label: string, href: string}>  $landingLinks
     */
    protected function render(Request $request, ProductListing $listing, CategoryNavigation $categories, array $texts, array $crumbs, array $subcategories, array $landingLinks): Response
    {
        $locale = Locale::current();
        $page = max(1, $request->integer('page', 1));
        $products = $listing->paginate($page);

        abort_if($page > max(1, $products->lastPage()), 404);

        $homeLabel = __('storefront.breadcrumbs.home');
        $crumbs = [['label' => $homeLabel, 'href' => $locale->url()], ...$crumbs];
        $heading = $texts['heading'];
        $minPrice = $listing->minPrice();

        $title = $texts['title'] ?? ($minPrice === null
            ? __('seo.category.title_without_price', ['name' => $heading])
            : __('seo.category.title', ['name' => $heading, 'price' => Money::format($minPrice)]));

        $description = $texts['description']
            ?? ($texts['intro'] !== null ? Str::limit($texts['intro'], 160) : null)
            ?? __('seo.category.description', ['name' => $heading, 'price' => Money::format($minPrice ?? 0)]);

        if ($page > 1) {
            $title .= __('seo.page_suffix', ['page' => $page]);
        }

        Head::title($title)
            ->description($description)
            ->schema(Schema::breadcrumbs()->items(collect($crumbs)->mapWithKeys(fn (array $crumb): array => [
                $crumb['label'] => $crumb['href'] ?? $listing->stateUrl(),
            ])->all()))
            ->schema(Schema::make('CollectionPage')
                ->set('name', $heading)
                ->set('url', $listing->stateUrl())
                ->set('mainEntity', [
                    '@type' => 'ItemList',
                    'numberOfItems' => $products->total(),
                    'itemListElement' => collect($products->items())->values()->map(fn (array $card, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => ($page - 1) * ProductListing::PER_PAGE + $index + 1,
                        'url' => $card['url'],
                        'name' => $card['name'],
                    ])->all(),
                ]));

        if ($listing->isRefined()) {
            // Filter and sort combinations stay out of the index; the
            // canonical (without the query) points to the page itself.
            Head::robots('noindex, follow');
        } elseif ($page > 1) {
            // Further pages are indexable on their own (self-canonical).
            Head::canonical($listing->stateUrl().'?page='.$page);
            $this->alternates->set(array_map(fn (string $url): string => $url.'?page='.$page, $this->alternates->all()));
        }

        return Inertia::render('storefront/catalog', [
            'listing' => [
                'heading' => $heading,
                'intro' => $texts['intro'],
                // SEO texts belong to the first page only.
                'seoText' => $page === 1 && $texts['seoText'] !== null ? RichContentRenderer::make($texts['seoText'])->toHtml() : null,
                'categories' => $categories->toArray(),
                'subcategories' => $subcategories,
                'landingLinks' => $landingLinks,
                'facets' => $listing->facets(),
                'inStock' => $listing->inStockToggle(),
                'price' => $listing->priceRange(),
                'activeFilters' => $listing->activeFilters(),
                'sortOptions' => $listing->sortOptions(),
                'resetUrl' => $listing->resetUrl(),
            ],
            'products' => Inertia::scroll($products),
            'breadcrumbs' => $crumbs,
        ]);
    }

    /**
     * @return ListingTexts
     */
    protected function texts(Category $category, Locale $locale): array
    {
        return [
            'heading' => $category->heading($locale),
            'title' => $category->translation('meta_title', $locale),
            'description' => $category->translation('meta_description', $locale),
            'intro' => $category->translation('description', $locale),
            'seoText' => $category->translation('seo_text', $locale),
        ];
    }

    /**
     * Crumbs of the parent categories (without the home page).
     *
     * @return list<array{label: string, href: string|null}>
     */
    protected function categoryCrumbs(Category $category, Locale $locale): array
    {
        return array_map(fn (Category $ancestor): array => [
            'label' => (string) $ancestor->translation('name', $locale),
            'href' => $ancestor->urlFor($locale),
        ], $category->ancestors());
    }

    /**
     * Published categories of the query as chips.
     *
     * @param  Builder<Category>|HasMany<Category, Category>  $query
     * @return list<array{label: string, href: string}>
     */
    protected function categoryLinks(Builder|HasMany $query, Locale $locale): array
    {
        $links = [];

        foreach ($query->with(['urls', 'parent'])->orderBy('position')->get() as $category) {
            if (($url = $category->urlFor($locale)) !== null) {
                $links[] = ['label' => (string) $category->translation('name', $locale), 'href' => $url];
            }
        }

        return $links;
    }

    /**
     * Landing pages of the category, keyed by "attribute:value".
     *
     * @return array<string, string>
     */
    protected function landingUrls(Category $category, Locale $locale): array
    {
        $urls = [];

        foreach ($this->publishedLandings($category, $locale) as $landing) {
            $key = $landing->attributeValue->productAttribute?->code.':'.$landing->attributeValue->slug;
            $urls[$key] = (string) $landing->urlFor($locale);
        }

        return $urls;
    }

    /**
     * "See also" links to the category's landing pages.
     *
     * @return list<array{label: string, href: string}>
     */
    protected function landingLinks(Category $category, Locale $locale, ?FilterLanding $except = null): array
    {
        $links = [];

        foreach ($this->publishedLandings($category, $locale) as $landing) {
            if ($landing->isNot($except)) {
                $links[] = ['label' => (string) $landing->translation('h1', $locale), 'href' => (string) $landing->urlFor($locale)];
            }
        }

        return $links;
    }

    /**
     * @return list<FilterLanding>
     */
    protected function publishedLandings(Category $category, Locale $locale): array
    {
        return once(fn (): array => array_values($category->filterLandings()
            ->with(['urls', 'attributeValue.productAttribute'])
            ->get()
            ->each(fn (FilterLanding $landing) => $landing->setRelation('category', $category))
            ->filter(fn (FilterLanding $landing): bool => $landing->isPublishedIn($locale))
            ->all()));
    }
}
