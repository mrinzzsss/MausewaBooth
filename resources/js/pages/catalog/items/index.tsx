import { Head, router, useForm } from '@inertiajs/react';
import {
    ImageOff,
    Package,
    Pencil,
    Plus,
    Power,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import ItemController from '@/actions/App/Http/Controllers/Catalog/ItemController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatRupiah } from '@/lib/format';
import { index as itemsIndex } from '@/routes/catalog/items';
import type { CatalogCategory, CatalogItem } from '@/types';

type ItemFilters = {
    search: string;
    category_id: number | null;
    status: 'all' | 'active' | 'inactive';
};

type Props = {
    items: CatalogItem[];
    categories: CatalogCategory[];
    filters: ItemFilters;
};

type ItemFormData = {
    category_id: string;
    name: string;
    description: string;
    price_per_day: string;
    total_stock: string;
    photo: File | null;
    remove_photo: boolean;
};

function sanitizeDigits(value: string): string {
    return value.replace(/\D/g, '');
}

function formatNumericInput(digits: string): string {
    if (digits === '') {
        return '';
    }

    return new Intl.NumberFormat('id-ID').format(Number(digits));
}

export default function ItemsIndex({ items, categories, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<CatalogItem | null>(null);
    const [toggleTarget, setToggleTarget] = useState<CatalogItem | null>(null);
    const [photoPreviewUrl, setPhotoPreviewUrl] = useState<string | null>(null);

    const form = useForm<ItemFormData>({
        category_id: '',
        name: '',
        description: '',
        price_per_day: '',
        total_stock: '0',
        photo: null,
        remove_photo: false,
    });

    useEffect(() => {
        setSearch(filters.search);
    }, [filters.search]);

    useEffect(() => {
        return () => {
            if (photoPreviewUrl !== null) {
                URL.revokeObjectURL(photoPreviewUrl);
            }
        };
    }, [photoPreviewUrl]);

    function applyFilters(next: Partial<ItemFilters>) {
        const merged: ItemFilters = {
            search: next.search ?? search,
            category_id:
                next.category_id !== undefined
                    ? next.category_id
                    : filters.category_id,
            status: next.status ?? filters.status,
        };

        const query: Record<string, string | number> = {};

        if (merged.search.trim() !== '') {
            query.search = merged.search.trim();
        }
        if (merged.category_id !== null) {
            query.category_id = merged.category_id;
        }
        if (merged.status !== 'all') {
            query.status = merged.status;
        }

        router.get(itemsIndex.url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function handleSearchSubmit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters({ search });
    }

    function resetFilters() {
        setSearch('');
        router.get(
            itemsIndex.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function clearPhotoPreview() {
        if (photoPreviewUrl !== null) {
            URL.revokeObjectURL(photoPreviewUrl);
            setPhotoPreviewUrl(null);
        }
    }

    function openCreateDialog() {
        clearPhotoPreview();
        setEditingItem(null);
        form.setData({
            category_id: categories.length > 0 ? String(categories[0].id) : '',
            name: '',
            description: '',
            price_per_day: '',
            total_stock: '1',
            photo: null,
            remove_photo: false,
        });
        form.clearErrors();
        setDialogOpen(true);
    }

    function openEditDialog(item: CatalogItem) {
        clearPhotoPreview();
        setEditingItem(item);
        form.setData({
            category_id: String(item.category_id),
            name: item.name,
            description: item.description ?? '',
            price_per_day: String(item.price_per_day),
            total_stock: String(item.total_stock),
            photo: null,
            remove_photo: false,
        });
        form.clearErrors();
        setDialogOpen(true);
    }

    function handleDialogOpenChange(open: boolean) {
        setDialogOpen(open);
        if (!open) {
            clearPhotoPreview();
            form.clearErrors();
        }
    }

    function handlePhotoChange(event: React.ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0] ?? null;
        clearPhotoPreview();

        if (file !== null) {
            setPhotoPreviewUrl(URL.createObjectURL(file));
            form.setData((current) => ({
                ...current,
                photo: file,
                remove_photo: false,
            }));
        } else {
            form.setData('photo', null);
        }
    }

    function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editingItem === null) {
            form.transform((data) => ({
                category_id: Number(data.category_id),
                name: data.name,
                description: data.description,
                price_per_day: Number(sanitizeDigits(data.price_per_day)),
                total_stock: Number(sanitizeDigits(data.total_stock)),
                ...(data.photo !== null ? { photo: data.photo } : {}),
            }));

            form.post(ItemController.store.url(), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    handleDialogOpenChange(false);
                    form.reset();
                },
            });

            return;
        }

        // Laravel parses multipart file uploads on POST with _method=PUT.
        form.transform((data) => ({
            _method: 'put',
            category_id: Number(data.category_id),
            name: data.name,
            description: data.description,
            price_per_day: Number(sanitizeDigits(data.price_per_day)),
            total_stock: Number(sanitizeDigits(data.total_stock)),
            remove_photo: data.remove_photo ? 1 : 0,
            ...(data.photo !== null ? { photo: data.photo } : {}),
        }));

        form.post(ItemController.update.url(editingItem.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                handleDialogOpenChange(false);
                form.reset();
            },
        });
    }

    function confirmToggleActive() {
        if (toggleTarget === null) {
            return;
        }

        router.patch(
            ItemController.toggleActive.url(toggleTarget.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => setToggleTarget(null),
            },
        );
    }

    const hasActiveFilter =
        filters.search !== '' ||
        filters.category_id !== null ||
        filters.status !== 'all';

    const displayedPreview =
        photoPreviewUrl ??
        (!form.data.remove_photo ? (editingItem?.photo_url ?? null) : null);

    return (
        <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">
            <Head title="Kelola Barang" />

            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <Heading
                    title="Kelola Barang"
                    description="Tambah, ubah data, atau nonaktifkan unit booth dan backdrop pada katalog."
                />

                <Button
                    type="button"
                    onClick={openCreateDialog}
                    disabled={categories.length === 0}
                >
                    <Plus className="mr-1.5 size-4" />
                    Tambah Barang
                </Button>
            </div>

            {categories.length === 0 && (
                <p className="rounded-lg border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-warning">
                    Tambahkan minimal satu kategori terlebih dahulu sebelum
                    menambah barang.
                </p>
            )}

            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <form
                    onSubmit={handleSearchSubmit}
                    className="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center"
                >
                    <div className="relative flex-1 sm:max-w-xs">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama barang..."
                            className="pl-9"
                            aria-label="Cari nama barang"
                        />
                    </div>

                    <Select
                        value={
                            filters.category_id !== null
                                ? String(filters.category_id)
                                : 'all'
                        }
                        onValueChange={(value) =>
                            applyFilters({
                                category_id:
                                    value === 'all' ? null : Number(value),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-48"
                            aria-label="Filter kategori"
                        >
                            <SelectValue placeholder="Semua kategori" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Kategori</SelectItem>
                            {categories.map((category) => (
                                <SelectItem
                                    key={category.id}
                                    value={String(category.id)}
                                >
                                    {category.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                <div className="flex flex-wrap items-center gap-2">
                    <ToggleGroup
                        type="single"
                        variant="outline"
                        value={filters.status}
                        onValueChange={(value) => {
                            if (
                                value === 'all' ||
                                value === 'active' ||
                                value === 'inactive'
                            ) {
                                applyFilters({ status: value });
                            }
                        }}
                        aria-label="Filter status barang"
                    >
                        <ToggleGroupItem value="all">Semua</ToggleGroupItem>
                        <ToggleGroupItem value="active">Aktif</ToggleGroupItem>
                        <ToggleGroupItem value="inactive">
                            Nonaktif
                        </ToggleGroupItem>
                    </ToggleGroup>

                    {hasActiveFilter && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={resetFilters}
                        >
                            <RotateCcw className="mr-1 size-3.5" />
                            Reset
                        </Button>
                    )}
                </div>
            </div>

            {items.length === 0 ? (
                <Card className="flex flex-col items-center justify-center text-center text-muted-foreground">
                    <CardContent>
                        <div className="flex flex-col items-center py-6">
                            <Package className="mb-2 size-10 stroke-1 text-muted-foreground/60" />
                            <p className="font-medium text-foreground">
                                {hasActiveFilter
                                    ? 'Tidak ada barang yang cocok'
                                    : 'Belum ada barang di katalog'}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {hasActiveFilter
                                    ? 'Coba ubah kata kunci pencarian atau filter kategori/status.'
                                    : 'Mulai dengan menambahkan unit booth atau backdrop pertama.'}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            ) : (
                <div className="min-w-0 overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-160 border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-border bg-muted/50 text-xs font-medium text-muted-foreground">
                                <th className="px-4 py-3">Barang</th>
                                <th className="px-4 py-3">Kategori</th>
                                <th className="px-4 py-3">Harga / Hari</th>
                                <th className="px-4 py-3">Total Stok</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {items.map((item) => (
                                <tr
                                    key={item.id}
                                    className="transition-colors hover:bg-accent/40"
                                >
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-3">
                                            <div className="flex aspect-4/3 w-16 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-muted">
                                                {item.photo_url ? (
                                                    <img
                                                        src={item.photo_url}
                                                        alt={item.name}
                                                        loading="lazy"
                                                        className="size-full object-cover"
                                                    />
                                                ) : (
                                                    <ImageOff className="size-4 text-muted-foreground/60" />
                                                )}
                                            </div>
                                            <div className="min-w-0">
                                                <p className="truncate font-semibold text-foreground">
                                                    {item.name}
                                                </p>
                                                {item.description && (
                                                    <p className="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
                                                        {item.description}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge variant="outline">
                                            {item.category_name ?? '-'}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 font-semibold tabular-nums">
                                        {formatRupiah(item.price_per_day)}
                                    </td>
                                    <td className="px-4 py-3 tabular-nums">
                                        {item.total_stock} unit
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant={
                                                item.is_active
                                                    ? 'success'
                                                    : 'secondary'
                                            }
                                        >
                                            {item.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center justify-end gap-2">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    openEditDialog(item)
                                                }
                                            >
                                                <Pencil className="mr-1 size-3.5" />
                                                Ubah
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant={
                                                    item.is_active
                                                        ? 'destructive'
                                                        : 'secondary'
                                                }
                                                onClick={() =>
                                                    setToggleTarget(item)
                                                }
                                            >
                                                <Power className="mr-1 size-3.5" />
                                                {item.is_active
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan'}
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <Dialog open={dialogOpen} onOpenChange={handleDialogOpenChange}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Barang' : 'Tambah Barang'}
                        </DialogTitle>
                        <DialogDescription>
                            {editingItem
                                ? 'Perubahan data akan langsung tampil di katalog publik tanpa mengubah pesanan lama.'
                                : 'Isi informasi unit booth atau backdrop untuk ditampilkan di katalog publik.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="item-category">
                                Kategori{' '}
                                <span className="text-destructive">*</span>
                            </Label>
                            <Select
                                value={form.data.category_id}
                                onValueChange={(value) =>
                                    form.setData('category_id', value)
                                }
                            >
                                <SelectTrigger id="item-category">
                                    <SelectValue placeholder="Pilih kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    {categories.map((category) => (
                                        <SelectItem
                                            key={category.id}
                                            value={String(category.id)}
                                        >
                                            {category.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.category_id} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="item-name">
                                Nama Barang{' '}
                                <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="item-name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder="Contoh: Booth Standar 2x2"
                                maxLength={100}
                                required
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="item-description">Deskripsi</Label>
                            <Textarea
                                id="item-description"
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                                placeholder="Ukuran, kelengkapan, atau spesifikasi singkat unit..."
                                rows={3}
                            />
                            <InputError message={form.errors.description} />
                        </div>

                        <div className="grid items-start gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="item-price">
                                    Harga per Hari (Rp){' '}
                                    <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="item-price"
                                    type="text"
                                    inputMode="numeric"
                                    value={formatNumericInput(
                                        form.data.price_per_day,
                                    )}
                                    onChange={(e) =>
                                        form.setData(
                                            'price_per_day',
                                            sanitizeDigits(e.target.value),
                                        )
                                    }
                                    placeholder="500.000"
                                    className="tabular-nums"
                                    required
                                />
                                <InputError
                                    message={form.errors.price_per_day}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="item-stock">
                                    Total Stok (Unit){' '}
                                    <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="item-stock"
                                    type="text"
                                    inputMode="numeric"
                                    value={form.data.total_stock}
                                    onChange={(e) =>
                                        form.setData(
                                            'total_stock',
                                            sanitizeDigits(e.target.value),
                                        )
                                    }
                                    placeholder="5"
                                    className="tabular-nums"
                                    required
                                />
                                <InputError message={form.errors.total_stock} />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="item-photo">Foto Barang</Label>
                            <Input
                                id="item-photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={handlePhotoChange}
                            />
                            <p className="text-xs text-muted-foreground">
                                Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                            </p>
                            <InputError message={form.errors.photo} />

                            {displayedPreview && (
                                <div className="mt-1 aspect-4/3 w-40 overflow-hidden rounded-md border border-border bg-muted">
                                    <img
                                        src={displayedPreview}
                                        alt="Pratinjau foto barang"
                                        className="size-full object-cover"
                                    />
                                </div>
                            )}

                            {editingItem?.photo_url &&
                                form.data.photo === null && (
                                    <div className="mt-1 flex items-center gap-2">
                                        <Checkbox
                                            id="item-remove-photo"
                                            checked={form.data.remove_photo}
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    'remove_photo',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        <Label
                                            htmlFor="item-remove-photo"
                                            className="text-xs font-normal text-muted-foreground"
                                        >
                                            Hapus foto saat ini
                                        </Label>
                                    </div>
                                )}
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => handleDialogOpenChange(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {editingItem ? 'Simpan Perubahan' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={toggleTarget !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setToggleTarget(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {toggleTarget?.is_active
                                ? 'Nonaktifkan Barang?'
                                : 'Aktifkan Kembali Barang?'}
                        </DialogTitle>
                        <DialogDescription>
                            {toggleTarget?.is_active
                                ? `"${toggleTarget.name}" akan disembunyikan dari katalog publik. Riwayat pesanan dan stok terkunci yang sudah ada tetap aman.`
                                : `"${toggleTarget?.name ?? ''}" akan kembali tampil di katalog publik.`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setToggleTarget(null)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant={
                                toggleTarget?.is_active
                                    ? 'destructive'
                                    : 'default'
                            }
                            onClick={confirmToggleActive}
                        >
                            {toggleTarget?.is_active
                                ? 'Nonaktifkan'
                                : 'Aktifkan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

ItemsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Barang',
            href: itemsIndex(),
        },
    ],
};
