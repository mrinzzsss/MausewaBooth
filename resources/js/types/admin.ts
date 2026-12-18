import type { OrderStatusValue } from './order';

export type DashboardSummary = {
    total_orders: number;
    total_revenue: number;
    valid_payments_count: number;
    pending_revenue: number;
    pending_payments_count: number;
    active_items_count: number;
};

export type DashboardStatusCount = {
    status: OrderStatusValue;
    label: string;
    count: number;
};

export type DashboardChartPoint = {
    date: string;
    label: string;
    orders_count: number;
    revenue: number;
};

export type DashboardRecentOrder = {
    id: number;
    code: string;
    event_name: string;
    tenant_name: string;
    total_price: number;
    status: OrderStatusValue;
    created_at_label: string;
};

export type AdminDashboardProps = {
    summary: DashboardSummary;
    status_counts: DashboardStatusCount[];
    transaction_chart: DashboardChartPoint[];
    recent_orders: DashboardRecentOrder[];
};
