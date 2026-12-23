import type { BackorderDays } from './cart';

/** Order statuses (App\Enums\OrderStatus). */
export type OrderStatus =
    | 'new'
    | 'awaiting_payment'
    | 'awaiting_stock'
    | 'confirmed'
    | 'processing'
    | 'shipped'
    | 'in_transit'
    | 'arrived'
    | 'delivered'
    | 'completed'
    | 'cancelled'
    | 'refused'
    | 'returned';

export type DeliveryMethod = 'np_warehouse' | 'np_postomat' | 'np_courier';

export type PaymentMethod = 'card' | 'cod';

/** A bought line; money in kopecks. */
export type OrderLine = {
    id: number;
    name: string;
    size: string | null;
    grind: string | null;
    unitPrice: number;
    quantity: number;
    total: number;
    /** Brought from the supplier: the manager calls about the price. */
    onOrder: boolean;
};

/** A placed order on its "thank you" page; money in kopecks. */
export type OrderConfirmation = {
    number: number;
    status: OrderStatus;
    paymentMethod: PaymentMethod;
    deliveryMethod: DeliveryMethod;
    customer: { name: string; phone: string; email: string | null };
    /** "Київ, Відділення №12". */
    address: string;
    doNotCall: boolean;
    lines: OrderLine[];
    subtotal: number;
    discount: number;
    promoCode: string | null;
    total: number;
    /** Supply time of its goods on order; null when all were in stock. */
    onOrderDays: BackorderDays | null;
    /** The goods on order, split off to be sent later as separate orders. */
    parts: OrderPart[];
};

export type OrderPart = {
    number: number;
    status: OrderStatus;
    lines: OrderLine[];
    subtotal: number;
    discount: number;
    total: number;
    onOrderDays: BackorderDays | null;
};
