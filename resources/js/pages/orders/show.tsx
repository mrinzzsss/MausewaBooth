import { Head, Link } from '@inertiajs/react';
import OrderStatusBadge from '@/components/orders/order-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import TenantLayout from '@/layouts/tenant-layout';
import { formatRupiah } from '@/lib/format';
import { index as ordersIndex } from '@/routes/orders';
import { create as createPayment } from '@/routes/orders/payment';
import type { OrderData } from '@/types/order';

type OrderShowProps = {
    order: OrderData;
};

export default function OrderShow({ order }: OrderShowProps) {
    return (
        <TenantLayout
            title={`Detail Pesanan ${order.code}`}
            subtitle={order.event_name}
        >
            <Head title={`Pesanan ${order.code}`} />

            <div className="flex flex-wrap items-center justify-between gap-2">
                <Button asChild variant="outline" size="sm">
                    <Link href={ordersIndex()}>← Kembali ke Pesanan Saya</Link>
                </Button>
                <OrderStatusBadge status={order.status} />
            </div>

            {order.status === 'rejected' && order.rejection_reason && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive">
                    <p className="font-semibold">Alasan Penolakan</p>
                    <p className="mt-1">{order.rejection_reason}</p>
                </div>
            )}

            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">
                        Informasi Acara & Jadwal
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    <div className="flex flex-wrap justify-between gap-2">
                        <span className="text-muted-foreground">
                            Tanggal Setup
                        </span>
                        <span>{order.setup_date}</span>
                    </div>
                    <div className="flex flex-wrap justify-between gap-2">
                        <span className="text-muted-foreground">
                            Tanggal Sewa
                        </span>
                        <span>
                            {order.start_date} s/d {order.end_date}
                        </span>
                    </div>
                    <div className="flex flex-wrap justify-between gap-2">
                        <span className="text-muted-foreground">
                            Tanggal Teardown
                        </span>
                        <span>{order.teardown_date}</span>
                    </div>
                    <div className="border-t border-border pt-2">
                        <p className="text-muted-foreground">Lokasi Acara</p>
                        <p className="mt-0.5 text-foreground">
                            {order.location_address}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">Rincian Barang</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3 text-sm">
                    {order.items.map((item) => (
                        <div
                            key={item.id}
                            className="flex flex-wrap items-start justify-between gap-2 border-b border-border pb-2 last:border-b-0 last:pb-0"
                        >
                            <div>
                                <p className="font-medium text-foreground">
                                    {item.item_name}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {item.qty} unit ×{' '}
                                    {formatRupiah(item.unit_price)} ×{' '}
                                    {item.rental_days} hari
                                </p>
                            </div>
                            <span className="font-medium">
                                {formatRupiah(item.subtotal)}
                            </span>
                        </div>
                    ))}

                    <div className="flex items-center justify-between border-t border-border pt-2 text-base font-semibold">
                        <span>Total Tagihan</span>
                        <span>{formatRupiah(order.total_price)}</span>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">
                        Pembayaran & Dokumen
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-3 text-sm">
                    {order.payment ? (
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Pengirim
                                </span>
                                <span>
                                    {order.payment.sender_name} (
                                    {order.payment.sender_bank})
                                </span>
                            </div>
                            <div className="flex flex-wrap justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Nominal Transfer
                                </span>
                                <span className="font-medium">
                                    {formatRupiah(order.payment.amount)}
                                </span>
                            </div>
                            <div className="flex flex-wrap justify-between gap-2">
                                <span className="text-muted-foreground">
                                    Tanggal Transfer
                                </span>
                                <span>{order.payment.transferred_at}</span>
                            </div>
                            {order.payment.proof_url && (
                                <div className="pt-1">
                                    <a
                                        href={order.payment.proof_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="font-medium text-primary underline underline-offset-4"
                                    >
                                        Lihat Bukti Transfer
                                    </a>
                                </div>
                            )}
                        </div>
                    ) : order.status === 'pending_confirmation' ? (
                        <div className="space-y-2">
                            <p className="text-muted-foreground">
                                Bukti transfer belum diunggah.
                            </p>
                            <Button asChild size="sm">
                                <Link href={createPayment(order.id)}>
                                    Unggah Bukti Transfer
                                </Link>
                            </Button>
                        </div>
                    ) : (
                        <p className="text-muted-foreground">
                            Tidak ada data pembayaran untuk pesanan ini.
                        </p>
                    )}

                    {order.status === 'approved' && (
                        <div className="border-t border-border pt-3">
                            {order.invoice?.download_url ? (
                                <Button asChild size="sm">
                                    <a href={order.invoice.download_url}>
                                        Unduh Invoice (
                                        {order.invoice.invoice_number})
                                    </a>
                                </Button>
                            ) : (
                                <p className="text-xs text-muted-foreground">
                                    {order.invoice
                                        ? `Invoice ${order.invoice.invoice_number} tersedia dan siap diunduh setelah layanan dokumen aktif.`
                                        : 'Invoice sedang disiapkan.'}
                                </p>
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>
        </TenantLayout>
    );
}
