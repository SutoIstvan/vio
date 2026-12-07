<?php

namespace App\Support;

/**
 * Server-side twin of formatMoney() in resources/js/lib/format.ts, for
 * meta descriptions and other text rendered on the server.
 */
class Money
{
    /**
     * Integer kopecks to "1 250 ₴" (non-breaking spaces), "1 250,50 ₴".
     */
    public static function format(int $kopecks): string
    {
        $absolute = abs($kopecks);
        $hryvnias = intdiv($absolute, 100);
        $rest = $absolute % 100;

        $amount = number_format($hryvnias, 0, '', "\u{00A0}");

        if ($rest !== 0) {
            $amount .= ','.str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
        }

        return ($kopecks < 0 ? '−' : '').$amount."\u{00A0}₴";
    }
}
