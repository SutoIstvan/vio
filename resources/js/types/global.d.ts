import type { Auth } from '@/types/auth';
import type { Navigation } from '@/types/catalog';
import type { Dictionary, Locale } from '@/types/i18n';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: Locale;
            translations: Dictionary;
            /** The current page in each language (or that language's home page). */
            localeUrls: Record<Locale, string>;
            /** Header and footer links in the current language. */
            navigation: Navigation;
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
