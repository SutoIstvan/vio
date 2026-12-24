<?php

namespace App\Support\Chat;

use App\Enums\Locale;
use App\Enums\RoastLevel;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Support\Catalog\ProductListing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * The categories and characteristics the shop really has, so the model
 * picks from them and never makes up a filter. Always in Ukrainian and in
 * the same order: the provider's cache needs identical requests.
 */
class CatalogVocabulary
{
    /**
     * @var Collection<int, ProductAttribute>|null
     */
    protected ?Collection $attributes = null;

    /**
     * @var array<string, array{id: int, name: string}>|null
     */
    protected ?array $categories = null;

    /**
     * Published categories: address => ID and full name ("Кава / Дріп-кава").
     *
     * @return array<string, array{id: int, name: string}>
     */
    public function categories(): array
    {
        if ($this->categories !== null) {
            return $this->categories;
        }

        $this->categories = [];
        $all = Category::query()->orderBy('position')->orderBy('id')->get()->keyBy('id');

        foreach ($all as $category) {
            $category->setRelation('parent', $category->parent_id === null ? null : $all->get($category->parent_id));
        }

        foreach ($all as $category) {
            if ($category->isPublishedIn(Locale::default())) {
                $names = array_map(
                    fn (Category $part): string => (string) $part->translation('name', Locale::default()),
                    [...$category->ancestors(), $category],
                );

                $this->categories[(string) $category->urlPathFor(Locale::default())] = [
                    'id' => $category->id,
                    'name' => implode(' / ', $names),
                ];
            }
        }

        return $this->categories;
    }

    /**
     * Characteristics buyers may filter by: code => name and values
     * (slug => label). Roast is a column of the product, not an attribute.
     *
     * @return array<string, array{name: string, values: array<string, string>}>
     */
    public function characteristics(): array
    {
        $locale = Locale::default();

        $characteristics = $this->attributes()->mapWithKeys(fn (ProductAttribute $attribute): array => [
            $attribute->code => [
                'name' => (string) $attribute->translation('name', $locale),
                'values' => $attribute->values->mapWithKeys(fn (AttributeValue $value): array => [
                    $value->slug => (string) $value->translation('value', $locale),
                ])->all(),
            ],
        ])->filter(fn (array $characteristic): bool => $characteristic['values'] !== [])->all();

        $characteristics[ProductListing::ROAST] = [
            'name' => trans('catalog.filters.roast', [], $locale->value),
            'values' => array_combine(
                array_column(RoastLevel::cases(), 'value'),
                array_map(fn (RoastLevel $level): string => trans("catalog.roast_level.{$level->value}", [], $locale->value), RoastLevel::cases()),
            ),
        ];

        return $characteristics;
    }

    /**
     * The name of a wished characteristic for the model: "Ноти смаку".
     */
    public function labelOf(string $code): string
    {
        return $this->characteristics()[$code]['name'] ?? Str::headline($code);
    }

    /**
     * "slug — Name; slug — Name", for descriptions of tool parameters.
     *
     * @param  array<string, string>  $values
     */
    public static function list(array $values): string
    {
        return implode('; ', array_map(
            fn (string $slug, string $label): string => "{$slug} — {$label}",
            array_keys($values),
            $values,
        ));
    }

    /**
     * @return Collection<int, ProductAttribute>
     */
    protected function attributes(): Collection
    {
        return $this->attributes ??= ProductAttribute::query()
            ->where('is_filterable', true)
            ->with(['values' => fn ($query) => $query->whereHas('products')])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
