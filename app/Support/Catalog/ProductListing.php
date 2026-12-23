<?php

namespace App\Support\Catalog;

use App\Enums\Locale;
use App\Enums\ProductSort;
use App\Enums\RoastLevel;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * A catalog listing (category, landing, the whole catalog): filters with
 * counts, sorting and pagination.
 *
 * The listing's products are loaded once in a light form and filtered,
 * counted and sorted in memory; only the cards of the current page are
 * loaded in full. That is fast and simple for a catalog of hundreds of
 * products; a search engine can take over when it grows.
 *
 * Every filter link is a real URL built on the server. A state of exactly
 * one value that has a landing page (/kava-v-zernakh/efiopiia) links to
 * that page instead of a query string.
 *
 * The whole catalog puts all kinds of goods on an equal footing: its
 * default order takes turns between the top-level categories, and it
 * offers only the filters most categories share.
 *
 * @phpstan-import-type ProductCard from ProductCards
 *
 * @phpstan-type FacetValue array{value: string, label: string, color: string|null, count: int, selected: bool, href: string}
 * @phpstan-type Facet array{key: string, label: string, values: list<FacetValue>}
 * @phpstan-type Candidate array{id: int, groups: array<string, list<string>>, available: bool, price: int, featured: bool, position: int, createdAt: int, branch: int}
 */
class ProductListing
{
    public const int PER_PAGE = 12;

    public const string ROAST = 'roast';

    /**
     * @var Collection<int, ProductAttribute>
     */
    protected Collection $attributes;

    /**
     * @var list<Candidate>|null
     */
    protected ?array $candidates = null;

    protected FilterState $filters;

    protected ProductSort $sort;

    /**
     * @param  Builder<Product>  $scope  The products of this listing visible in the locale.
     * @param  string  $baseUrl  Absolute URL of the unfiltered listing.
     * @param  array<string, string>  $landings  "group:value" => landing page URL.
     * @param  array<string, mixed>  $query  The request's query parameters.
     * @param  array{0: string, 1: string}|null  $preset  The value a landing page is narrowed to.
     * @param  bool  $wholeCatalog  Whether the listing spans every category (/shop).
     */
    public function __construct(
        protected Builder $scope,
        protected Locale $locale,
        protected string $baseUrl,
        array $query,
        protected array $landings = [],
        protected ?array $preset = null,
        protected bool $wholeCatalog = false,
    ) {
        $this->attributes = ProductAttribute::query()
            ->where('is_filterable', true)
            ->with('values')
            ->orderBy('position')
            ->get();

        $this->filters = FilterState::fromQuery($query, $this->allowedValues());
        $this->sort = ProductSort::fromQuery($query['sort'] ?? null);

        if ($this->preset !== null) {
            $this->filters = $this->filters->with(...$this->preset);
        }
    }

    public function filters(): FilterState
    {
        return $this->filters;
    }

    public function sort(): ProductSort
    {
        return $this->sort;
    }

    /**
     * Whether visitors chose filters or a sort order beyond what the page
     * itself is about: such pages are noindex with a canonical to the page.
     */
    public function isRefined(): bool
    {
        return ! $this->sort->isDefault()
            || $this->filters->hasPrice()
            || ! $this->filters->isEmpty() && $this->filters->soleValue() !== $this->preset;
    }

    /**
     * The landing page of the current state, if it has one.
     */
    public function landingUrl(): ?string
    {
        $sole = $this->filters->soleValue();

        return $sole === null ? null : $this->landings[implode(':', $sole)] ?? null;
    }

    /**
     * The address of the current filters and sort order, without the page.
     */
    public function stateUrl(): string
    {
        return $this->urlFor($this->filters, $this->sort);
    }

    /**
     * The lowest price in the listing (kopecks), for "ціна від …" titles.
     */
    public function minPrice(): ?int
    {
        $prices = array_filter(array_column($this->candidates(), 'price'));

        return $prices === [] ? null : min($prices);
    }

