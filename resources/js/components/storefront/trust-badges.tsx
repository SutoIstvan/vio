import { ClipboardList, CreditCard, ShoppingBasket, Truck } from 'lucide-react';
import { useInView } from '@/hooks/use-in-view';
import { useTrans } from '@/hooks/use-trans';

const badges = [
    { key: 'assortment', icon: ShoppingBasket },
    { key: 'delivery', icon: Truck },
    { key: 'payment', icon: CreditCard },
    { key: 'details', icon: ClipboardList },
];

export function TrustBadges() {
    const { t } = useTrans();
    const [sectionRef, isVisible] = useInView();

    return (
        <section className="bg-background py-20">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div
                    ref={sectionRef}
                    className="grid grid-cols-2 gap-6 lg:grid-cols-4"
                >
                    {badges.map((badge, index) => (
                        <div
                            key={badge.key}
                            className={`rounded-xl border-none bg-background p-6 text-center transition-all duration-700 ease-out lg:p-8 ${
                                isVisible
                                    ? 'translate-y-0 opacity-100'
                                    : 'translate-y-8 opacity-0'
                            }`}
                            style={{ transitionDelay: `${index * 150}ms` }}
                        >
                            <badge.icon
                                className="mx-auto mb-4 size-12 text-primary"
                                strokeWidth={1}
                            />
                            <h3 className="mb-2 font-serif text-2xl text-foreground">
                                {t(`storefront.home.badges.${badge.key}.title`)}
                            </h3>
                            <p className="text-sm text-muted-foreground">
                                {t(`storefront.home.badges.${badge.key}.text`)}
                            </p>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}
