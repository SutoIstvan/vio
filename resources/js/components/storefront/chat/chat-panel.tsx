import { usePage } from '@inertiajs/react';
import { ArrowUp, RotateCcw, Square, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { useChat } from '@/hooks/use-chat';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { ChatMessageItem } from './chat-message';

const PRODUCT_PAGE = 'storefront/product';

/** Starter questions (storefront.chat.starters), from different departments. */
const STARTERS = ['coffee', 'dinner', 'snack', 'delivery'];
const PRODUCT_STARTERS = ['about', 'pairing', 'similar'];

/** Tools with a status of their own (storefront.chat.status). */
const STATUSES: Record<string, string> = {
    search_products: 'searching',
    get_product: 'reading',
    get_cart: 'cart',
    add_to_cart: 'cart',
    change_cart_line: 'cart',
    get_store_info: 'rules',
};

/** Tailwind's `sm`: from here on the panel floats beside the page. */
const isFullScreen = () => !window.matchMedia('(min-width: 640px)').matches;

/**
 * The chat with the shop assistant. The page stays usable beside it on wide
 * screens; on phones it takes the whole screen and closes when the buyer
 * goes to a product.
 */
export default function ChatPanel({
    open,
    maxLength,
    onClose,
}: {
    open: boolean;
    maxLength: number;
    onClose: () => void;
}) {
    const { t } = useTrans();
    const { component, props } = usePage();
    const chat = useChat();
    const [draft, setDraft] = useState('');
    const input = useRef<HTMLTextAreaElement>(null);
    const log = useRef<HTMLDivElement>(null);
    const followsAnswer = useRef(true);

    const productId =
        component === PRODUCT_PAGE
            ? ((props.product as { id: number } | undefined)?.id ?? null)
            : null;
    const starters = productId === null ? STARTERS : PRODUCT_STARTERS;
    const starterGroup = productId === null ? 'starters' : 'product_starters';

    useEffect(() => {
        if (open) {
            input.current?.focus();
        }
    }, [open]);

    // Keep the newest text in view, unless the buyer scrolled up to read.
    useEffect(() => {
        if (open && followsAnswer.current && log.current !== null) {
            log.current.scrollTop = log.current.scrollHeight;
        }
    }, [open, chat.messages, chat.tool, chat.loading]);

    const send = (text: string) => {
        followsAnswer.current = true;
        chat.send(text, productId);
        setDraft('');
        input.current?.focus();
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>) => {
        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.nativeEvent.isComposing
        ) {
            event.preventDefault();

            if (!chat.answering) {
                send(draft);
            }
        }
    };

    const closeOnPhones = () => {
        if (isFullScreen()) {
            onClose();
        }
    };

    const lastMessage = chat.messages.at(-1);
    const status =
        chat.tool !== null
            ? t(`storefront.chat.status.${STATUSES[chat.tool] ?? 'thinking'}`)
            : lastMessage?.text === ''
              ? t('storefront.chat.status.thinking')
              : null;

    return (
        <section
            role="dialog"
            aria-label={t('storefront.chat.title')}
            onKeyDown={(event) => {
                // Escape already used: it closed the cart drawer above.
                if (event.key === 'Escape' && !event.isDefaultPrevented()) {
                    onClose();
                }
            }}
            className={cn(
                'fixed inset-0 z-50 flex flex-col overflow-hidden bg-background sm:inset-auto sm:right-6 sm:bottom-6 sm:h-[min(42rem,calc(100dvh-3rem))] sm:w-[25rem] sm:rounded-3xl sm:border sm:border-border sm:shadow-2xl',
                open ? 'animate-scale-fade-in' : 'hidden',
            )}
        >
            <header className="flex items-center gap-1 border-b border-border/50 py-3 pr-3 pl-5">
                <div className="min-w-0 flex-1">
                    <h2 className="font-serif text-xl text-foreground">
                        {t('storefront.chat.title')}
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        {t('storefront.chat.disclaimer')}
                    </p>
                </div>
                {chat.messages.length > 0 && (
                    <button
                        type="button"
                        onClick={chat.startOver}
                        aria-label={t('storefront.chat.start_over')}
                        title={t('storefront.chat.start_over')}
                        className="vio-transition flex h-11 w-11 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                    >
                        <RotateCcw className="h-4 w-4" />
                    </button>
                )}
                <button
                    type="button"
                    onClick={onClose}
                    aria-label={t('storefront.chat.close')}
                    className="vio-transition flex h-11 w-11 items-center justify-center rounded-full text-foreground hover:bg-muted"
                >
                    <X className="h-5 w-5" />
                </button>
            </header>

            <div
                ref={log}
                role="log"
                aria-busy={chat.answering}
                onScroll={(event) => {
                    const { scrollHeight, scrollTop, clientHeight } =
                        event.currentTarget;
                    followsAnswer.current =
                        scrollHeight - scrollTop - clientHeight < 80;
                }}
                className="flex flex-1 flex-col gap-5 overflow-y-auto overscroll-contain px-5 py-5"
            >
                {!chat.loading && chat.messages.length === 0 && (
                    <div className="my-auto flex flex-col gap-4">
                        <p className="text-[15px] leading-relaxed text-foreground">
                            {t('storefront.chat.greeting')}
                        </p>
                        <ul className="flex flex-col items-start gap-2">
                            {starters.map((starter) => {
                                const question = t(
                                    `storefront.chat.${starterGroup}.${starter}`,
                                );

                                return (
                                    <li key={starter}>
                                        <button
                                            type="button"
                                            onClick={() => send(question)}
                                            className="vio-transition rounded-full border border-border px-4 py-2.5 text-left text-sm text-foreground hover:bg-muted"
                                        >
                                            {question}
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                )}

                {chat.messages.map((message) => (
                    <ChatMessageItem
                        key={message.id}
                        message={message}
                        products={chat.products}
                        status={
                            chat.answering && message === lastMessage
                                ? status
                                : null
                        }
                        onNavigate={closeOnPhones}
                    />
                ))}
            </div>

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    send(draft);
                }}
                className="border-t border-border/50 p-3"
            >
                <div className="flex items-end gap-2 rounded-3xl bg-card py-1.5 pr-1.5 pl-4 focus-within:ring-2 focus-within:ring-ring/40">
                    {/* 16px on phones: iOS zooms into smaller inputs. */}
                    <textarea
                        ref={input}
                        value={draft}
                        onChange={(event) => setDraft(event.target.value)}
                        onKeyDown={handleKeyDown}
                        rows={1}
                        maxLength={maxLength}
                        placeholder={t('storefront.chat.placeholder')}
                        aria-label={t('storefront.chat.placeholder')}
                        className="field-sizing-content max-h-32 min-h-11 flex-1 resize-none bg-transparent py-2.5 text-base text-foreground outline-none placeholder:text-muted-foreground sm:text-[15px]"
                    />
                    {chat.answering ? (
                        <button
                            type="button"
                            onClick={chat.stop}
                            aria-label={t('storefront.chat.stop')}
                            className="vio-transition flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-foreground text-background hover:bg-foreground/85"
                        >
                            <Square className="h-3.5 w-3.5 fill-current" />
                        </button>
                    ) : (
                        <button
                            type="submit"
                            disabled={draft.trim() === ''}
                            aria-label={t('storefront.chat.send')}
                            className="vio-transition flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground hover:bg-primary/90 disabled:opacity-40"
                        >
                            <ArrowUp className="h-5 w-5" />
                        </button>
                    )}
                </div>
            </form>
        </section>
    );
}
