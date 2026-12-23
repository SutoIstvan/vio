<?php

namespace App\Support\Orders;

/**
 * How long goods on order take to come from the supplier and be sent:
 * "3–6 days" (config/shop.php).
 */
final class BackorderTime
{
    public static function minDays(): int
    {
        return (int) config('shop.backorder.min_days');
    }

    public static function maxDays(): int
    {
        return max(self::minDays(), (int) config('shop.backorder.max_days'));
    }

    /**
     * @return array{min: int, max: int}
     */
    public static function days(): array
    {
        return ['min' => self::minDays(), 'max' => self::maxDays()];
    }
}
