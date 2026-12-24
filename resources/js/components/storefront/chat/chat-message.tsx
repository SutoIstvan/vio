import { Link } from '@inertiajs/react';
import { AlertCircle, Check } from 'lucide-react';
import type { ReactNode } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { search } from '@/routes';
import type { ChatCartChange, ChatMessage, ProductCardData } from '@/types';
import { useCart } from '../cart-context';
import { ChatProduct } from './chat-product';

type AnswerPart =
    | { type: 'text'; text: string }
    | { type: 'product'; product: ProductCardData };

/**
 * Splits an answer into text and product cards. A marker still being
 * streamed ("[[produ") is held back; a product is shown once, and one the
 * server sent no card for is left out.
 */
function partsOf(
    text: string,
    products: Record<number, ProductCardData>,
): AnswerPart[] {
    const shown = new Set<number>();
    const parts: AnswerPart[] = [];

    text.replaceAll('**', '')
        .replace(/\[(?:\[[^\]]*\]?)?$/, '')
        .split(/\[\[product:(\d+)\]\]/)
        .forEach((piece, index) => {
            if (index % 2 === 0) {
                const trimmed = piece.trim();

                if (trimmed !== '') {
                    parts.push({ type: 'text', text: trimmed });
                }

                return;
            }

            const product = products[Number(piece)];

            if (product !== undefined && !shown.has(product.id)) {
                shown.add(product.id);
                parts.push({ type: 'product', product });
            }
        });

    return parts;
}

/** Text with working links to pages of this site; other addresses stay text. */
function withLinks(text: string, onNavigate: () => void): ReactNode[] {
    return text
        .split(/(https?:\/\/[^\s<>"]*[^\s<>".,;:!?)])/)
        .map((piece, index) => {
            const url = index % 2 === 1 ? URL.parse(piece) : null;

            if (url === null || url.origin !== location.origin) {
                return piece;
            }

            const { pathname, search: query } = url;

            return (
                <Link
                    key={index}
                    href={pathname + query}
                    onClick={onNavigate}
                    className="break-words text-primary underline underline-offset-2"
                >
                    {pathname}
                </Link>
            );
        });
}

function CartChange({
    change,
    hasCartLink,
}: {
    change: ChatCartChange;
    hasCartLink: boolean;
}) {
    const { t } = useTrans();
    const { setIsOpen } = useCart();

    return (
        <div className="flex items-start gap-2.5 rounded-2xl border border-border px-3.5 py-3 text-sm">
            <span className="mt-0.5 shrink-0">
                {change.state === 'pending' && <Spinner />}
                {change.state === 'done' && (
                    <Check className="h-4 w-4 text-primary" />
                )}
                {change.state === 'failed' && (
                    <AlertCircle className="h-4 w-4 text-destructive" />
                )}
            </span>
            <div className="min-w-0">
                <p className="text-foreground">
                    {change.state === 'pending' && change.label}
                    {change.state === 'done' &&
                        t(`storefront.chat.cart.${change.type}`, {
                            label: change.label,
                        })}
                    {change.state === 'failed' &&
                        (change.error ??
                            t('storefront.chat.cart.failed', {
                                label: change.label,
                            }))}
                </p>
                {hasCartLink && change.state !== 'pending' && (
                    <button
                        type="button"
                        onClick={() => setIsOpen(true)}
                        className="mt-1 text-primary underline underline-offset-2"
                    >
                        {t('storefront.chat.cart.open')}
                    </button>
                )}
            </div>
        </div>
    );
}

export function ChatMessageItem({
    message,
    products,
    status,
    onNavigate,
}: {
    message: ChatMessage;
    products: Record<number, ProductCardData>;
    /** What the assistant is doing, while this answer is being written. */
    status: string | null;
    onNavigate: () => void;
}) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();

    if (message.role === 'user') {
        return (
            <p className="ml-auto w-fit max-w-[85%] rounded-3xl rounded-br-md bg-primary px-4 py-2.5 text-[15px] leading-relaxed break-words whitespace-pre-line text-primary-foreground">
                {message.text}
            </p>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            {partsOf(message.text, products).map((part, index) =>
                part.type === 'text' ? (
                    <p
                        key={index}
                        className="text-[15px] leading-relaxed break-words whitespace-pre-line text-foreground"
                    >
                        {withLinks(part.text, onNavigate)}
                    </p>
                ) : (
                    <ChatProduct
                        key={index}
                        product={part.product}
                        onNavigate={onNavigate}
                    />
                ),
            )}

            {message.cartChanges.map((change) => (
                <CartChange
                    key={change.id}
                    change={change}
                    hasCartLink={change === message.cartChanges.at(-1)}
                />
            ))}

            {status !== null && (
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <Spinner />
                    {status}
                </p>
            )}

            {message.failure !== null && (
                <p
                    role="alert"
                    className="rounded-2xl bg-card px-4 py-3 text-sm text-foreground"
                >
                    {t(`storefront.chat.errors.${message.failure}`)}{' '}
                    <Link
                        href={localized(search())}
                        onClick={onNavigate}
                        className="text-primary underline underline-offset-2"
                    >
                        {t('storefront.chat.errors.to_search')}
                    </Link>
                </p>
            )}
        </div>
    );
}
