<?php

namespace App\Enums;

/**
 * The Nova Poshta pickup points a buyer can choose.
 */
enum NpWarehouseType: string
{
    case Branch = 'branch';
    case Postomat = 'postomat';

    /**
     * From the directory's CategoryOfWarehouse; null for points that don't
     * hand out parcels to buyers (drop-off points, fulfilment warehouses).
     */
    public static function fromCategory(string $category): ?self
    {
        return match ($category) {
            'Branch', 'Store' => self::Branch,
            'Postomat' => self::Postomat,
            default => null,
        };
    }
}