    /**
     * @return LengthAwarePaginator<int, ProductCard>
     */
    public function paginate(int $page): LengthAwarePaginator
    {
        $matching = array_values(array_filter(
            $this->candidates(),
            fn (array $candidate): bool => $this->matches($candidate, $this->filters),
        ));

        $ids = array_column($this->sorted($matching), 'id');
        $pageIds = array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        $products = Product::query()
            ->with(ProductCards::relations())
            ->findMany($pageIds)
            ->sortBy(fn (Product $product): int|false => array_search($product->id, $pageIds, true));

        [$path, $queryString] = array_pad(explode('?', $this->stateUrl(), 2), 2, null);
        parse_str($queryString ?? '', $query);

        return new LengthAwarePaginator(
            ProductCards::many($products, $this->locale),
            count($ids),
            self::PER_PAGE,
            $page,
            ['path' => $path, 'query' => $query],
        );
    }

    /**
     * Filter groups with the number of products each value would show,
     * given the other selected filters.
     *
     * @return list<Facet>
     */
    public function facets(): array
    {
        $facets = [];

        foreach ($this->groupDefinitions() as $key => $group) {
            // Roast or flavour notes belong to one kind of goods: the whole
            // catalog offers them once that category is chosen.
            if ($this->wholeCatalog && ! isset($this->filters->groups[$key]) && ! $this->isShared($key)) {
                continue;
            }

            $others = $this->filters->withoutGroup($key);
            $values = [];

            foreach ($group['values'] as $value => $definition) {
                $selected = $this->filters->has($key, $value);
                $count = count(array_filter(
                    $this->candidates(),
                    fn (array $candidate): bool => in_array($value, $candidate['groups'][$key] ?? [], true)
                        && $this->matches($candidate, $others),
                ));

                if ($count > 0 || $selected) {
                    $values[] = [
                        'value' => $value,
                        'label' => $definition['label'],
                        'color' => $definition['color'],
                        'count' => $count,
                        'selected' => $selected,
                        'href' => $this->urlFor($this->filters->toggle($key, $value), $this->sort),
                    ];
                }
            }

            // Shown even with one value: every listing offers the same kind
            // of filters, and a lone brand or country still tells something.
            if ($values !== []) {
                $facets[] = ['key' => $key, 'label' => $group['label'], 'values' => $values];
            }
        }

        return $facets;
    }

    /**
     * The "in stock only" switch.
     *
     * @return array{selected: bool, count: int, href: string}
     */
    public function inStockToggle(): array
    {
        $others = $this->filters->withInStock(false);

        return [
            'selected' => $this->filters->inStock,
            'count' => count(array_filter(
                $this->candidates(),
                fn (array $candidate): bool => $candidate['available'] && $this->matches($candidate, $others),
            )),
            'href' => $this->urlFor($this->filters->withInStock(! $this->filters->inStock), $this->sort),
        ];
    }

    /**
     * The price range: bounds of the listing (given the other filters) as
     * placeholders, the selected range, and the address without a price,
     * to which the form adds price_from / price_to.
     *
     * @return array{min: int|null, max: int|null, from: int|null, to: int|null, url: string}
     */
    public function priceRange(): array
    {
        $others = $this->filters->withPrice(null, null);
        $prices = array_column(array_filter(
            $this->candidates(),
            fn (array $candidate): bool => $candidate['price'] > 0 && $this->matches($candidate, $others),
        ), 'price');

        return [
            'min' => $prices === [] ? null : intdiv(min($prices), 100),
            'max' => $prices === [] ? null : (int) ceil(max($prices) / 100),
            'from' => $this->filters->priceFrom,
            'to' => $this->filters->priceTo,
            'url' => $this->urlFor($others, $this->sort),
        ];
    }

