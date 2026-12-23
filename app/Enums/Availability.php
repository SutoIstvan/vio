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

    /**
     * Brought from the supplier for the buyer: ships in a few days, and the
     * manager calls about the price and availability. A tracked pack "in
     * stock" goes on order by itself once the shelf is empty.
     */
    case OnOrder = 'on_order';

    /** Taken off sale: can't be bought, not even on order. */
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
            self::OnOrder => 'info',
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

    /**
     * Sent without waiting for a supplier: what the "in stock only"
     * catalog filter shows.
     */
    public function isAvailableNow(): bool
    {
        return $this === self::InStock || $this === self::RoastToOrder;
    }

    public function toSchema(): OfferAvailability
    {
        return match ($this) {
            self::InStock => OfferAvailability::InStock,
            self::RoastToOrder => OfferAvailability::MadeToOrder,
            self::OnOrder => OfferAvailability::BackOrder,
            self::OutOfStock => OfferAvailability::OutOfStock,
        };
    }
}
