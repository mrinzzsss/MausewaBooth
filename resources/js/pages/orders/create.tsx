import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useMemo } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import TenantLayout from '@/layouts/tenant-layout';
import { formatRupiah } from '@/lib/format';
import { store } from '@/routes/orders';
import type { CheckoutItem } from '@/types/order';

type OrderItemInput = {
    item_id: number;
    qty: number;
};

type CreateOrderProps = {
    items: CheckoutItem[];
};

function calculateEstimatedDays(startDate: string, endDate: string): number {
    if (!startDate || !endDate) {
        return 0;
    }

    const start = new Date(`${startDate}T00:00:00+07:00`);
    const end = new Date(`${endDate}T00:00:00+07:00`);

    if (
        Number.isNaN(start.getTime()) ||
        Number.isNaN(end.getTime()) ||
        end < start
    ) {
        return 0;
    }

    const diffMs = end.getTime() - start.getTime();

    return Math.floor(diffMs / 86_400_000) + 1;
}

export default function OrderCreate({ items }: CreateOrderProps) {
    const firstItemId = items[0]?.id ?? 0;

    const form = useForm<{
        event_name: string;
        setup_date: string;
        start_date: string;
        end_date: string;
        teardown_date: string;
        location_address: string;
        items: OrderItemInput[];
    }>({
        event_name: '',
        setup_date: '',
        start_date: '',
        end_date: '',
        teardown_date: '',
        location_address: '',
        items: firstItemId > 0 ? [{ item_id: firstItemId, qty: 1 }] : [],
    });

    const itemMap = useMemo(() => {
        const map = new Map<number, CheckoutItem>();
        items.forEach((item) => map.set(item.id, item));

        return map;
    }, [items]);

    const rentalDays = useMemo(
        () => calculateEstimatedDays(form.data.start_date, form.data.end_date),
        [form.data.start_date, form.data.end_date],
    );

    const estimatedTotal = useMemo(() => {
        if (rentalDays < 1) {
            return 0;
        }

        return form.data.items.reduce((sum, line) => {
            const item = itemMap.get(line.item_id);

            if (!item || line.qty < 1) {
                return sum;
            }

            return sum + item.price_per_day * line.qty * rentalDays;
        }, 0);
    }, [form.data.items, itemMap, rentalDays]);

    const handleAddRow = () => {
        if (firstItemId === 0) {
            return;
        }

        form.setData('items', [
            ...form.data.items,
            { item_id: firstItemId, qty: 1 },
        ]);
    };

    const handleRemoveRow = (index: number) => {
        form.setData(
            'items',
            form.data.items.filter((_, idx) => idx !== index),
        );
    };

    const handleUpdateRow = (index: number, patch: Partial<OrderItemInput>) => {
        form.setData(
            'items',
            form.data.items.map((row, idx) =>
                idx === index ? { ...row, ...patch } : row,
            ),
        );
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        form.post(store().url);
    };

    return (
        <TenantLayout
            title="Buat Pesanan"
            subtitle="Pilih booth atau backdrop, isi jadwal acara, lalu lanjutkan ke unggah bukti transfer."
        >
            <Head title="Buat Pesanan" />

            <form onSubmit={handleSubmit} className="space-y-5">
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            1. Pilih Barang
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {items.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada barang aktif di katalog.
                            </p>
                        ) : (
                            <>
                                {form.data.items.map((row, index) => (
                                    <div
                                        key={index}
                                        className="grid grid-cols-1 gap-3 rounded-lg border border-border p-3 sm:grid-cols-12"
                                    >
                                        <div className="space-y-1.5 sm:col-span-7">
                                            <Label htmlFor={`item-${index}`}>
                                                Barang
                                            </Label>
                                            <select
                                                id={`item-${index}`}
                                                value={row.item_id}
                                                onChange={(e) =>
                                                    handleUpdateRow(index, {
                                                        item_id: Number(
                                                            e.target.value,
                                                        ),
                                                    })
                                                }
                                                className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm text-foreground shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                            >
                                                {items.map((item) => (
                                                    <option
                                                        key={item.id}
                                                        value={item.id}
                                                    >
                                                        {item.name} —{' '}
                                                        {formatRupiah(
                                                            item.price_per_day,
                                                        )}
                                                        /hari
                                                    </option>
                                                ))}
                                            </select>
                                        </div>

                                        <div className="space-y-1.5 sm:col-span-3">
                                            <Label htmlFor={`qty-${index}`}>
                                                Jumlah
                                            </Label>
                                            <Input
                                                id={`qty-${index}`}
                                                type="number"
                                                min={1}
                                                value={row.qty}
                                                onChange={(e) =>
                                                    handleUpdateRow(index, {
                                                        qty: Math.max(
                                                            1,
                                                            Number(
                                                                e.target.value,
                                                            ) || 1,
                                                        ),
                                                    })
                                                }
                                            />
                                        </div>

                                        <div className="flex items-end sm:col-span-2">
                                            {form.data.items.length > 1 && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    className="w-full"
                                                    onClick={() =>
                                                        handleRemoveRow(index)
                                                    }
                                                >
                                                    Hapus
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                ))}

                                <Button
                                    type="button"
                                    variant="secondary"
                                    onClick={handleAddRow}
                                    className="w-full sm:w-auto"
                                >
                                    + Tambah Barang Lain
                                </Button>
                            </>
                        )}
                        <InputError message={form.errors.items} />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            2. Data Acara & Jadwal
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="event_name">Nama Acara</Label>
                            <Input
                                id="event_name"
                                value={form.data.event_name}
                                onChange={(e) =>
                                    form.setData('event_name', e.target.value)
                                }
                                placeholder="Contoh: Bazar Kampus 2026"
                                required
                            />
                            <InputError message={form.errors.event_name} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="setup_date">
                                    Tanggal Pemasangan (Setup)
                                </Label>
                                <Input
                                    id="setup_date"
                                    type="date"
                                    value={form.data.setup_date}
                                    onChange={(e) =>
                                        form.setData(
                                            'setup_date',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.setup_date} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="start_date">
                                    Tanggal Mulai Sewa
                                </Label>
                                <Input
                                    id="start_date"
                                    type="date"
                                    value={form.data.start_date}
                                    onChange={(e) =>
                                        form.setData(
                                            'start_date',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.start_date} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="end_date">
                                    Tanggal Selesai Sewa
                                </Label>
                                <Input
                                    id="end_date"
                                    type="date"
                                    value={form.data.end_date}
                                    onChange={(e) =>
                                        form.setData('end_date', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.end_date} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="teardown_date">
                                    Tanggal Pembongkaran (Teardown)
                                </Label>
                                <Input
                                    id="teardown_date"
                                    type="date"
                                    value={form.data.teardown_date}
                                    onChange={(e) =>
                                        form.setData(
                                            'teardown_date',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.teardown_date}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="location_address">
                                Alamat Lokasi Acara
                            </Label>
                            <textarea
                                id="location_address"
                                rows={3}
                                value={form.data.location_address}
                                onChange={(e) =>
                                    form.setData(
                                        'location_address',
                                        e.target.value,
                                    )
                                }
                                placeholder="Tuliskan alamat lengkap lokasi pemasangan"
                                required
                                className="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError
                                message={form.errors.location_address}
                            />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            3. Perkiraan Tagihan
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground">
                                Durasi sewa (tanggal setup & teardown gratis)
                            </span>
                            <span className="font-medium">
                                {rentalDays > 0 ? `${rentalDays} hari` : '-'}
                            </span>
                        </div>
                        <div className="flex items-center justify-between border-t border-border pt-2 text-base font-semibold">
                            <span>Perkiraan Total</span>
                            <span>{formatRupiah(estimatedTotal)}</span>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Total akhir dihitung ulang oleh sistem saat pesanan
                            disimpan. Stok baru dikunci setelah Admin/Owner
                            menyetujui pembayaran.
                        </p>
                    </CardContent>
                </Card>

                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing || items.length === 0}
                >
                    {form.processing ? 'Memproses Pesanan...' : 'Buat Pesanan'}
                </Button>
            </form>
        </TenantLayout>
    );
}
