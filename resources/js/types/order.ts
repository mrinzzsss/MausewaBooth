export type OrderStatusValue =
    | 'pending_confirmation'
    | 'approved'
    | 'rejected'
    | 'cancelled'
    | 'expired'
    | 'completed';

export type PaymentStatusValue = 'pending' | 'valid' | 'rejected';

export type CheckoutItem = {
    id: number;
    name: string;
    category_name: string | null;
    price_per_day: number;
    total_stock: number;
};

export type OrderItemData = {
    id: number;
    item_id: number;
    item_name: string;
    qty: number;
    unit_price: number;
    rental_days: number;
    subtotal: number;
};

export type PaymentSummary = {
    id: number;
    amount: number;
    sender_name: string;
    sender_bank: string;
    transferred_at: string;
    status: PaymentStatusValue;
    note: string | null;
    proof_url: string | null;
};

export type InvoiceSummary = {
    invoice_number: string;
    issued_date: string;
    download_url: string | null;
};

export type OrderData = {
    id: number;
    code: string;
    event_name: string;
    start_date: string;
    end_date: string;
    setup_date: string;
    teardown_date: string;
    location_address: string;
    total_price: number;
    status: OrderStatusValue;
    rejection_reason: string | null;
    expires_at: string;
    created_at: string | null;
    items: OrderItemData[];
    has_payment: boolean;
    payment: PaymentSummary | null;
    invoice: InvoiceSummary | null;
};
