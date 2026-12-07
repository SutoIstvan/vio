import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { shop } from '@/routes';

const HERO_VIDEO = '/video/shop.mp4';

export function Hero() {
    const { t } = useTrans();
    const localized = useLocalizedRoute();

    return (
        <section
            className="relative flex min-h-screen items-center overflow-hidden"
            style={{ backgroundColor: '#e3e1e2' }}
        >
            {/* Background Video */}
            <div
                className="border-b border-border/50 p-6 py-2"
                style={{ backgroundColor: '#e3e1e2' }}
            >
                <video
                    autoPlay
                    muted
                    loop
                    playsInline
                    style={{
                        position: 'absolute',
                        top: '50%',
                        left: '50%',
                        transform: 'translate(-50%, -50%)',
                        minWidth: '100%',
                        minHeight: '100%',
                        width: 'auto',
                        height: 'auto',
                        objectFit: 'cover',
                    }}
                >
                    <source src={HERO_VIDEO} type="video/mp4" />
                </video>
                {/* Bottom fade gradient */}
                <div className="absolute right-0 bottom-0 left-0 h-[60%] bg-gradient-to-t from-background via-background/50 to-transparent" />
            </div>

            {/* Content */}
            <div className="relative z-10 mr-14 w-full pt-20 lg:mr-0">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <div className="mx-auto w-full text-center lg:mx-0 lg:max-w-xl lg:text-left">
                        <span
                            className="animate-blur-in mb-6 block text-sm tracking-normal text-black uppercase opacity-0"
                            style={{
                                animationDelay: '0.2s',
                                animationFillMode: 'forwards',
                            }}
                        >
                            {t('storefront.home.hero.eyebrow')}
                        </span>
                        <h1 className="mb-6 font-serif text-5xl leading-[1.1] text-balance text-black md:text-6xl lg:text-7xl">
                            <span
                                className="animate-blur-in block font-semibold opacity-0"
                                style={{
                                    animationDelay: '0.4s',
                                    animationFillMode: 'forwards',
                                }}
                            >
                                {t('storefront.home.hero.title_first')}
                            </span>
                            <span
                                className="animate-blur-in block font-semibold opacity-0 xl:text-8xl"
                                style={{
                                    animationDelay: '0.6s',
                                    animationFillMode: 'forwards',
                                }}
                            >
                                {t('storefront.home.hero.title_second')}
                            </span>
                        </h1>
                        <p
                            className="animate-blur-in mx-auto mb-10 max-w-md text-lg leading-relaxed text-black opacity-0 lg:mx-0"
                            style={{
                                animationDelay: '0.8s',
                                animationFillMode: 'forwards',
                            }}
                        >
                            {t('storefront.home.hero.text')}
                        </p>
                        <div
                            className="animate-blur-in flex flex-col justify-center gap-4 opacity-0 sm:flex-row lg:justify-start"
                            style={{
                                animationDelay: '1s',
                                animationFillMode: 'forwards',
                            }}
                        >
                            <Link
                                href={localized(shop())}
                                className="group vio-transition vio-shadow inline-flex items-center justify-center gap-3 rounded-full bg-primary px-8 py-4 text-sm tracking-wide text-primary-foreground hover:bg-primary/90"
                            >
                                {t('storefront.home.hero.cta')}
                                <ArrowRight className="vio-transition h-4 w-4 group-hover:translate-x-1" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            {/* Scroll indicator */}
            <div className="absolute bottom-8 left-1/2 flex -translate-x-1/2 flex-col items-center gap-2 text-black">
                <span className="text-xs font-bold tracking-widest uppercase">
                    {t('storefront.home.hero.scroll')}
                </span>
                <div className="relative h-12 w-px overflow-hidden bg-foreground/20">
                    <div className="absolute top-0 left-0 h-1/2 w-full animate-pulse bg-foreground/60" />
                </div>
            </div>
        </section>
    );
}
