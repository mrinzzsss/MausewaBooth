import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import TenantLayout from '@/layouts/tenant-layout';
import { formatRupiah } from '@/lib/format';
import { store as storePayment } from '@/routes/orders/payment';
import type { OrderData } from '@/types/order';

type OrderPaymentProps = {
    order: OrderData;
    canUploadPayment: boolean;
};

const paymentStatusLabels: Record<string, string> = {
    pending: 'Menunggu Validasi',
    valid: 'Valid (Lunas)',
    rejected: 'Ditolak',
};

export default function OrderPayment({
    order,
    canUploadPayment,
}: OrderPaymentProps) {
    const form = useForm<{
        amount: string;
        sender_name: string;
        sender_bank: string;
        transferred_at: string;
        proof: File | null;
    }>({
        amount: String(order.total_price),
        sender_name: '',
        sender_bank: '',
        transferred_at: new Date().toISOString().slice(0, 10),
        proof: null,
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        form.post(storePayment(order.id).url, {
            forceFormData: true,
        });
    };

    return (
        <TenantLayout
            title={`Pembayaran ${order.code}`}
            subtitle="Transfer lunas sesuai total tagihan, lalu unggah foto bukti transfer."
        >
            <Head title={`Pembayaran ${order.code}`} />

            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">
                        Ringkasan Pesanan
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-muted-foreground">Acara</span>
                        <span className="font-medium">{order.event_name}</span>
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-muted-foreground">
                            Tanggal Sewa
                        </span>
                        <span>
                            {order.start_date} s/d {order.end_date}
                        </span>
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-muted-foreground">
                            Setup & Teardown
                        </span>
                        <span>
                            {order.setup_date} s/d {order.teardown_date}
                        </span>
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border pt-2 text-base font-semibold">
                        <span>Total Tagihan (Lunas)</span>
                        <span>{formatRupiah(order.total_price)}</span>
                    </div>
                </CardContent>
            </Card>

            {order.payment ? (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between pb-3">
                        <CardTitle className="text-base">
                            Bukti Transfer Terunggah
                        </CardTitle>
                        <Badge variant="secondary">
                            {paymentStatusLabels[order.payment.status] ??
                                order.payment.status}
                        </Badge>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="text-muted-foreground">
                                Nominal
                            </span>
                            <span className="font-medium">
                                {formatRupiah(order.payment.amount)}
                            </span>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="text-muted-foreground">
                                Pengirim
                            </span>
                            <span>
                                {order.payment.sender_name} (
                                {order.payment.sender_bank})
                            </span>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="text-muted-foreground">
                                Tanggal Transfer
                            </span>
                            <span>{order.payment.transferred_at}</span>
                        </div>
                        {order.payment.proof_url && (
                            <div className="pt-2">
                                <a
                                    href={order.payment.proof_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                                >
                                    Lihat Foto Bukti Transfer
                                </a>
                            </div>
                        )}
                    </CardContent>
                </Card>
            ) : canUploadPayment ? (
                <form onSubmit={handleSubmit} className="space-y-4">
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                Unggah Bukti Transfer
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="amount">
                                    Nominal Transfer (Rp)
                                </Label>
                                <Input
                                    id="amount"
                                    type="number"
                                    min={1}
                                    value={form.data.amount}
                                    onChange={(e) =>
                                        form.setData('amount', e.target.value)
                                    }
                                    required
                                />
                                <p className="text-xs text-muted-foreground">
                                    Harus sama persis dengan total tagihan:{' '}
                                    {formatRupiah(order.total_price)}
                                </p>
                                <InputError message={form.errors.amount} />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="sender_name">
                                        Nama Pemilik Rekening Pengirim
                                    </Label>
                                    <Input
                                        id="sender_name"
                                        value={form.data.sender_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'sender_name',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Contoh: Budi Santoso"
                                        required
                                    />
                                    <InputError
                                        message={form.errors.sender_name}
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="sender_bank">
                                        Bank Pengirim
                                    </Label>
                                    <Input
                                        id="sender_bank"
                                        value={form.data.sender_bank}
                                        onChange={(e) =>
                                            form.setData(
                                                'sender_bank',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Contoh: BCA / Mandiri / BRI"
                                        required
                                    />
                                    <InputError
                                        message={form.errors.sender_bank}
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="transferred_at">
                                    Tanggal Transfer
                                </Label>
                                <Input
                                    id="transferred_at"
                                    type="date"
                                    value={form.data.transferred_at}
                                    onChange={(e) =>
                                        form.setData(
                                            'transferred_at',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.transferred_at}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="proof">
                                    Foto Bukti Transfer (JPG/PNG/WEBP, maks. 2
                                    MB)
                                </Label>
                                <Input
                                    id="proof"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(e) =>
                                        form.setData(
                                            'proof',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.proof} />
                            </div>
                        </CardContent>
                    </Card>

                    <Button
                        type="submit"
                        className="w-full"
                        disabled={form.processing}
                    >
                        {form.processing
                            ? 'Mengunggah Bukti...'
                            : 'Kirim Bukti Transfer'}
                    </Button>
                </form>
            ) : (
                <Card>
                    <CardContent className="py-5 text-sm text-muted-foreground">
                        Unggah bukti transfer tidak tersedia untuk status
                        pesanan saat ini.
                    </CardContent>
                </Card>
            )}
        </TenantLayout>
    );
}
