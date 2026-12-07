import { ArrowRight, Check } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';

export function Newsletter() {
    const [email, setEmail] = useState('');
    const [isSubscribed, setIsSubscribed] = useState(false);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        if (email) {
            setIsSubscribed(true);
            setEmail('');
        }
    };

    return (
        <section className="bg-primary py-24">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mx-auto max-w-2xl text-center">
                    <h2 className="mb-4 font-serif text-4xl leading-tight text-balance text-primary-foreground md:text-7xl">
                        Join the ritual
                    </h2>
                    <p className="mb-10 text-lg text-primary-foreground/80">
                        Subscribe for exclusive offers, skincare tips, and early
                        access to new products.
                    </p>

                    {isSubscribed ? (
                        <div className="inline-flex items-center gap-3 rounded-full bg-primary-foreground/10 px-8 py-4 backdrop-blur-sm">
                            <Check className="h-5 w-5 text-primary-foreground" />
                            <span className="text-primary-foreground">
                                Welcome to the Vio family!
                            </span>
                        </div>
                    ) : (
                        <form
                            onSubmit={handleSubmit}
                            className="mx-auto flex max-w-md flex-col gap-4 sm:flex-row"
                        >
                            <input
                                type="email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                placeholder="Enter your email"
                                aria-label="Email address"
                                className="vio-transition flex-1 rounded-full border border-primary-foreground/20 bg-primary-foreground/10 px-6 py-4 text-primary-foreground backdrop-blur-sm placeholder:text-primary-foreground/50 focus:border-primary-foreground/40 focus:outline-none"
                                required
                            />
                            <button
                                type="submit"
                                className="group vio-transition inline-flex items-center justify-center gap-2 rounded-full bg-primary-foreground px-8 py-4 text-sm tracking-wide text-primary hover:bg-primary-foreground/90"
                            >
                                Subscribe
                                <ArrowRight className="vio-transition h-4 w-4 group-hover:translate-x-1" />
                            </button>
                        </form>
                    )}

                    <p className="mt-6 text-sm text-primary-foreground/60">
                        Unsubscribe anytime. We respect your inbox.
                    </p>
                </div>
            </div>
        </section>
    );
}
