import { CategoryTiles } from '@/components/storefront/category-tiles';
import type { CategoryTile } from '@/components/storefront/category-tiles';
import { CTABanner } from '@/components/storefront/cta-banner';
import { FeatureSection } from '@/components/storefront/feature-section';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { Hero } from '@/components/storefront/hero';
import { Newsletter } from '@/components/storefront/newsletter';
import { ProductGrid } from '@/components/storefront/product-grid';
import { Testimonials } from '@/components/storefront/testimonials';
import { TrustBadges } from '@/components/storefront/trust-badges';
import type { ProductCardData } from '@/types';

type HomeProps = {
    featured: ProductCardData[];
    categories: CategoryTile[];
};

export default function Home({ featured, categories }: HomeProps) {
    return (
        <>
            <main>
                <Header />
                <Hero />
                <TrustBadges />
                <ProductGrid products={featured} />
                <CategoryTiles categories={categories} />
                <FeatureSection />
                <Testimonials />
                <CTABanner />
                <Newsletter />
                <Footer />
            </main>
        </>
    );
}
