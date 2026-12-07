import { Link, usePage } from '@inertiajs/react';
import { Menu, Search, ShoppingBag, User, X } from 'lucide-react';
import { useState } from 'react';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { dashboard, home, login, shop } from '@/routes';
import { useCart } from './cart-context';
import { CartDrawer } from './cart-drawer';
import { LocaleSwitcher } from './locale-switcher';
import { SearchDialog } from './search-dialog';

const navLinkClass =
    'vio-transition text-sm tracking-wide text-foreground/70 hover:text-foreground';

export function Header() {
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const [isSearchOpen, setIsSearchOpen] = useState(false);
    const { setIsOpen, cart } = useCart();
    const { auth, navigation } = usePage().props;
    const { t } = useTrans();
    const localized = useLocalizedRoute();
    const accountHref = auth.user ? dashboard() : login();

    return (
        <header className="fixed top-0 right-0 left-0 z-50 px-4 pt-4">
            <nav
                className="animate-scale-fade-in mx-auto my-0 max-w-7xl rounded-lg border border-[rgba(255,255,255,0.32)] bg-[rgba(255,255,255,0.4)] px-6 py-0 backdrop-blur-md lg:px-8"
                style={{ boxShadow: 'rgba(0, 0, 0, 0.1) 0px 10px 50px' }}
            >
                <div className="flex h-[68px] items-center justify-between">
                    {/* Mobile menu button */}
                    <button
                        type="button"
                        className="vio-transition p-2 text-foreground/80 hover:text-foreground lg:hidden"
                        onClick={() => setIsMenuOpen(!isMenuOpen)}
                        aria-label={t('storefront.header.menu')}
                        aria-expanded={isMenuOpen}
                    >
                        {isMenuOpen ? (
                            <X className="h-5 w-5" />
                        ) : (
                            <Menu className="h-5 w-5" />
                        )}
                    </button>

                    {/* Desktop Navigation - Left */}
                    <div className="hidden items-center gap-8 lg:flex">
                        <Link href={localized(shop())} className={navLinkClass}>
                            {t('storefront.nav.catalog')}
                        </Link>
                        <Link href={localized(home())} className={navLinkClass}>
                            {t('storefront.nav.about')}
                        </Link>
                        <Link href={localized(home())} className={navLinkClass}>
                            {t('storefront.nav.brewing')}
                        </Link>
                    </div>

                    {/* Logo — not an <h1>: every page has its own H1 for SEO */}
                    <Link
                        href={localized(home())}
                        className="absolute left-1/2 -translate-x-1/2"
                        aria-label={t('storefront.header.home')}
                    >
                        <span className="font-serif text-3xl tracking-wider text-foreground">
                            Vio
                        </span>
                    </Link>

                    {/* Right Actions */}
                    <div className="flex items-center gap-4">
                        <LocaleSwitcher className="hidden px-2 sm:flex" />
                        <button
                            type="button"
                            onClick={() => setIsSearchOpen(true)}
                            className="vio-transition p-2 text-foreground/70 hover:text-foreground"
                            aria-label={t('storefront.header.search')}
                        >
                            <Search className="h-5 w-5" />
                        </button>
                        <Link
                            href={accountHref}
                            className="vio-transition hidden p-2 text-foreground/70 hover:text-foreground sm:block"
                            aria-label={t('storefront.header.account')}
                        >
                            <User className="h-5 w-5" />
                        </Link>
                        <button
                            type="button"
                            onClick={() => setIsOpen(true)}
                            className="vio-transition relative p-2 text-foreground/70 hover:text-foreground"
                            aria-label={t('storefront.header.cart')}
                        >
                            <ShoppingBag className="h-5 w-5" />
                            {cart.count > 0 && (
                                <span className="absolute -top-0 -right-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] text-primary-foreground">
                                    {cart.count}
                                </span>
                            )}
                        </button>
                    </div>
                </div>

                <CartDrawer />
                <SearchDialog
                    open={isSearchOpen}
                    onOpenChange={setIsSearchOpen}
                />

                {/* Mobile Navigation */}
                <div
                    className={`vio-transition overflow-hidden lg:hidden ${
                        isMenuOpen ? 'max-h-[32rem] pb-6' : 'max-h-0'
                    }`}
                >
                    <div className="flex flex-col gap-4 border-t border-border/50 pt-4">
                        <Link href={localized(shop())} className={navLinkClass}>
                            {t('storefront.nav.catalog')}
                        </Link>
                        {navigation.categories.length > 0 && (
                            <ul className="-mt-1 flex flex-col gap-3 border-l border-border/60 pl-4">
                                {navigation.categories.map((category) => (
                                    <li key={category.href}>
                                        <Link
                                            href={category.href}
                                            className={navLinkClass}
                                        >
                                            {category.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Link href={localized(home())} className={navLinkClass}>
                            {t('storefront.nav.about')}
                        </Link>
                        <Link href={localized(home())} className={navLinkClass}>
                            {t('storefront.nav.brewing')}
                        </Link>
                        <Link href={accountHref} className={navLinkClass}>
                            {t('storefront.nav.account')}
                        </Link>
                        <LocaleSwitcher className="text-sm sm:hidden" />
                    </div>
                </div>
            </nav>
        </header>
    );
}
