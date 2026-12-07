<?php

namespace App\Support\Search;

/**
 * Turns what a visitor typed into the word stems to look for, forgiving the
 * usual mistakes: the wrong keyboard layout ("rfdf" → "кава"), Latin
 * transliteration ("kava v zernah"), the other language ("кофе" finds
 * "кава") and word endings ("зернах" finds "зерна").
 */
class SearchQuery
{
    /**
     * Words that mean the same in a coffee shop, in both languages.
     *
     * @var list<list<string>>
     */
    public const array SYNONYMS = [
        ['кава', 'кофе', 'coffee', 'kava'],
        ['зерно', 'зерна', 'зернах', 'зерновий', 'зерновой', 'beans'],
        ['мелена', 'мелений', 'молотый', 'молотая', 'ground'],
        ['еспресо', 'эспрессо', 'espresso'],
        ['ефіопія', 'эфиопия', 'ethiopia'],
        ['колумбія', 'колумбия', 'colombia'],
        ['кенія', 'кения', 'kenya'],
        ['бразилія', 'бразилия', 'brazil'],
        ['гватемала', 'guatemala'],
        ['турка', 'джезва', 'cezve'],
        ['дріп', 'дрип', 'drip'],
        ['фільтр', 'фильтр', 'filter'],
        ['капсули', 'капсулы', 'capsule', 'nespresso'],
        ['чай', 'tea'],
        ['кофеїн', 'кофеин', 'decaf'],
        // Groceries. "Масло" is both oil and butter in Russian; in
        // Ukrainian oil is "олія".
        ['олія', 'масло', 'oil'],
        ['оливки', 'маслини', 'маслины', 'olives'],
        ['макарони', 'макароны', 'паста', 'pasta'],
        ['спагеті', 'спагетти', 'spaghetti'],
        ['тунець', 'тунец', 'tuna'],
        ['пармезан', 'parmigiano', 'parmesan'],
        ['солодощі', 'сладости', 'цукерки', 'конфеты'],
    ];

    /**
     * Latin keys and the letters they type in the Ukrainian / Russian layout.
     */
    protected const string LATIN_KEYS = "qwertyuiop[]asdfghjkl;'zxcvbnm,.";

    protected const string UKRAINIAN_KEYS = 'йцукенгшщзхїфівапролджєячсмитьбю';

    protected const string RUSSIAN_KEYS = 'йцукенгшщзхъфывапролджэячсмитьбю';

    /**
     * @var array<string, string>
     */
    protected const array UKRAINIAN_TRANSLIT = [
        'shch' => 'щ', 'zh' => 'ж', 'kh' => 'х', 'ts' => 'ц', 'ch' => 'ч', 'sh' => 'ш',
        'yu' => 'ю', 'iu' => 'ю', 'ya' => 'я', 'ia' => 'я', 'ye' => 'є', 'ie' => 'є', 'yi' => 'ї',
        'a' => 'а', 'b' => 'б', 'c' => 'ц', 'd' => 'д', 'e' => 'е', 'f' => 'ф', 'g' => 'г', 'h' => 'г',
        'i' => 'і', 'j' => 'й', 'k' => 'к', 'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п',
        'q' => 'к', 'r' => 'р', 's' => 'с', 't' => 'т', 'u' => 'у', 'v' => 'в', 'w' => 'в', 'x' => 'кс',
        'y' => 'и', 'z' => 'з',
    ];

    /**
     * @var array<string, string>
     */
    protected const array RUSSIAN_TRANSLIT = [
        'shch' => 'щ', 'zh' => 'ж', 'kh' => 'х', 'ts' => 'ц', 'ch' => 'ч', 'sh' => 'ш',
        'yu' => 'ю', 'ya' => 'я', 'yo' => 'е',
        'a' => 'а', 'b' => 'б', 'c' => 'ц', 'd' => 'д', 'e' => 'е', 'f' => 'ф', 'g' => 'г', 'h' => 'х',
        'i' => 'и', 'j' => 'й', 'k' => 'к', 'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п',
        'q' => 'к', 'r' => 'р', 's' => 'с', 't' => 'т', 'u' => 'у', 'v' => 'в', 'w' => 'в', 'x' => 'кс',
        'y' => 'ы', 'z' => 'з',
    ];

