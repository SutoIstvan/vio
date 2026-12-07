import { Flower2, Globe, Leaf } from 'lucide-react';
import { useInView } from '@/hooks/use-in-view';

const highlights = [
    { icon: Leaf, label: 'No Harsh Chemicals' },
    { icon: Flower2, label: 'Plant-Based Goodness' },
    { icon: Globe, label: 'Ethically Sourced' },
];

export function CTABanner() {
    const [bannerRef, isVisible] = useInView();

    return (
        <section className="bg-background py-24">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div
                    ref={bannerRef}
                    className={`relative flex min-h-[400px] flex-col justify-center overflow-hidden rounded-3xl p-12 transition-all duration-700 ease-out md:p-16 ${
                        isVisible
                            ? 'scale-100 opacity-100'
                            : 'scale-95 opacity-0'
                    }`}
                >
                    {/* Background Image */}
                    <img
                        src="/images/bf965cf4-e728-4e72-ab1b-16b1cd8f1822.png"
                        alt="Natural ingredients"
                        loading="lazy"
                        className="absolute inset-0 h-full w-full object-cover"
                    />

                    <div className="relative z-10 max-w-2xl text-left">
                        <h3 className="mb-4 text-4xl text-white md:text-5xl">
                            100% Natural
                        </h3>
                        <h3 className="mb-8 text-3xl text-white/70 md:text-4xl lg:text-5xl">
                            100% You
                        </h3>

                        <div className="flex flex-col items-start gap-4">
                            {highlights.map((item) => (
                                <div
                                    key={item.label}
                                    className="flex items-center gap-3 text-white/90"
                                >
                                    <item.icon
                                        className="h-5 w-5 flex-shrink-0"
                                        strokeWidth={1}
                                    />
                                    <span className="text-base">
                                        {item.label}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
