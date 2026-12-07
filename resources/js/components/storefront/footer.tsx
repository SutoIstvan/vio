import { Link, usePage } from '@inertiajs/react';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { shop } from '@/routes';
import type { Link as NavigationLink } from '@/types';

export function Footer() {
    const { t } = useTrans();
    const localized = useLocalizedRoute();
    const { navigation } = usePage().props;

    const columns: { title: string; links: NavigationLink[] }[] = [
        {
            title: t('storefront.footer.catalog'),
            links: [
                {
                    label: t('storefront.footer.all_products'),
                    href: localized(shop()),
                },
                ...navigation.categories,
            ],
        },
        { title: t('storefront.footer.customers'), links: navigation.pages },
    ];

    return (
        <footer className="relative overflow-hidden bg-card pt-20 pb-10">
            {/* Giant Background Text */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute bottom-0 left-1/2 z-0 -translate-x-1/2 select-none"
            >
                <span className="font-serif text-[200px] leading-none font-bold whitespace-nowrap text-white/20 md:text-[400px]">
                    Vio
                </span>
            </div>

            <div className="relative z-10 mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mb-16 grid grid-cols-2 gap-10 md:grid-cols-4">
                    <div className="col-span-2">
                        <p className="mb-4 font-serif text-3xl text-foreground">
                            Vio
                        </p>
                        <p className="max-w-sm text-sm leading-relaxed text-muted-foreground">
                            {t('storefront.footer.about')}
                        </p>
                    </div>

                    {columns
                        .filter((column) => column.links.length > 0)
                        .map((column) => (
                            <nav key={column.title} aria-label={column.title}>
                                <p className="mb-4 font-medium text-foreground">
                                    {column.title}
                                </p>
                                <ul className="space-y-3">
                                    {column.links.map((link) => (
                                        <li key={link.href}>
                                            <Link
                                                href={link.href}
                                                className="vio-transition text-sm text-muted-foreground hover:text-foreground"
                                            >
                                                {link.label}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </nav>
                        ))}
                </div>

                <div className="border-t border-border/50 pt-10">
                    <p className="text-center text-sm text-muted-foreground md:text-left">
                        © {new Date().getFullYear()} Vio.{' '}
                        {t('storefront.footer.rights')}
                    </p>
                </div>
            </div>
        </footer>
    );
}
