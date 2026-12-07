<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a product's packs are measured in: coffee, chocolate and cheese by
 * weight, oils by volume. Variants hold the net quantity in this unit.
 */
enum Unit: string implements HasLabel
{
    case Gram = 'g';
    case Milliliter = 'ml';

    public function getLabel(): string
    {
        return __("catalog.unit.{$this->value}");
    }

    /**
     * "250 г", "1 кг", "1,5 кг", "500 мл", "1 л", "0,75 л".
     */
    public function format(int $quantity): string
    {
        [$small, $large] = $this === self::Gram ? ['g', 'kg'] : ['ml', 'l'];

        if ($quantity < 1000) {
            return __("catalog.quantity.{$small}", ['value' => $quantity]);
        }

        $value = rtrim(rtrim(number_format($quantity / 1000, 2, ',', ''), '0'), ',');

        return __("catalog.quantity.{$large}", ['value' => $value]);
    }

    /**
     * The amount unit prices and nutrition facts are given for: "100 г".
     */
    public function reference(): string
    {
        return __('catalog.quantity.'.$this->value, ['value' => 100]);
    }
}
