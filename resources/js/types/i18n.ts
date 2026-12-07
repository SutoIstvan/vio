/** Storefront languages; mirrors App\Enums\Locale. */
export type Locale = 'uk' | 'ru';

/** Flat UI dictionary: "storefront.cart.title" => "Кошик". */
export type Dictionary = Record<string, string>;

export type Replacements = Record<string, string | number>;
