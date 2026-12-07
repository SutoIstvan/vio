import { Link } from '@inertiajs/react';
import { Facebook, Instagram, Twitter } from 'lucide-react';
import { home, shop } from '@/routes';

const footerLinks = {
    shop: [
        { name: 'All Products', href: shop.url() },
        {
            name: 'Serums',
            href: shop.url({ query: { category: 'serums' } }),
        },
        {
            name: 'Moisturizers',
            href: shop.url({ query: { category: 'moisturizers' } }),
        },
        {
            name: 'Cleansers',
            href: shop.url({ query: { category: 'cleansers' } }),
        },
        { name: 'Gift Sets', href: shop.url() },
    ],
    about: [
        { name: 'Our Story', href: home.url() },
        { name: 'Ingredients', href: home.url() },
        { name: 'Sustainability', href: home.url() },
        { name: 'Press', href: home.url() },
    ],
    support: [
        { name: 'Contact Us', href: home.url() },
        { name: 'FAQ', href: home.url() },
        { name: 'Shipping', href: home.url() },
        { name: 'Returns', href: home.url() },
    ],
};

const footerColumns = [
    { title: 'Shop', links: footerLinks.shop },
    { title: 'About', links: footerLinks.about },
    { title: 'Support', links: footerLinks.support },
];

const socialLinks = [
    { label: 'Instagram', icon: Instagram, href: 'https://x.com/Kerroudjm' },
    { label: 'Facebook', icon: Facebook, href: 'https://x.com/Kerroudjm' },
    { label: 'Twitter', icon: Twitter, href: 'https://x.com/Kerroudjm' },
];

export function Footer() {
    return (
        <footer className="relative overflow-hidden bg-card pt-20 pb-10">
            {/* Giant Background Text */}
            <div className="pointer-events-none absolute bottom-0 left-1/2 z-0 -translate-x-1/2 select-none">
                <span className="font-serif text-[200px] leading-none font-bold whitespace-nowrap text-white/20 md:text-[400px]">
                    Vio
                </span>
            </div>

            <div className="relative z-10 mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mb-16 grid grid-cols-2 gap-10 md:grid-cols-4">
                    {/* Brand */}
                    <div className="col-span-2 md:col-span-1">
                        <h2 className="mb-4 font-serif text-3xl text-foreground">
                            Vio
                        </h2>
                        <p className="mb-6 text-sm leading-relaxed text-muted-foreground">
                            Natural skincare for those who believe beauty should
                            feel as good as it looks.
                        </p>
                        <div className="flex gap-4">
                            {socialLinks.map((social) => (
                                <a
                                    key={social.label}
                                    href={social.href}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="vio-transition vio-shadow flex h-10 w-10 items-center justify-center rounded-full bg-background text-foreground/60 hover:text-foreground"
                                    aria-label={social.label}
                                >
                                    <social.icon className="h-4 w-4" />
                                </a>
                            ))}
                        </div>
                    </div>

                    {footerColumns.map((column) => (
                        <div key={column.title}>
                            <h3 className="mb-4 font-medium text-foreground">
                                {column.title}
                            </h3>
                            <ul className="space-y-3">
                                {column.links.map((link) => (
                                    <li key={link.name}>
                                        <Link
                                            href={link.href}
                                            className="vio-transition text-sm text-muted-foreground hover:text-foreground"
                                        >
                                            {link.name}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>

                {/* Bottom Bar */}
                <div className="border-t border-border/50 pt-10">
                    <div className="flex flex-col items-center justify-between gap-4 md:flex-row">
                        <p className="text-sm text-muted-foreground">
                            © {new Date().getFullYear()} Vio. All rights
                            reserved.
                        </p>
                        <div className="flex gap-6">
                            <Link
                                href={home()}
                                className="vio-transition text-sm text-muted-foreground hover:text-foreground"
                            >
                                Privacy Policy
                            </Link>
                            <Link
                                href={home()}
                                className="vio-transition text-sm text-muted-foreground hover:text-foreground"
                            >
                                Terms of Service
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    );
}
