<?php

namespace App\Support\Catalog;

use App\Enums\Locale;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * The "Категорії" block of catalog listings: every top-level category side
 * by side with the number of its products — no kind of goods comes first —
 * and the branch of the selected category opened down to it.
 *
 * @phpstan-type CategoryNode array{label: string, href: string, count: int, selected: bool, current: bool, children: list<array<string, mixed>>}
 */
final class CategoryNavigation
{
    /**
     * Published categories by parent id (0 for the top level).
     *
     * @var array<int, list<Category>>
     */
    private array $publishedChildrenOf = [];

    /**
     * Ids of all subcategories by parent id, published or not: a category
     * lists the products of every subcategory, so it counts them too.
     *
     * @var array<int, list<int>>
     */
    private array $childIdsOf = [];

    /**
     * Category id => ids of the visible products filed directly in it.
     *
     * @var array<int, list<int>>
     */
    private array $productIdsOf = [];

    /**
     * The selected category and its ancestors.
     *
     * @var list<int>
     */
    private array $selectedPath = [];

    /**
     * @param  Category|null  $selected  The category of the page or of its landing; null for the whole catalog.
     * @param  bool  $isCategoryPage  Whether the page is the selected category itself rather than a landing in it.
     */
    public function __construct(
        private readonly Locale $locale,
        private readonly ?Category $selected = null,
        private readonly bool $isCategoryPage = true,
    ) {}

    /**
     * @return array{href: string, count: int, current: bool, items: list<CategoryNode>}
     */
    public function toArray(): array
    {
        $this->load();

        return [
            'href' => route($this->locale->routeNamePrefix().'shop'),
            'count' => Product::query()->visibleIn($this->locale)->count(),
            'current' => $this->selected === null,
            'items' => $this->nodes(0),
        ];
    }

    private function load(): void
    {
        $categories = Category::query()->with('urls')->ordered()->get();
        $byId = $categories->keyBy('id');

        foreach ($categories as $category) {
            // Parents from the same query: publishing and addresses walk up the tree.
            $category->setRelation('parent', $category->parent_id === null ? null : $byId->get($category->parent_id));
            $this->childIdsOf[$category->parent_id ?? 0][] = $category->id;
        }

        foreach ($categories as $category) {
            if ($category->isPublishedIn($this->locale)) {
                $this->publishedChildrenOf[$category->parent_id ?? 0][] = $category;
            }
        }

        for ($category = $byId->get($this->selected?->id); $category !== null && count($this->selectedPath) < 10; $category = $category->parent) {
            $this->selectedPath[] = $category->id;
        }

        foreach (DB::table('category_product')
            ->whereIn('product_id', Product::query()->visibleIn($this->locale)->select('products.id'))
            ->get(['category_id', 'product_id']) as $row) {
            $this->productIdsOf[(int) $row->category_id][] = (int) $row->product_id;
        }
    }

    /**
     * @return list<CategoryNode>
     */
    private function nodes(int $parentId): array
    {
        $nodes = [];

        foreach ($this->publishedChildrenOf[$parentId] ?? [] as $category) {
            $selected = in_array($category->id, $this->selectedPath, true);
            $count = count($this->productIdsUnder($category->id));

            // Empty categories and those hidden from menus stay out, unless the page is in them.
            if (! $selected && ($count === 0 || ! $category->show_in_menu)) {
                continue;
            }

            $nodes[] = [
                'label' => (string) $category->translation('name', $this->locale),
                'href' => (string) $category->urlFor($this->locale),
                'count' => $count,
                'selected' => $selected,
                'current' => $selected && $this->isCategoryPage && $category->id === $this->selected?->id,
                'children' => $selected ? $this->nodes($category->id) : [],
            ];
        }

        return $nodes;
    }

    /**
     * Distinct ids of the products in a category and its subcategories.
     *
     * @return array<int, true>
     */
    private function productIdsUnder(int $categoryId): array
    {
        $ids = array_fill_keys($this->productIdsOf[$categoryId] ?? [], true);

        foreach ($this->childIdsOf[$categoryId] ?? [] as $childId) {
            $ids += $this->productIdsUnder($childId);
        }

        return $ids;
    }
}