    /**
     * Chips of the selected values, each linking to the state without it.
     *
     * @return list<array{label: string, href: string}>
     */
    public function activeFilters(): array
    {
        $chips = [];
        $definitions = $this->groupDefinitions();

        foreach ($this->filters->groups as $key => $values) {
            foreach ($values as $value) {
                $chips[] = [
                    'label' => $definitions[$key]['values'][$value]['label'] ?? $value,
                    'href' => $this->urlFor($this->filters->toggle($key, $value), $this->sort),
                ];
            }
        }

        if ($this->filters->hasPrice()) {
            $chips[] = [
                'label' => $this->priceLabel(),
                'href' => $this->urlFor($this->filters->withPrice(null, null), $this->sort),
            ];
        }

        return $chips;
    }

    /**
     * "200–500 ₴", "від 200 ₴", "до 500 ₴".
     */
    protected function priceLabel(): string
    {
        $from = $this->filters->priceFrom;
        $to = $this->filters->priceTo;

        $label = match (true) {
            $from !== null && $to !== null => __('catalog.filters.price_between', ['from' => $from, 'to' => $to]),
            $from !== null => __('catalog.filters.price_from', ['from' => $from]),
            default => __('catalog.filters.price_to', ['to' => $to]),
        };

        return is_string($label) ? $label : '';
    }

    /**
     * @return list<array{value: string, selected: bool, href: string}>
     */
    public function sortOptions(): array
    {
        return array_map(fn (ProductSort $sort): array => [
            'value' => $sort->value,
            'selected' => $sort === $this->sort,
            'href' => $this->urlFor($this->filters, $sort),
        ], ProductSort::cases());
    }

    public function resetUrl(): string
    {
        return $this->urlFor(new FilterState, $this->sort);
    }

