<?php

namespace App\Support;

use App\Enums\Locale;
use Illuminate\Support\Arr;
use Illuminate\Translation\Translator;

/**
 * Builds the flat dictionary of UI strings sent to the React frontend.
 *
 * Only the groups listed here are shipped to the browser, so the payload
 * stays small and server-only strings (console, mail, etc.) never leak.
 */
class FrontendTranslations
{
    /**
     * Translation groups (files in lang/{locale}/) exposed to the frontend.
     *
     * @var list<string>
     */
    public const array GROUPS = ['storefront'];

    public function __construct(private Translator $translator) {}

    /**
     * @return array<string, string> Keys like "storefront.cart.title".
     */
    public function for(Locale $locale): array
    {
        $dictionary = [];

        foreach (self::GROUPS as $group) {
            $lines = $this->translator->get($group, [], $locale->value, false);

            if (is_array($lines)) {
                $dictionary += Arr::dot([$group => $lines]);
            }
        }

        /** @var array<string, string> */
        return array_filter($dictionary, is_string(...));
    }
}
