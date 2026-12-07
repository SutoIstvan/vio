import { useInView } from '@/hooks/use-in-view';
import { blurIn } from './blur-in';

type Testimonial = {
    id: number;
    name: string;
    location: string;
    rating: number;
    text: string;
    product: string;
};

const testimonials: Testimonial[] = [
    {
        id: 1,
        name: 'Sarah M.',
        location: 'New York',
        rating: 5,
        text: 'My skin has never felt so soft and nourished. The Radiance Serum is now a permanent part of my morning routine.',
        product: 'Radiance Serum',
    },
    {
        id: 2,
        name: 'Emma L.',
        location: 'Los Angeles',
        rating: 5,
        text: 'Finally, skincare that actually feels natural. No more harsh chemicals. My sensitive skin loves Vio products.',
        product: 'Gentle Cleanser',
    },
    {
        id: 3,
        name: 'Jessica R.',
        location: 'Chicago',
        rating: 5,
        text: 'The Hydra Cream is absolutely divine. It absorbs beautifully and keeps my skin hydrated all day long.',
        product: 'Hydra Cream',
    },
    {
        id: 4,
        name: 'Maria K.',
        location: 'Miami',
        rating: 5,
        text: "I've tried countless serums but nothing compares to the glow I get from Vio. Absolutely transformative.",
        product: 'Glow Serum',
    },
    {
        id: 5,
        name: 'Sophie T.',
        location: 'Seattle',
        rating: 5,
        text: "The packaging is beautiful and sustainable. I feel good knowing I'm choosing eco-friendly skincare.",
        product: 'Night Cream',
    },
    {
        id: 6,
        name: 'Anna P.',
        location: 'Boston',
        rating: 5,
        text: 'My acne-prone skin has cleared up since switching to Vio. Natural ingredients really make a difference.',
        product: 'Gentle Cleanser',
    },
    {
        id: 7,
        name: 'Claire B.',
        location: 'Austin',
        rating: 5,
        text: 'The texture of the Renewal Oil is perfection. It absorbs quickly and leaves my skin glowing.',
        product: 'Renewal Oil',
    },
    {
        id: 8,
        name: 'Lily W.',
        location: 'Portland',
        rating: 5,
        text: 'I love that Vio is cruelty-free and vegan. Great products that align with my values.',
        product: 'Hydra Cream',
    },
    {
        id: 9,
        name: 'Rachel D.',
        location: 'Denver',
        rating: 5,
        text: 'The scent is so subtle and natural. No overpowering fragrances, just pure botanical goodness.',
        product: 'Radiance Serum',
    },
];

const column1 = [testimonials[0], testimonials[3], testimonials[6]];
const column2 = [testimonials[1], testimonials[4], testimonials[7]];
const column3 = [testimonials[2], testimonials[5], testimonials[8]];

function TestimonialCard({ testimonial }: { testimonial: Testimonial }) {
    return (
        <div className="vio-shadow mb-4 flex-shrink-0 rounded-3xl bg-white p-6">
            {/* Quote */}
            <p className="mb-4 font-serif text-xl leading-relaxed font-medium tracking-wide text-pretty text-foreground/80">
                &ldquo;{testimonial.text}&rdquo;
            </p>

            {/* Author */}
            <div className="flex items-start justify-between gap-2">
                <div>
                    <p className="text-sm font-bold text-foreground">
                        {testimonial.name}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {testimonial.location}
                    </p>
                </div>
                <span className="rounded-full bg-primary/5 px-2 py-1 text-xs tracking-wide whitespace-nowrap text-primary/70">
                    {testimonial.product}
                </span>
            </div>
        </div>
    );
}

/** Renders the list twice so a -50% translate loops seamlessly. */
function MarqueeColumn({
    items,
    direction,
    keyPrefix,
}: {
    items: Testimonial[];
    direction: 'up' | 'down';
    keyPrefix: string;
}) {
    return (
        <div className="relative h-full overflow-hidden">
            <div
                className={
                    direction === 'up'
                        ? 'animate-scroll-up'
                        : 'animate-scroll-down'
                }
            >
                {[...items, ...items].map((testimonial, index) => (
                    <TestimonialCard
                        key={`${keyPrefix}-${testimonial.id}-${index}`}
                        testimonial={testimonial}
                    />
                ))}
            </div>
        </div>
    );
}

export function Testimonials() {
    const [headerRef, headerVisible] = useInView();

    return (
        <section className="overflow-hidden bg-background pt-12 pb-24">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                {/* Header */}
                <div ref={headerRef} className="mb-16 text-center">
                    <span
                        {...blurIn(
                            headerVisible,
                            '0.2s',
                            'mb-4 block text-sm tracking-[0.3em] text-primary uppercase',
                        )}
                    >
                        Kind Words
                    </span>
                    <h2
                        {...blurIn(
                            headerVisible,
                            '0.4s',
                            'font-serif text-4xl leading-tight text-balance text-foreground md:text-7xl',
                        )}
                    >
                        Loved by thousands
                    </h2>
                </div>

                {/* Scrolling Testimonials */}
                <div className="relative">
                    {/* Gradient Overlays */}
                    <div className="pointer-events-none absolute top-0 right-0 left-0 z-10 h-32 bg-gradient-to-b from-background to-transparent" />
                    <div className="pointer-events-none absolute right-0 bottom-0 left-0 z-10 h-32 bg-gradient-to-t from-background to-transparent" />

                    {/* Mobile - Single Column */}
                    <div className="h-[600px] md:hidden">
                        <MarqueeColumn
                            items={testimonials}
                            direction="down"
                            keyPrefix="mobile"
                        />
                    </div>

                    {/* Desktop - Three Columns */}
                    <div className="hidden h-[600px] gap-4 md:grid md:grid-cols-3">
                        <MarqueeColumn
                            items={column1}
                            direction="down"
                            keyPrefix="col1"
                        />
                        <MarqueeColumn
                            items={column2}
                            direction="up"
                            keyPrefix="col2"
                        />
                        <MarqueeColumn
                            items={column3}
                            direction="down"
                            keyPrefix="col3"
                        />
                    </div>
                </div>
            </div>
        </section>
    );
}
