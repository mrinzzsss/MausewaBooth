import { Head, Link } from '@inertiajs/react';
import OrderStatusBadge from '@/components/orders/order-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import TenantLayout from '@/layouts/tenant-layout';
import { formatRupiah } from '@/lib/format';
import { create as createOrder, show as showOrder } from '@/routes/orders';
import { create as createPayment } from '@/routes/orders/payment';
import type { OrderData } from '@/types/order';

type MyOrdersProps = {
    orders: OrderData[];
};

export default function OrdersIndex({ orders }: MyOrdersProps) {
    return (
        <TenantLayout
            title="Pesanan Saya"
            subtitle="Pantau status konfirmasi pesanan, alasan penolakan, dan unduh invoice pesanan yang disetujui."
        >
            <Head title="Pesanan Saya" />

            {orders.length === 0 ? (
                <Card>
                    <CardContent className="flex flex-col items-start gap-3 py-6">
                        <p className="text-sm text-muted-foreground">
                            Anda belum memiliki pesanan sewa booth atau
                            backdrop.
                        </p>
                        <Button asChild>
                            <Link href={createOrder()}>Buat Pesanan Baru</Link>
                        </Button>
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-4">
                    {orders.map((order) => (
                        <Card key={order.id}>
                            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-2 pb-3">
                                <div className="space-y-1">
                                    <p className="text-xs font-medium text-muted-foreground">
                                        {order.code}
                                    </p>
                                    <CardTitle className="text-base">
                                        {order.event_name}
                                    </CardTitle>
                                </div>
                                <OrderStatusBadge status={order.status} />
                            </CardHeader>

                            <CardContent className="space-y-3 text-sm">
                                <div className="grid grid-cols-1 gap-1 text-muted-foreground sm:grid-cols-2">
                                    <div>
                                        Tanggal Sewa:{' '}
                                        <span className="text-foreground">
                                            {order.start_date} s/d{' '}
                                            {order.end_date}
                                        </span>
                                    </div>
                                    <div className="sm:text-right">
                                        Total:{' '}
                                        <span className="font-semibold text-foreground">
                                            {formatRupiah(order.total_price)}
                                        </span>
                                    </div>
                                </div>

                                {order.status === 'rejected' &&
                                    order.rejection_reason && (
                                        <div className="rounded-md border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs text-destructive">
                                            <span className="font-semibold">
                                                Alasan Penolakan:{' '}
                                            </span>
                                            {order.rejection_reason}
                                        </div>
                                    )}

                                <div className="flex flex-wrap items-center gap-2 pt-1">
                                    <Button asChild variant="outline" size="sm">
                                        <Link href={showOrder(order.id)}>
                                            Lihat Detail
                                        </Link>
                                    </Button>

                                    {order.status === 'pending_confirmation' &&
                                        !order.has_payment && (
                                            <Button asChild size="sm">
                                                <Link
                                                    href={createPayment(
                                                        order.id,
                                                    )}
                                                >
                                                    Unggah Bukti Transfer
                                                </Link>
                                            </Button>
                                        )}

                                    {order.status === 'approved' &&
                                        order.invoice?.download_url && (
                                            <Button asChild size="sm">
                                                <a
                                                    href={
                                                        order.invoice
                                                            .download_url
                                                    }
                                                >
                                                    Unduh Invoice
                                                </a>
                                            </Button>
                                        )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </TenantLayout>
    );
}
