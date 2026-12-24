import type { ProductCardData } from './catalog';

/** Mirrors ChatController::show(). */
export type ChatHistory = {
    messages: { id: string; role: 'user' | 'assistant'; text: string }[];
    products: ProductCardData[];
};

/** A cart change the assistant asked for (App\Support\Chat\ChatTurn). */
export type ChatCartAction = { label: string } & (
    | {
          type: 'add';
          variantId: number;
          grindId: number | null;
          quantity: number;
      }
    | { type: 'update'; lineId: number; quantity: number }
    | { type: 'remove'; lineId: number }
);

export type ChatCartChange = {
    id: number;
    type: ChatCartAction['type'];
    label: string;
    state: 'pending' | 'done' | 'failed';
    /** Why the shop refused the change. */
    error: string | null;
};

/** Why there is no (full) answer; texts are in storefront.chat.errors. */
export type ChatFailure =
    | 'busy'
    | 'empty'
    | 'expired'
    | 'resting'
    | 'too_many'
    | 'unavailable';

export type ChatMessage = {
    id: string;
    role: 'user' | 'assistant';
    /** Product cards are marked in the text: [[product:12]]. */
    text: string;
    cartChanges: ChatCartChange[];
    failure: ChatFailure | null;
};
