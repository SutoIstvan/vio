import { usePage } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { lazy, Suspense, useRef, useState } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

// Loaded on the first click: visitors who don't chat pay only for a button.
const ChatPanel = lazy(() => import('./chat-panel'));

const PRODUCT_PAGE = 'storefront/product';

/** The button of the shop assistant and, once opened, its panel. */
export function ChatWidget() {
    const { component, props } = usePage();
    const { chat, locale } = props;
    const { t } = useTrans();
    const [isOpen, setIsOpen] = useState(false);
    const [wasOpened, setWasOpened] = useState(false);
    const button = useRef<HTMLButtonElement>(null);

    if (chat === null) {
        return null;
    }

    const open = () => {
        setIsOpen(true);
        setWasOpened(true);
    };

    const close = () => {
        setIsOpen(false);
        button.current?.focus();
    };

    return (
        <>
            <button
                ref={button}
                type="button"
                onClick={open}
                aria-expanded={isOpen}
                aria-label={t('storefront.chat.open')}
                className={cn(
                    'vio-transition vio-shadow fixed right-4 bottom-4 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-primary text-primary-foreground hover:bg-primary/90 sm:right-6 sm:bottom-6',
                    // Above the buy bar product pages have on small screens.
                    component === PRODUCT_PAGE && 'max-lg:bottom-24',
                )}
            >
                <MessageCircle className="h-6 w-6" />
            </button>

            {wasOpened && (
                <Suspense
                    fallback={
                        <span className="fixed right-4 bottom-4 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-primary text-primary-foreground sm:right-6 sm:bottom-6">
                            <Spinner />
                        </span>
                    }
                >
                    {/* Another language: cards and texts are loaded anew. */}
                    <ChatPanel
                        key={locale}
                        open={isOpen}
                        maxLength={chat.maxLength}
                        onClose={close}
                    />
                </Suspense>
            )}
        </>
    );
}
