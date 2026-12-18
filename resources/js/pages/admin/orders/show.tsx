import { Head, Link, useForm } from '@inertiajs/react';
import { CheckCircle2, FileDown, XCircle } from 'lucide-react';
import OrderValidationController from '@/actions/App/Http/Controllers/Admin/OrderValidationController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import OrderStatusBadge from '@/components/orders/order-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { formatRupiah } from '@/lib/format';
import { dashboard } from '@/routes/admin';
import {
    index as adminOrdersIndex,
    show as adminOrdersShow,
} from '@/routes/admin/orders';
import type { AdminOrderShowProps } from '@/types';

export default function AdminOrderShow({ order }: AdminOrderShowProps) {
    const approveForm = useForm({});
    const rejectForm = useForm({
        rejection_reason: '',
    });

    const approvalErrors = approveForm.errors as Record<string, string>;

    const handleApprove = () => {
        approveForm.submit(OrderValidationController.approve(order.id));
    };

    const handleReject = (e: React.FormEvent) => {
        e.preventDefault();
        rejectForm.submit(OrderValidationController.reject(order.id));
    };

    return (
        <div className="space-y-6 p-6">
            <Head title={`Validasi Pesanan ${order.code}`} />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Heading
                    title={`Pesanan ${order.code}`}
                    description={order.event_name}
                />
                <div className="flex items-center gap-3">
                    <OrderStatusBadge status={order.status} />
                    <Button asChild variant="outline" size="sm">
                        <Link href={adminOrdersIndex()}>
                            ← Kembali ke Daftar
                        </Link>
                    </Button>
                </div>
            </div>

            {approvalErrors.approval && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive">
                    {approvalErrors.approval}
                </div>
            )}

            {order.status === 'rejected' && order.rejection_reason && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive">
                    <p className="font-semibold">Alasan Penolakan</p>
                    <p className="mt-1">{order.rejection_reason}</p>
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Informasi Penyewa &amp; Acara
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <p className="text-muted-foreground">Penyewa</p>
                                <p className="font-medium">
                                    {order.tenant?.name ?? '-'}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {order.tenant?.email ?? '-'} &bull;{' '}
                                    {order.tenant?.phone ?? '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground">
                                    Jadwal Sewa
                                </p>
                                <p className="font-medium">
                                    {order.start_date} s/d {order.end_date}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Setup: {order.setup_date} &bull; Teardown:{' '}
                                    {order.teardown_date}
                                </p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-muted-foreground">
                                    Alamat Lokasi Acara
                                </p>
                                <p className="font-medium">
                                    {order.location_address}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Rincian Barang
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {order.items.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between border-b pb-2 last:border-b-0 last:pb-0"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {item.item_name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {item.qty} unit &times;{' '}
                                            {formatRupiah(item.unit_price)}{' '}
                                            &times; {item.rental_days} hari
                                        </p>
                                    </div>
                                    <span className="font-medium tabular-nums">
                                        {formatRupiah(item.subtotal)}
                                    </span>
                                </div>
                            ))}
                            <div className="flex items-center justify-between border-t pt-3 text-base font-semibold">
                                <span>Total Tagihan</span>
                                <span className="tabular-nums">
                                    {formatRupiah(order.total_price)}
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Bukti Transfer
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {order.payment ? (
                                <>
                                    <div className="space-y-1">
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Nominal
                                            </span>
                                            <span className="font-semibold tabular-nums">
                                                {formatRupiah(
                                                    order.payment.amount,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Pengirim
                                            </span>
                                            <span>
                                                {order.payment.sender_name} (
                                                {order.payment.sender_bank})
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Tanggal Transfer
                                            </span>
                                            <span>
                                                {order.payment.transferred_at}
                                            </span>
                                        </div>
                                    </div>

                                    {order.payment.proof_url && (
                                        <div className="overflow-hidden rounded-lg border">
                                            <a
                                                href={order.payment.proof_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <img
                                                    src={
                                                        order.payment.proof_url
                                                    }
                                                    alt={`Bukti transfer ${order.code}`}
                                                    className="max-h-64 w-full bg-muted object-contain"
                                                />
                                            </a>
                                        </div>
                                    )}
                                </>
                            ) : (
                                <p className="text-muted-foreground">
                                    Penyewa belum mengunggah bukti transfer.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    {order.status === 'pending_confirmation' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Keputusan Validasi
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <Button
                                    type="button"
                                    className="w-full"
                                    disabled={approveForm.processing}
                                    onClick={handleApprove}
                                >
                                    <CheckCircle2 className="mr-2 size-4" />
                                    {approveForm.processing
                                        ? 'Memproses...'
                                        : 'Setujui & Kunci Stok'}
                                </Button>

                                <form
                                    onSubmit={handleReject}
                                    className="space-y-3 border-t pt-4"
                                >
                                    <div className="space-y-1.5">
                                        <Label htmlFor="rejection_reason">
                                            Alasan Penolakan (wajib jika
                                            ditolak)
                                        </Label>
                                        <textarea
                                            id="rejection_reason"
                                            rows={3}
                                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                            placeholder="Contoh: Mutasi rekening tidak ditemukan atau nominal tidak sesuai."
                                            value={
                                                rejectForm.data.rejection_reason
                                            }
                                            onChange={(e) =>
                                                rejectForm.setData(
                                                    'rejection_reason',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                rejectForm.errors
                                                    .rejection_reason
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        className="w-full"
                                        disabled={rejectForm.processing}
                                    >
                                        <XCircle className="mr-2 size-4" />
                                        {rejectForm.processing
                                            ? 'Menolak...'
                                            : 'Tolak Pesanan'}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    {(order.invoice || order.delivery_note) && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Dokumen Resmi
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {order.invoice?.download_url && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="w-full justify-start"
                                    >
                                        <a href={order.invoice.download_url}>
                                            <FileDown className="mr-2 size-4" />
                                            Unduh Invoice (
                                            {order.invoice.invoice_number})
                                        </a>
                                    </Button>
                                )}
                                {order.delivery_note?.download_url && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="w-full justify-start"
                                    >
                                        <a
                                            href={
                                                order.delivery_note.download_url
                                            }
                                        >
                                            <FileDown className="mr-2 size-4" />
                                            Unduh Surat Jalan (
                                            {order.delivery_note.note_number})
                                        </a>
                                    </Button>
                                )}
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </div>
    );
}

AdminOrderShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Pesanan Masuk', href: adminOrdersIndex() },
        { title: 'Detail Pesanan', href: adminOrdersShow(1) },
    ],
};
