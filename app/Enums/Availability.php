<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Laravel\Head\Enums\OfferAvailability;

enum Availability: string implements HasColor, HasLabel
{
    case InStock = 'in_stock';

    /** Not on the shelf, but roasted fresh for the order. */
    case RoastToOrder = 'roast_to_order';

    case OutOfStock = 'out_of_stock';

    public function getLabel(): string
    {
        return __("catalog.availability.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InStock => 'success',
            self::RoastToOrder => 'warning',
            self::OutOfStock => 'gray',
        };
    }

    /**
     * The statuses an admin may give a product of this type: only coffee
     * is roasted to order.
     *
     * @return array<string, string>
     */
    public static function optionsFor(ProductType $type): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            if ($case !== self::RoastToOrder || $type->hasCoffeeProfile()) {
                $options[$case->value] = $case->getLabel();
            }
        }

        return $options;
    }

    public function isPurchasable(): bool
    {
        return $this !== self::OutOfStock;
    }

    public function toSchema(): OfferAvailability
    {
        return match ($this) {
            self::InStock => OfferAvailability::InStock,
            self::RoastToOrder => OfferAvailability::MadeToOrder,
            self::OutOfStock => OfferAvailability::OutOfStock,
        };
    }
}