    protected function urlFor(FilterState $filters, ProductSort $sort): string
    {
        $sole = $filters->soleValue();
        $landing = $sole === null ? null : $this->landings[implode(':', $sole)] ?? null;

        $query = $landing === null ? $filters->toQuery() : [];

        if (! $sort->isDefault()) {
            $query['sort'] = $sort->value;
        }

        $url = $landing ?? $this->baseUrl;

        return $query === [] ? $url : $url.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param  Candidate  $candidate
     */
    protected function matches(array $candidate, FilterState $filters): bool
    {
        if ($filters->inStock && ! $candidate['available']) {
            return false;
        }

        if ($filters->hasPrice() && ! $filters->allowsPrice($candidate['price'])) {
            return false;
        }

        foreach ($filters->groups as $group => $values) {
            if (array_intersect($values, $candidate['groups'][$group] ?? []) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<Candidate>  $candidates
     * @return list<Candidate>
     */
    protected function sorted(array $candidates): array
    {
        usort($candidates, fn (array $a, array $b): int => match ($this->sort) {
            ProductSort::Popular => [$b['featured'], $a['position'], $a['id']] <=> [$a['featured'], $b['position'], $b['id']],
            ProductSort::Newest => [$b['createdAt'], $b['id']] <=> [$a['createdAt'], $a['id']],
            ProductSort::PriceAsc => [$a['price'], $a['id']] <=> [$b['price'], $b['id']],
            ProductSort::PriceDesc => [$b['price'], $a['id']] <=> [$a['price'], $b['id']],
        });

        return $this->wholeCatalog && $this->sort === ProductSort::Popular
            ? $this->takingTurns($candidates)
            : $candidates;
    }

    /**
     * The first product of each top-level category, then the second of
     * each, and so on: no kind of goods fills the first page by itself.
     *
     * @param  list<Candidate>  $candidates  Sorted within each category.
     * @return list<Candidate>
     */
    protected function takingTurns(array $candidates): array
    {
        $turnsTaken = [];
        $queue = [];

        foreach ($candidates as $candidate) {
            $turn = $turnsTaken[$candidate['branch']] = ($turnsTaken[$candidate['branch']] ?? 0) + 1;
            $queue[] = ['key' => [$turn, $candidate['branch']], 'candidate' => $candidate];
        }

        usort($queue, fn (array $a, array $b): int => $a['key'] <=> $b['key']);

        return array_column($queue, 'candidate');
    }

    /**
     * Whether most top-level categories of the listing have products with
     * a value in the filter group: country or brand apply to most goods,
     * brewing method only to coffee and its accessories.
     */
    protected function isShared(string $group): bool
    {
        $branches = [];
        $using = [];

        foreach ($this->candidates() as $candidate) {
            $branches[$candidate['branch']] = true;

            if (($candidate['groups'][$group] ?? []) !== []) {
                $using[$candidate['branch']] = true;
            }
        }

        return count($using) * 2 > count($branches);
    }

    /**
     * @return list<Candidate>
     */
    protected function candidates(): array
    {
        if ($this->candidates !== null) {
            return $this->candidates;
        }

        $groupOfAttribute = $this->attributes->pluck('code', 'id');
        $branchOf = $this->wholeCatalog ? $this->branchRanks() : [];

        $products = (clone $this->scope)
            ->with([
                'activeVariants:id,product_id,price,availability,track_stock,stock_qty,is_active',
                'attributeValues:attribute_values.id,attribute_values.product_attribute_id,attribute_values.slug',
            ])
            ->get(['products.id', 'products.primary_category_id', 'products.roast_level', 'products.is_featured', 'products.position', 'products.created_at']);

        return $this->candidates = array_values($products->map(function (Product $product) use ($groupOfAttribute, $branchOf): array {
            $groups = [];

            foreach ($product->attributeValues as $value) {
                $group = $groupOfAttribute[$value->product_attribute_id] ?? null;

                if ($group !== null) {
                    $groups[$group][] = $value->slug;
                }
            }

            if ($product->roast_level !== null) {
                $groups[self::ROAST] = [$product->roast_level->value];
            }

            $variants = $product->activeVariants;

            return [
                'id' => $product->id,
                'groups' => $groups,
                // "In stock only" leaves out goods on order: they come from the supplier.
                'available' => $variants->contains(fn (ProductVariant $variant): bool => $variant->stockStatus()->isAvailableNow()),
                'price' => (int) $variants->min('price'),
                'featured' => $product->is_featured,
                'position' => $product->position,
                'createdAt' => (int) $product->created_at?->getTimestamp(),
                // Products without a category make a group of their own, last.
                'branch' => $branchOf[$product->primary_category_id] ?? PHP_INT_MAX,
            ];
        })->all());
    }

    /**
     * Category id => the place of its top-level category among the
     * top-level categories.
     *
     * @return array<int, int>
     */
    protected function branchRanks(): array
    {
        $categories = Category::query()->ordered()->get(['id', 'parent_id']);
        $parentOf = $categories->pluck('parent_id', 'id')->all();
        $rankOfRoot = $categories->whereNull('parent_id')->pluck('id')->flip()->all();
        $ranks = [];

        foreach (array_keys($parentOf) as $id) {
            $root = $id;

            for ($depth = 0; isset($parentOf[$root]) && $depth < 10; $depth++) {
                $root = $parentOf[$root];
            }

            $ranks[$id] = $rankOfRoot[$root] ?? PHP_INT_MAX;
        }

        return $ranks;
    }

    /**
     * Filter groups: the filterable attributes, then the roast level.
     *
     * @return array<string, array{label: string, values: array<string, array{label: string, color: string|null}>}>
     */
    protected function groupDefinitions(): array
    {
        $groups = [];

        foreach ($this->attributes as $attribute) {
            $groups[$attribute->code] = [
                'label' => (string) $attribute->translation('name', $this->locale),
                'values' => $attribute->values->mapWithKeys(fn (AttributeValue $value): array => [
                    $value->slug => ['label' => (string) $value->translation('value', $this->locale), 'color' => $value->color],
                ])->all(),
            ];
        }

        $groups[self::ROAST] = [
            'label' => __('catalog.filters.roast'),
            'values' => collect(RoastLevel::cases())->mapWithKeys(fn (RoastLevel $level): array => [
                $level->value => ['label' => $level->getLabel(), 'color' => null],
            ])->all(),
        ];

        return $groups;
    }

    /**
     * @return array<string, list<string>>
     */
    protected function allowedValues(): array
    {
        return array_map(fn (array $group): array => array_keys($group['values']), $this->groupDefinitions());
    }
}
