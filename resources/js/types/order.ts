/** Order statuses (App\Enums\OrderStatus). */
export type OrderStatus =
    | 'new'
    | 'awaiting_payment'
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
    lines: {
        id: number;
        name: string;
        size: string | null;
        grind: string | null;
        unitPrice: number;
        quantity: number;
        total: number;
    }[];
    subtotal: number;
    discount: number;
    promoCode: string | null;
    total: number;
};
