import { Head } from '@inertiajs/react';
import { CTABanner } from '@/components/storefront/cta-banner';
import { FeatureSection } from '@/components/storefront/feature-section';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { Hero } from '@/components/storefront/hero';
import { Newsletter } from '@/components/storefront/newsletter';
import { ProductGrid } from '@/components/storefront/product-grid';
import { Testimonials } from '@/components/storefront/testimonials';
import { TrustBadges } from '@/components/storefront/trust-badges';

export default function Home() {
    return (
        <>
            <Head title="Natural Skincare" />
            <main>
                <Header />
                <Hero />
                <TrustBadges />
                <ProductGrid />
                <FeatureSection />
                <Testimonials />
                <CTABanner />
                <Newsletter />
                <Footer />
            </main>
        </>
    );
}
