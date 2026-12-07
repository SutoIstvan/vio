import { Link, usePage } from '@inertiajs/react';
import { Fragment } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { dismissLocaleHint, LOCALE_LABELS, LOCALES } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const NATIVE_NAMES = { uk: 'Українська', ru: 'Русский' } as const;

/**
 * "UA / RU" — text only, never flags. Each link leads to the same page in
 * the other language (or to its home page when there is no translation).
 */
export function LocaleSwitcher({ className }: { className?: string }) {
    const { localeUrls } = usePage().props;
    const { t, locale } = useTrans();

    return (
        <nav
            aria-label={t('storefront.language.switcher')}
            className={cn(
                'flex items-center gap-1.5 text-xs tracking-wider',
                className,
            )}
        >
            {LOCALES.map((code, index) => (
                <Fragment key={code}>
                    {index > 0 && (
                        <span aria-hidden="true" className="text-foreground/30">
                            /
                        </span>
                    )}
                    {code === locale ? (
                        <span
                            aria-current="true"
                            className="font-semibold text-foreground"
                        >
                            {LOCALE_LABELS[code]}
                        </span>
                    ) : (
                        <Link
                            href={localeUrls[code]}
                            hrefLang={code}
                            lang={code}
                            aria-label={NATIVE_NAMES[code]}
                            onClick={dismissLocaleHint}
                            className="vio-transition text-foreground/60 hover:text-foreground"
                        >
                            {LOCALE_LABELS[code]}
                        </Link>
                    )}
                </Fragment>
            ))}
        </nav>
    );
}
