import { Link } from '@inertiajs/react';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { home, shop } from '@/routes';

/**
 * 404 and other error pages, in the shop layout and the language of the URL
 * (rendered by Inertia::handleExceptionsUsing in bootstrap/app.php).
 */
export default function ErrorPage({ status }: { status: number }) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();

    return (
        <>
            <Header />

            <main className="flex min-h-[70vh] items-center pt-28 pb-24">
                <div className="mx-auto max-w-xl px-6 text-center">
                    <span className="mb-4 block font-serif text-7xl text-primary/80 md:text-8xl">
                        {status}
                    </span>
                    <h1 className="mb-4 font-serif text-3xl text-balance text-foreground md:text-4xl">
                        {t(`storefront.errors.${status}.title`)}
                    </h1>
                    <p className="mb-10 text-lg text-muted-foreground">
                        {t(`storefront.errors.${status}.description`)}
                    </p>
                    <div className="flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <Link
                            href={localized(home())}
                            className="vio-transition vio-shadow rounded-full bg-primary px-8 py-3.5 text-sm tracking-wide text-primary-foreground hover:bg-primary/90"
                        >
                            {t('storefront.errors.back_home')}
                        </Link>
                        <Link
                            href={localized(shop())}
                            className="vio-transition rounded-full border border-border px-8 py-3.5 text-sm tracking-wide text-foreground hover:bg-muted"
                        >
                            {t('storefront.errors.to_catalog')}
                        </Link>
                    </div>
                </div>
            </main>

            <Footer />
        </>
    );
}
