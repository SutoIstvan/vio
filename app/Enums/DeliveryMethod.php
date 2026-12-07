<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Nova Poshta delivery options.
 */
enum DeliveryMethod: string implements HasLabel
{
    case Warehouse = 'np_warehouse';
    case Postomat = 'np_postomat';
    case Courier = 'np_courier';

    /**
     * Delivered to a branch or parcel locker (not to a street address).
     */
    public function toPickupPoint(): bool
    {
        return $this !== self::Courier;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Warehouse => 'НП: відділення',
            self::Postomat => 'НП: поштомат',
            self::Courier => 'НП: кур\'єр',
        };
    }
}
