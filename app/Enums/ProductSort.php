<?php

namespace App\Enums;

/**
 * Sort orders of catalog listings (?sort=). Labels live in the frontend
 * dictionary: storefront.catalog.sort.{value}.
 */
enum ProductSort: string
{
    case Popular = 'popular';
    case Newest = 'new';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';

    public static function default(): self
    {
        return self::Popular;
    }

    public static function fromQuery(mixed $value): self
    {
        return is_string($value) ? self::tryFrom($value) ?? self::default() : self::default();
    }

    public function isDefault(): bool
    {
        return $this === self::default();
    }
}
