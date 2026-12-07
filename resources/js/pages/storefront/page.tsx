import { Breadcrumbs } from '@/components/storefront/breadcrumbs';
import type { Crumb } from '@/components/storefront/breadcrumbs';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';

type ContentPageProps = {
    page: {
        title: string;
        /** HTML sanitized on the server (Filament RichContentRenderer). */
        body: string;
    };
    breadcrumbs: Crumb[];
};

/** A content page from the admin panel: "Про нас", "Доставка і оплата", … */
export default function ContentPage({ page, breadcrumbs }: ContentPageProps) {
    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <article className="mx-auto max-w-3xl px-6 lg:px-8">
                    <Breadcrumbs items={breadcrumbs} />

                    <h1 className="mt-8 mb-10 font-serif text-4xl text-balance text-foreground md:text-5xl">
                        {page.title}
                    </h1>

                    <div
                        className="vio-prose"
                        dangerouslySetInnerHTML={{ __html: page.body }}
                    />
                </article>
            </main>

            <Footer />
        </>
    );
}
