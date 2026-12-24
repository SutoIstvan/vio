import { useEffect, useRef, useState } from 'react';
import { useCart } from '@/components/storefront/cart-context';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { readEventStream, xsrfToken } from '@/lib/event-stream';
import { chat as chatRoute } from '@/routes';
import chatRoutes from '@/routes/chat';
import type {
    ChatCartAction,
    ChatCartChange,
    ChatFailure,
    ChatHistory,
    ChatMessage,
    ProductCardData,
} from '@/types';

export type UseChatReturn = {
    messages: ChatMessage[];
    /** Cards the answers may show, by product ID. */
    products: Record<number, ProductCardData>;
    /** The earlier conversation is on its way. */
    loading: boolean;
    /** An answer is being written. */
    answering: boolean;
    /** The tool at work now, until the text goes on. */
    tool: string | null;
    send: (text: string, productId: number | null) => void;
    stop: () => void;
    startOver: () => void;
};

const FAILURES: Record<number, ChatFailure> = {
    409: 'busy',
    419: 'expired',
    429: 'too_many',
    503: 'resting',
};

let lastId = 0;
const nextId = () => ++lastId;

const emptyMessage = (role: ChatMessage['role'], text = ''): ChatMessage => ({
    id: `new-${nextId()}`,
    role,
    text,
    cartChanges: [],
    failure: null,
});

/**
 * The conversation with the shop assistant. Answers are streamed
 * (App\Support\Chat\ChatStream); changes of the cart it asks for go through
 * the same requests as the buttons of the shop.
 */
export function useChat(): UseChatReturn {
    const localized = useLocalizedRoute();
    const cart = useCart();
    const [messages, setMessages] = useState<ChatMessage[]>([]);
    const [products, setProducts] = useState<Record<number, ProductCardData>>(
        {},
    );
    const [loading, setLoading] = useState(true);
    const [answering, setAnswering] = useState(false);
    const [tool, setTool] = useState<string | null>(null);
    const request = useRef<AbortController | null>(null);
    const cartQueue = useRef(Promise.resolve());

    const addProducts = (cards: ProductCardData[]) =>
        setProducts((known) => ({
            ...known,
            ...Object.fromEntries(cards.map((card) => [card.id, card])),
        }));

    const historyUrl = localized(chatRoute());

    useEffect(() => {
        const controller = new AbortController();

        fetch(historyUrl, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) =>
                response.ok
                    ? (response.json() as Promise<ChatHistory>)
                    : { messages: [], products: [] },
            )
            .then((history) => {
                addProducts(history.products);
                // Before anything the buyer has already sent.
                setMessages((sent) => [
                    ...history.messages.map((message) => ({
                        ...message,
                        cartChanges: [],
                        failure: null,
                    })),
                    ...sent,
                ]);
                setLoading(false);
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [historyUrl]);

    // Leaving the page or switching the language: the server finishes and
    // stores the answer by itself.
    useEffect(() => () => request.current?.abort(), []);

    const update = (
        id: string,
        change: (message: ChatMessage) => Partial<ChatMessage>,
    ) =>
        setMessages((all) =>
            all.map((message) =>
                message.id === id
                    ? { ...message, ...change(message) }
                    : message,
            ),
        );

    const changeCart = (messageId: string, action: ChatCartAction) => {
        const change: ChatCartChange = {
            id: nextId(),
            type: action.type,
            label: action.label,
            state: 'pending',
            error: null,
        };
        const settle = (result: Partial<ChatCartChange>) =>
            update(messageId, (message) => ({
                cartChanges: message.cartChanges.map((item) =>
                    item.id === change.id && item.state === 'pending'
                        ? { ...item, ...result }
                        : item,
                ),
            }));

        update(messageId, (message) => ({
            cartChanges: [...message.cartChanges, change],
        }));

        const run = (onFinish: () => void) => {
            const options = {
                opensDrawer: false,
                onSuccess: () => settle({ state: 'done' }),
                onError: (errors: Record<string, string>) =>
                    settle({
                        state: 'failed',
                        error: Object.values(errors)[0] ?? null,
                    }),
                onFinish: () => {
                    // Neither of the above: the connection broke.
                    settle({ state: 'failed' });
                    onFinish();
                },
            };

            switch (action.type) {
                case 'add':
                    cart.addItem(action, options);
                    break;
                case 'update':
                    cart.updateQuantity(
                        action.lineId,
                        action.quantity,
                        options,
                    );
                    break;
                case 'remove':
                    cart.removeLine(action.lineId, options);
                    break;
            }
        };

        // One at a time: two first products of a new buyer sent together
        // would each get a cart of their own.
        cartQueue.current = cartQueue.current.then(
            () => new Promise<void>((resolve) => run(resolve)),
        );
    };

    const answer = async (
        text: string,
        productId: number | null,
        messageId: string,
        signal: AbortSignal,
    ): Promise<ChatFailure | null> => {
        const response = await fetch(localized(chatRoutes.store().url), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify({ message: text, product_id: productId }),
            signal,
        });

        if (!response.ok) {
            return FAILURES[response.status] ?? 'unavailable';
        }

        for await (const { event, data } of readEventStream(response)) {
            switch (event) {
                case 'status':
                    setTool((data as { tool: string }).tool);
                    break;
                case 'text':
                    setTool(null);
                    update(messageId, (message) => ({
                        text: message.text + (data as { delta: string }).delta,
                    }));
                    break;
                case 'products':
                    addProducts(data as ProductCardData[]);
                    break;
                case 'cart':
                    changeCart(messageId, data as ChatCartAction);
                    break;
                case 'error':
                    return (data as { reason: ChatFailure }).reason;
                case 'done':
                    return null;
            }
        }

        // The connection broke before the last event.
        return 'unavailable';
    };

    const send = (text: string, productId: number | null) => {
        const question = text.trim();

        if (question === '' || answering) {
            return;
        }

        const reply = emptyMessage('assistant');
        const controller = new AbortController();

        request.current = controller;
        setMessages((all) => [...all, emptyMessage('user', question), reply]);
        setAnswering(true);
        setTool(null);

        void answer(question, productId, reply.id, controller.signal)
            .catch((): ChatFailure | null =>
                controller.signal.aborted ? null : 'unavailable',
            )
            .then((failure) => {
                update(reply.id, () => ({ failure }));

                if (request.current === controller) {
                    setAnswering(false);
                    setTool(null);
                }
            });
    };

    const stop = () => {
        request.current?.abort();
    };

    const startOver = () => {
        request.current?.abort();
        request.current = null;
        setAnswering(false);
        setTool(null);
        setMessages([]);

        void fetch(localized(chatRoutes.destroy().url), {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrfToken(),
            },
        }).catch(() => undefined);
    };

    return {
        messages,
        products,
        loading,
        answering,
        tool,
        send,
        stop,
        startOver,
    };
}
