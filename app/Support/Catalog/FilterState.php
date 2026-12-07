<?php

namespace App\Support\Catalog;

/**
 * The filters selected in a catalog listing: values per group (attribute
 * codes and "roast") plus the "in stock only" switch. Immutable; every
 * change returns a new state, from which the matching link is built.
 */
final class FilterState
{
    public const string IN_STOCK = 'in_stock';

    /**
     * @param  array<string, list<string>>  $groups  Group key => selected value slugs.
     */
    public function __construct(
        public readonly array $groups = [],
        public readonly bool $inStock = false,
    ) {}

    /**
     * Read "?country=efiopiia,keniia&roast=light&in_stock=1", keeping only
     * known groups and values.
     *
     * @param  array<string, mixed>  $query
     * @param  array<string, list<string>>  $allowed  Group key => known value slugs.
     */
    public static function fromQuery(array $query, array $allowed): self
    {
        $groups = [];

        foreach ($allowed as $group => $values) {
            $raw = $query[$group] ?? null;

            if (! is_string($raw)) {
                continue;
            }

            $selected = array_values(array_intersect($values, explode(',', strtolower($raw))));

            if ($selected !== []) {
                $groups[$group] = $selected;
            }
        }

        return (new self($groups, ($query[self::IN_STOCK] ?? null) === '1'))->normalized();
    }

    public function has(string $group, string $value): bool
    {
        return in_array($value, $this->groups[$group] ?? [], true);
    }

    public function toggle(string $group, string $value): self
    {
        $values = $this->groups[$group] ?? [];

        $values = $this->has($group, $value)
            ? array_values(array_diff($values, [$value]))
            : [...$values, $value];

        return (new self([...$this->groups, $group => $values], $this->inStock))->normalized();
    }

    public function with(string $group, string $value): self
    {
        return $this->has($group, $value) ? $this : $this->toggle($group, $value);
    }

    public function withoutGroup(string $group): self
    {
        $groups = $this->groups;
        unset($groups[$group]);

        return new self($groups, $this->inStock);
    }

    public function withInStock(bool $inStock): self
    {
        return new self($this->groups, $inStock);
    }

    public function isEmpty(): bool
    {
        return $this->groups === [] && ! $this->inStock;
    }

    /**
     * The only selected value, when exactly one is selected and the stock
     * switch is off — such a state may have its own landing page.
     *
     * @return array{0: string, 1: string}|null [group, value]
     */
    public function soleValue(): ?array
    {
        if ($this->inStock || count($this->groups) !== 1) {
            return null;
        }

        $group = array_key_first($this->groups);
        $values = $this->groups[$group];

        return count($values) === 1 ? [$group, $values[0]] : null;
    }

    /**
     * Query parameters in a stable order, so one state has one URL.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [];

        foreach ($this->groups as $group => $values) {
            $query[$group] = implode(',', $values);
        }

        if ($this->inStock) {
            $query[self::IN_STOCK] = '1';
        }

        return $query;
    }

    private function normalized(): self
    {
        $groups = array_filter($this->groups, fn (array $values): bool => $values !== []);
        ksort($groups);

        foreach ($groups as $group => $values) {
            sort($values);
            $groups[$group] = array_values(array_unique($values));
        }

        return new self($groups, $this->inStock);
    }
}
