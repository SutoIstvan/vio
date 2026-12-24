<?php

namespace App\Support\Chat;

/**
 * Takes phones, emails and card numbers out of chat messages: the
 * assistant doesn't need them, so they are neither sent to the model nor
 * stored.
 */
class PersonalData
{
    /**
     * @var array<string, string>
     */
    protected const array PATTERNS = [
        '/[\p{L}\p{N}._%+-]+@[\p{L}\p{N}-]+(?:\.[\p{L}\p{N}-]+)+/u' => '[email]',
        // 13–19 digits, in groups or not.
        '/(?<!\d)\d(?:[ -]?\d){12,18}(?!\d)/' => '[card]',
        // 067 123 45 67, +38 (067) 123-45-67, 380 67 123 45 67
        '/(?<!\d)(?:\+?3?8[ -]*)?\(?0[ (-]*\d{2}[ )-]*\d{3}[ -]*\d{2}[ -]*\d{2}(?!\d)/' => '[phone]',
    ];

    public static function mask(string $text): string
    {
        return (string) preg_replace(array_keys(self::PATTERNS), array_values(self::PATTERNS), $text);
    }
}
