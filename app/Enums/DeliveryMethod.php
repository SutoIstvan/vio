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

    /**
     * The kind of pickup point this method delivers to; null for the courier.
     */
    public function warehouseType(): ?NpWarehouseType
    {
        return match ($this) {
            self::Warehouse => NpWarehouseType::Branch,
            self::Postomat => NpWarehouseType::Postomat,
            self::Courier => null,
        };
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
