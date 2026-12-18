import type {
    OrderItemData,
    OrderStatusValue,
    PaymentSummary,
} from './order';

export type AdminOrderTenant = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
};

export type AdminOrderDocument = {
    id: number;
    invoice_number?: string;
    note_number?: string;
    issued_date?: string;
    setup_date?: string;
    teardown_date?: string;
    download_url: string | null;
};

export type AdminOrderData = {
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
    validated_at: string | null;
    created_at: string | null;
    tenant: AdminOrderTenant | null;
    items: OrderItemData[];
    payment: PaymentSummary | null;
    invoice: AdminOrderDocument | null;
    delivery_note: AdminOrderDocument | null;
};

export type AdminOrdersIndexProps = {
    orders: AdminOrderData[];
    pagination: {
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        status: string;
    };
};

export type AdminOrderShowProps = {
    order: AdminOrderData;
};
