<?php

namespace App\Support;

/**
 * Ukrainian phone numbers: stored in E.164 (+380671234567), shown as
 * "+38 (067) 123-45-67" (like formatPhone() in resources/js/lib/format.ts).
 */
class Phone
{
    /**
     * "067 123 45 67", "+38 (067) 123-45-67", "380671234567" → "+380671234567";
     * null when it is not a Ukrainian mobile or landline number.
     */
    public static function normalize(string $input): ?string
    {
        $digits = (string) preg_replace('/\D/', '', $input);

        $national = match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '380') => substr($digits, 3),
            strlen($digits) === 11 && str_starts_with($digits, '80') => substr($digits, 2),
            strlen($digits) === 10 && str_starts_with($digits, '0') => substr($digits, 1),
            strlen($digits) === 9 => $digits,
            default => null,
        };

        return $national === null || str_starts_with($national, '0') ? null : "+380{$national}";
    }

    public static function format(string $phone): string
    {
        return preg_match('/^\+380(\d{2})(\d{3})(\d{2})(\d{2})$/', $phone, $match) === 1
            ? "+38 (0{$match[1]}) {$match[2]}-{$match[3]}-{$match[4]}"
            : $phone;
    }
}
