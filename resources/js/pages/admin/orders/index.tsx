import { Head, Link, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import OrderStatusBadge from '@/components/orders/order-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import { dashboard } from '@/routes/admin';
import {
    index as adminOrdersIndex,
    show as adminOrdersShow,
} from '@/routes/admin/orders';
import type { AdminOrdersIndexProps } from '@/types';

const statusOptions: Array<{ value: string; label: string }> = [
    { value: '', label: 'Semua Status' },
    { value: 'pending_confirmation', label: 'Menunggu Konfirmasi' },
    { value: 'approved', label: 'Disetujui' },
    { value: 'rejected', label: 'Ditolak' },
    { value: 'cancelled', label: 'Dibatalkan' },
    { value: 'expired', label: 'Kedaluwarsa' },
    { value: 'completed', label: 'Selesai' },
];

export default function AdminOrdersIndex({
    orders,
    pagination,
    filters,
}: AdminOrdersIndexProps) {
    const handleStatusFilter = (status: string) => {
        router.get(adminOrdersIndex(), status !== '' ? { status } : {}, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <div className="space-y-6 p-6">
            <Head title="Daftar Pesanan Admin" />

            <Heading
                title="Daftar Pesanan Masuk"
                description="Kelola, periksa bukti transfer, dan validasi pesanan penyewa (FR-13)."
            />

            <div className="flex flex-wrap gap-2">
                {statusOptions.map((option) => (
                    <Button
                        key={option.value || 'all'}
                        type="button"
                        size="sm"
                        variant={
                            filters.status === option.value
                                ? 'default'
                                : 'outline'
                        }
                        onClick={() => handleStatusFilter(option.value)}
                    >
                        {option.label}
                    </Button>
                ))}
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">
                        Pesanan ({pagination.total})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {orders.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            Tidak ada pesanan untuk filter status ini.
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
                                            Penyewa
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Acara &amp; Jadwal
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Total
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Status
                                        </th>
                                        <th className="py-2 text-right font-medium">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {orders.map((order) => (
                                        <tr
                                            key={order.id}
                                            className="border-b last:border-b-0"
                                        >
                                            <td className="py-3 pr-4 font-mono text-xs font-medium">
                                                {order.code}
                                            </td>
                                            <td className="py-3 pr-4">
                                                <div className="font-medium">
                                                    {order.tenant?.name ?? '-'}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {order.tenant?.phone ??
                                                        order.tenant?.email ??
                                                        '-'}
                                                </div>
                                            </td>
                                            <td className="py-3 pr-4">
                                                <div className="font-medium">
                                                    {order.event_name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    Setup {order.setup_date} s/d
                                                    Teardown{' '}
                                                    {order.teardown_date}
                                                </div>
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
                                            <td className="py-3 text-right">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={adminOrdersShow(
                                                            order.id,
                                                        )}
                                                    >
                                                        Detail
                                                    </Link>
                                                </Button>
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

AdminOrdersIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Pesanan Masuk', href: adminOrdersIndex() },
    ],
};
