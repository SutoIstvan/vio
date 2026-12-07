<?php

namespace App\Support\Search;

use Illuminate\Support\Str;

/**
 * Normalized text both the stored search text (products.search_text) and
 * the visitor's query go through, so they compare in any database: the
 * column is matched with LIKE, which is case-sensitive for Cyrillic in
 * SQLite and PostgreSQL.
 */
class SearchText
{
    /**
     * Lowercase, "ё" → "е", apostrophes dropped ("кур'єр" → "курєр"),
     * everything except letters and digits turned into single spaces.
     */
    public static function normalize(string $text): string
    {
        $text = Str::lower($text);
        $text = str_replace(['ё', "'", '’', 'ʼ', '`'], ['е', '', '', '', ''], $text);
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim($text);
    }

    /**
     * Join strings and nested arrays of strings (translations, SKUs, …)
     * into one normalized line with each word once.
     *
     * @param  array<mixed>  $parts
     */
    public static function build(array $parts): string
    {
        $words = [];

        array_walk_recursive($parts, function (mixed $part) use (&$words): void {
            if (is_string($part) || is_int($part)) {
                foreach (explode(' ', self::normalize((string) $part)) as $word) {
                    if ($word !== '') {
                        $words[$word] = true;
                    }
                }
            }
        });

        return implode(' ', array_keys($words));
    }
}
