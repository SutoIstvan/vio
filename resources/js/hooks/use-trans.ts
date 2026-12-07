import { usePage } from '@inertiajs/react';
import { translate, translateChoice } from '@/lib/i18n';
import type { Locale, Replacements } from '@/types';

export type UseTransReturn = {
    /** __('storefront.cart.title') */
    t: (key: string, replacements?: Replacements) => string;
    /** trans_choice('storefront.cart.items_count', 3) → "3 товари" */
    tc: (key: string, count: number, replacements?: Replacements) => string;
    locale: Locale;
};

/**
 * UI translations for the current page language. The dictionary comes from
 * the shared `translations` prop (lang/{locale}/storefront.php).
 */
export function useTrans(): UseTransReturn {
    const { locale, translations } = usePage().props;

    return {
        t: (key, replacements) => translate(translations, key, replacements),
        tc: (key, count, replacements) =>
            translateChoice(translations, locale, key, count, replacements),
        locale,
    };
}
