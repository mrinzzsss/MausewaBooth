import { Head } from '@inertiajs/react';
import { Banknote, Box, Clock, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import OrderStatusBadge from '@/components/orders/order-status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import { dashboard } from '@/routes/admin';
import type { AdminDashboardProps } from '@/types';

type ChartMetric = 'revenue' | 'orders_count';

export default function AdminDashboard({
    summary,
    status_counts,
    transaction_chart,
    recent_orders,
}: AdminDashboardProps) {
    const [chartMetric, setChartMetric] = useState<ChartMetric>('revenue');

    const pendingOrdersCount =
        status_counts.find((item) => item.status === 'pending_confirmation')
            ?.count ?? 0;

    const maxChartValue = Math.max(
        1,
        ...transaction_chart.map((point) =>
            chartMetric === 'revenue' ? point.revenue : point.orders_count,
        ),
    );

    const chartTotalRevenue = transaction_chart.reduce(
        (acc, point) => acc + point.revenue,
        0,
    );
    const chartTotalOrders = transaction_chart.reduce(
        (acc, point) => acc + point.orders_count,
        0,
    );

    return (
        <div className="space-y-6 p-6">
            <Head title="Dashboard Admin" />

            <Heading
                title="Dashboard Admin"
                description="Ringkasan pesanan per status, pendapatan valid, dan grafik transaksi 14 hari terakhir (WIB)."
            />

            {/* Primary KPI Cards */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            Total Pendapatan Valid
                        </CardTitle>
                        <Banknote className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            {formatRupiah(summary.total_revenue)}
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Dari {summary.valid_payments_count} pembayaran
                            berstatus valid
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            Menunggu Konfirmasi
                        </CardTitle>
                        <Clock className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            {pendingOrdersCount}
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {summary.pending_payments_count} bukti bayar (
                            {formatRupiah(summary.pending_revenue)})
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            Total Pesanan
                        </CardTitle>
                        <ShoppingBag className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            {summary.total_orders}
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Seluruh status pesanan tercatat
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle className="text-sm font-medium">
                            Barang Aktif
                        </CardTitle>
                        <Box className="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            {summary.active_items_count}
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Unit booth &amp; backdrop tampil di katalog
                        </p>
                    </CardContent>
                </Card>
            </div>

            {/* Chart + Order Status Breakdown */}
            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle>
                                Grafik Transaksi (14 Hari Terakhir)
                            </CardTitle>
                            <CardDescription>
                                {chartMetric === 'revenue'
                                    ? `Total pendapatan valid periode ini: ${formatRupiah(chartTotalRevenue)}`
                                    : `Total pesanan masuk periode ini: ${chartTotalOrders} pesanan`}
                            </CardDescription>
                        </div>
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant={
                                    chartMetric === 'revenue'
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() => setChartMetric('revenue')}
                            >
                                Pendapatan
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant={
                                    chartMetric === 'orders_count'
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() => setChartMetric('orders_count')}
                            >
                                Pesanan
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="flex h-56 items-end gap-2 pt-4">
                            {transaction_chart.map((point) => {
                                const value =
                                    chartMetric === 'revenue'
                                        ? point.revenue
                                        : point.orders_count;
                                const heightPercent =
                                    value > 0
                                        ? Math.max(
                                              8,
                                              Math.round(
                                                  (value / maxChartValue) * 100,
                                              ),
                                          )
                                        : 3;
                                const formattedValue =
                                    chartMetric === 'revenue'
                                        ? formatRupiah(value)
                                        : `${value} pesanan`;

                                return (
                                    <div
                                        key={point.date}
                                        className="group flex h-full flex-1 flex-col items-center justify-end gap-2"
                                        title={`${point.date}: ${formattedValue}`}
                                    >
                                        <span className="hidden text-[10px] font-medium text-muted-foreground group-hover:block">
                                            {chartMetric === 'revenue'
                                                ? value > 0
                                                    ? formatRupiah(value)
                                                    : '0'
                                                : value}
                                        </span>
                                        <div className="flex h-40 w-full items-end justify-center">
                                            <div
                                                className={
                                                    value > 0
                                                        ? chartMetric ===
                                                          'revenue'
                                                            ? 'w-full max-w-8 rounded-t-md bg-chart-1 transition-all group-hover:opacity-85'
                                                            : 'w-full max-w-8 rounded-t-md bg-chart-2 transition-all group-hover:opacity-85'
                                                        : 'w-full max-w-8 rounded-t-md bg-muted'
                                                }
                                                style={{
                                                    height: `${heightPercent}%`,
                                                }}
                                            />
                                        </div>
                                        <span className="text-[11px] text-muted-foreground">
                                            {point.label}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Pesanan per Status</CardTitle>
                        <CardDescription>
                            Distribusi seluruh pesanan di database
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {status_counts.map((item) => (
                            <div
                                key={item.status}
                                className="flex items-center justify-between rounded-lg border px-3 py-2"
                            >
                                <OrderStatusBadge status={item.status} />
                                <span className="text-sm font-semibold tabular-nums">
                                    {item.count}
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>

            {/* Recent Orders */}
            <Card>
                <CardHeader>
                    <CardTitle>Pesanan Terbaru</CardTitle>
                    <CardDescription>
                        5 pesanan terakhir yang masuk ke sistem
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {recent_orders.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            Belum ada pesanan yang tercatat.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">
                                            Kode
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Acara
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Penyewa
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Total
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Status
                                        </th>
                                        <th className="py-2 font-medium">
                                            Dibuat (WIB)
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {recent_orders.map((order) => (
                                        <tr
                                            key={order.id}
                                            className="border-b last:border-b-0"
                                        >
                                            <td className="py-3 pr-4 font-mono text-xs font-medium">
                                                {order.code}
                                            </td>
                                            <td className="py-3 pr-4 font-medium">
                                                {order.event_name}
                                            </td>
                                            <td className="py-3 pr-4 text-muted-foreground">
                                                {order.tenant_name}
                                            </td>
                                            <td className="py-3 pr-4 tabular-nums">
                                                {formatRupiah(
                                                    order.total_price,
                                                )}
                                            </td>
                                            <td className="py-3 pr-4">
                                                <OrderStatusBadge
                                                    status={order.status}
                                                />
                                            </td>
                                            <td className="py-3 text-xs text-muted-foreground">
                                                {order.created_at_label}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