    protected const int MAX_WORDS = 6;

    /**
     * The ways to read the query. Each reading is a list of words, and each
     * word a list of interchangeable stems: a product matches a reading when
     * its search text contains one stem of every word.
     *
     * @return list<list<list<string>>>
     */
    public static function readings(string $query): array
    {
        $texts = [$query];

        if (preg_match('/[a-z]/i', $query) === 1 && preg_match('/\p{Cyrillic}/u', $query) !== 1) {
            $lowercase = strtolower($query);

            $texts[] = self::switchLayout($lowercase, self::UKRAINIAN_KEYS);
            $texts[] = self::switchLayout($lowercase, self::RUSSIAN_KEYS);
            $texts[] = self::transliterate($lowercase, self::UKRAINIAN_TRANSLIT);
            $texts[] = self::russianInitialE(self::transliterate($lowercase, self::RUSSIAN_TRANSLIT));
        }

        $readings = [];

        foreach (array_unique($texts) as $text) {
            $words = array_slice(array_values(array_filter(
                explode(' ', SearchText::normalize($text)),
                fn (string $word): bool => mb_strlen($word) >= 2,
            )), 0, self::MAX_WORDS);

            if ($words !== []) {
                $readings[serialize($words)] = array_map(self::stemsOf(...), $words);
            }
        }

        return array_values($readings);
    }

    /**
     * Whether a short text (a category name) matches the query.
     */
    public static function matches(string $text, string $query): bool
    {
        $text = SearchText::normalize($text);

        foreach (self::readings($query) as $words) {
            $matchesEveryWord = true;

            foreach ($words as $stems) {
                $matchesWord = false;

                foreach ($stems as $stem) {
                    $matchesWord = $matchesWord || str_contains($text, $stem);
                }

                $matchesEveryWord = $matchesEveryWord && $matchesWord;
            }

            if ($matchesEveryWord) {
                return true;
            }
        }

        return false;
    }

    /**
     * The word's stem plus the stems of its synonyms.
     *
     * @return list<string>
     */
    public static function stemsOf(string $word): array
    {
        $stem = self::stem($word);
        $stems = [$stem => true];

        foreach (self::SYNONYMS as $group) {
            $groupStems = array_map(fn (string $synonym): string => self::stem($synonym), $group);

            if (in_array($stem, $groupStems, true)) {
                $stems += array_fill_keys($groupStems, true);
            }
        }

        return array_map('strval', array_keys($stems));
    }

    /**
     * A crude stem of a Cyrillic word: the ending is cut, so "ефіопії",
     * "ефіопія" and "ефіопську" meet at "ефіоп". Latin words (SKUs, brand
     * names) and numbers are kept whole.
     */
    public static function stem(string $word): string
    {
        if (preg_match('/^\p{Cyrillic}+$/u', $word) !== 1) {
            return $word;
        }

        $length = mb_strlen($word);

        return match (true) {
            $length >= 6 => mb_substr($word, 0, $length - 2),
            $length >= 4 => mb_substr($word, 0, $length - 1),
            default => $word,
        };
    }

    protected static function switchLayout(string $text, string $layout): string
    {
        $latin = mb_str_split(self::LATIN_KEYS);
        $cyrillic = mb_str_split($layout);

        return strtr($text, array_combine($latin, $cyrillic));
    }

    /**
     * @param  array<string, string>  $alphabet
     */
    protected static function transliterate(string $text, array $alphabet): string
    {
        return strtr($text, $alphabet);
    }

    /**
     * Russian words borrowed from Latin start with "э": "espresso" → "эспрессо".
     */
    protected static function russianInitialE(string $text): string
    {
        return (string) preg_replace('/(^|\s)е/u', '$1э', $text);
    }
}
