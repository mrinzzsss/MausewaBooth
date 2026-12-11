import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import CategoryController from '@/actions/App/Http/Controllers/Catalog/CategoryController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/catalog/categories';

// Inertia Page pattern (SETUP-10): receives whitelisted Resource props from CategoryController
// and submits mutations via Inertia useForm + Wayfinder actions.

type CategoryItem = {
    id: number;
    name: string;
    items_count: number;
};

type Props = {
    categories: CategoryItem[];
    errors?: Record<string, string>;
};

export default function CategoriesIndex({ categories, errors }: Props) {
    const [editingId, setEditingId] = useState<number | null>(null);

    const createForm = useForm({
        name: '',
    });

    const editForm = useForm({
        name: '',
    });

    function handleCreate(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        createForm.submit(CategoryController.store(), {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    }

    function startEditing(category: CategoryItem) {
        setEditingId(category.id);
        editForm.setData('name', category.name);
        editForm.clearErrors();
    }

    function handleUpdate(
        event: React.FormEvent<HTMLFormElement>,
        categoryId: number,
    ) {
        event.preventDefault();
        editForm.submit(CategoryController.update(categoryId), {
            preserveScroll: true,
            onSuccess: () => {
                setEditingId(null);
                editForm.reset();
            },
        });
    }

    function handleDelete(category: CategoryItem) {
        router.delete(CategoryController.destroy.url(category.id), {
            preserveScroll: true,
        });
    }

    return (
        <div className="space-y-6 p-6">
            <Head title="Kelola Kategori" />

            <Heading
                title="Kelola Kategori"
                description="Tambah, ubah nama, atau hapus kategori barang katalog."
            />

            <form
                onSubmit={handleCreate}
                className="flex max-w-md items-end gap-3"
            >
                <div className="grid flex-1 gap-2">
                    <Label htmlFor="category-name">Nama kategori baru</Label>
                    <Input
                        id="category-name"
                        name="name"
                        value={createForm.data.name}
                        onChange={(e) =>
                            createForm.setData('name', e.target.value)
                        }
                        placeholder="Contoh: Booth, Backdrop"
                        required
                    />
                    <InputError message={createForm.errors.name} />
                </div>

                <Button type="submit" disabled={createForm.processing}>
                    Tambah
                </Button>
            </form>

            {errors?.category && (
                <InputError message={errors.category} className="mt-2" />
            )}

            <div className="max-w-2xl divide-y rounded-md border">
                {categories.length === 0 ? (
                    <p className="p-4 text-sm text-muted-foreground">
                        Belum ada kategori.
                    </p>
                ) : (
                    categories.map((category) => (
                        <div
                            key={category.id}
                            className="flex items-center justify-between gap-4 p-4"
                        >
                            {editingId === category.id ? (
                                <form
                                    onSubmit={(e) =>
                                        handleUpdate(e, category.id)
                                    }
                                    className="flex flex-1 items-center gap-2"
                                >
                                    <div className="flex-1">
                                        <Input
                                            value={editForm.data.name}
                                            onChange={(e) =>
                                                editForm.setData(
                                                    'name',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={editForm.errors.name}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={editForm.processing}
                                    >
                                        Simpan
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => setEditingId(null)}
                                    >
                                        Batal
                                    </Button>
                                </form>
                            ) : (
                                <>
                                    <div>
                                        <p className="font-medium">
                                            {category.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {category.items_count} barang
                                        </p>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                startEditing(category)
                                            }
                                        >
                                            <Pencil className="mr-1 h-3.5 w-3.5" />
                                            Ubah
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="destructive"
                                            disabled={category.items_count > 0}
                                            onClick={() =>
                                                handleDelete(category)
                                            }
                                        >
                                            <Trash2 className="mr-1 h-3.5 w-3.5" />
                                            Hapus
                                        </Button>
                                    </div>
                                </>
                            )}
                        </div>
                    ))
                )}
            </div>
        </div>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Kategori',
            href: index(),
        },
    ],
};
