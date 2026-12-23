<?php

namespace App\Support\NovaPoshta;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Search over the local Nova Poshta directory. Each row keeps its names in
 * one lower-case `search` column, parts separated by "|": SQLite's LIKE
 * ignores case for Latin letters only, and a Russian query must find a
 * Ukrainian name and vice versa.
 */
final class DirectorySearch
{
    public const string SEPARATOR = '|';

    /**
     * The `search` column value for these names.
     *
     * @param  array<int, string|null>  $names
     */
    public static function text(array $names): string
    {
        $parts = array_filter(array_map(
            fn (?string $name): string => $name === null ? '' : self::normalize($name),
            $names,
        ));

        return self::SEPARATOR.implode(self::SEPARATOR, array_unique($parts)).self::SEPARATOR;
    }

    /**
     * Lower case, one kind of apostrophe, single spaces.
     */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower(str_replace(['’', 'ʼ', '`', '‘'], "'", $text));

        return trim((string) preg_replace('/\s+/u', ' ', str_replace(self::SEPARATOR, ' ', $text)));
    }

    /**
     * Rows containing every typed word; those where a name starts with the
     * first word come first.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function apply(Builder $query, string $text): void
    {
        $words = array_values(array_filter(explode(' ', self::normalize($text))));

        if ($words === []) {
            return;
        }

        foreach ($words as $word) {
            $query->whereRaw("search like ? escape '\\'", ['%'.self::escape($word).'%']);
        }

        $query->orderByRaw(
            "case when search like ? escape '\\' then 0 else 1 end",
            ['%'.self::SEPARATOR.self::escape($words[0]).'%'],
        );
    }

    protected static function escape(string $text): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text);
    }
}
