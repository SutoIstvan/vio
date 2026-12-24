import { Link, usePage } from '@inertiajs/react';
import { useState, useSyncExternalStore } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { dismissLocaleHint, suggestedLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const subscribe = () => () => {};

/**
 * "Перейти на русскую версию сайта?" for visitors whose browser prefers the
 * other language. Never redirects: the visitor decides, and the choice is
 * remembered for a year.
 *
 * It renders only in the browser after hydration, so the server HTML is the
 * same for every visitor (and for Googlebot) and hydration never mismatches.
 */
export function LocaleHint() {
    const { component, props } = usePage();
    const { localeUrls } = props;
    const { t, locale } = useTrans();
    const [isDismissed, setIsDismissed] = useState(false);
    const suggested = useSyncExternalStore(
        subscribe,
        () => suggestedLocale(locale),
        () => null,
    );

    if (suggested === null || isDismissed) {
        return null;
    }

    const dismiss = () => {
        dismissLocaleHint();
        setIsDismissed(true);
    };

    return (
        <aside
            aria-label={t('storefront.language.hint.label')}
            className={cn(
                // On phones above the chat button.
                'animate-scale-fade-in vio-shadow fixed inset-x-4 bottom-22 z-50 mx-auto max-w-sm rounded-lg border border-border bg-popover p-5 sm:right-auto sm:bottom-6 sm:left-6 sm:mx-0',
                // Product pages have a buy bar below the button.
                component === 'storefront/product' &&
                    'max-lg:bottom-24 max-sm:bottom-42',
            )}
        >
            <p lang={suggested} className="font-serif text-lg text-foreground">
                {t('storefront.language.hint.question')}
            </p>
            <div className="mt-4 flex flex-wrap items-center gap-3">
                <Link
                    href={localeUrls[suggested]}
                    hrefLang={suggested}
                    lang={suggested}
                    onClick={dismiss}
                    className="vio-transition rounded-full bg-primary px-6 py-2.5 text-sm text-primary-foreground hover:bg-primary/90"
                >
                    {t('storefront.language.hint.switch')}
                </Link>
                <button
                    type="button"
                    onClick={dismiss}
                    className="vio-transition rounded-full border border-border px-6 py-2.5 text-sm text-foreground hover:bg-muted"
                >
                    {t('storefront.language.hint.stay')}
                </button>
            </div>
        </aside>
    );
}
