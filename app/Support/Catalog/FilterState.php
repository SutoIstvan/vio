<?php

namespace App\Support\Catalog;

/**
 * The filters selected in a catalog listing: values per group (attribute
 * codes and "roast"), a price range in hryvnias and the "in stock only"
 * switch. Immutable; every change returns a new state, from which the
 * matching link is built.
 */
final class FilterState
{
    public const string IN_STOCK = 'in_stock';

    public const string PRICE_FROM = 'price_from';

    public const string PRICE_TO = 'price_to';

    /**
     * @param  array<string, list<string>>  $groups  Group key => selected value slugs.
     */
    public function __construct(
        public readonly array $groups = [],
        public readonly bool $inStock = false,
        /** Whole hryvnias; null for no bound. */
        public readonly ?int $priceFrom = null,
        public readonly ?int $priceTo = null,
    ) {}

    /**
     * Read "?country=efiopiia,keniia&roast=light&price_from=200&in_stock=1",
     * keeping only known groups and values.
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

        return (new self(
            $groups,
            ($query[self::IN_STOCK] ?? null) === '1',
            self::price($query[self::PRICE_FROM] ?? null),
            self::price($query[self::PRICE_TO] ?? null),
        ))->normalized();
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

        return (new self([...$this->groups, $group => $values], $this->inStock, $this->priceFrom, $this->priceTo))->normalized();
    }

    public function with(string $group, string $value): self
    {
        return $this->has($group, $value) ? $this : $this->toggle($group, $value);
    }

    public function withoutGroup(string $group): self
    {
        $groups = $this->groups;
        unset($groups[$group]);

        return new self($groups, $this->inStock, $this->priceFrom, $this->priceTo);
    }

    public function withInStock(bool $inStock): self
    {
        return new self($this->groups, $inStock, $this->priceFrom, $this->priceTo);
    }

    public function withPrice(?int $from, ?int $to): self
    {
        return (new self($this->groups, $this->inStock, $from, $to))->normalized();
    }

    public function hasPrice(): bool
    {
        return $this->priceFrom !== null || $this->priceTo !== null;
    }

    /**
     * Whether a price in kopecks is inside the selected range.
     */
    public function allowsPrice(int $kopecks): bool
    {
        return ($this->priceFrom === null || $kopecks >= $this->priceFrom * 100)
            && ($this->priceTo === null || $kopecks <= $this->priceTo * 100);
    }

    public function isEmpty(): bool
    {
        return $this->groups === [] && ! $this->inStock && ! $this->hasPrice();
    }

    /**
     * The only selected value, when exactly one is selected and neither the
     * stock switch nor the price is set — such a state may have its own
     * landing page.
     *
     * @return array{0: string, 1: string}|null [group, value]
     */
    public function soleValue(): ?array
    {
        if ($this->inStock || $this->hasPrice() || count($this->groups) !== 1) {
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

        if ($this->priceFrom !== null) {
            $query[self::PRICE_FROM] = (string) $this->priceFrom;
        }

        if ($this->priceTo !== null) {
            $query[self::PRICE_TO] = (string) $this->priceTo;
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

        // "From 500 to 200" means 200–500.
        [$from, $to] = $this->priceFrom !== null && $this->priceTo !== null && $this->priceFrom > $this->priceTo
            ? [$this->priceTo, $this->priceFrom]
            : [$this->priceFrom, $this->priceTo];

        return new self($groups, $this->inStock, $from, $to);
    }

    /**
     * A positive whole number of hryvnias from the query, else null.
     */
    private static function price(mixed $raw): ?int
    {
        if (! is_string($raw) || preg_match('/^\d{1,7}$/', trim($raw)) !== 1) {
            return null;
        }

        $price = (int) trim($raw);

        return $price > 0 ? $price : null;
    }
}
