import { usePage } from '@inertiajs/react';
import { localizePath } from '@/lib/i18n';
import type { RouteDefinition } from '@/wayfinder';

/**
 * Turns a Wayfinder route of the Ukrainian (default) storefront into the
 * same route in the current page language:
 *
 *     const localized = useLocalizedRoute();
 *     <Link href={localized(shop())}>  // "/shop" or "/ru/shop"
 */
export function useLocalizedRoute(): (
    route: RouteDefinition<'get'> | string,
) => string {
    const { locale } = usePage().props;

    return (route) =>
        localizePath(typeof route === 'string' ? route : route.url, locale);
}
