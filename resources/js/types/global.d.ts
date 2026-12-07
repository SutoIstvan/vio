import type { Auth } from '@/types/auth';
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
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
