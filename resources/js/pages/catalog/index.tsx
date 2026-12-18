import { Head, router } from '@inertiajs/react';
import { Package, Search, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import TenantLayout from '@/layouts/tenant-layout';
import { formatRupiah } from '@/lib/format';
import { index as catalogIndex } from '@/routes/catalog';
import type { BreadcrumbItem } from '@/types';
import type { CatalogCategory, CatalogItem } from '@/types/catalog';

type PublicCatalogFilters = {
    search: string;
    category_id: number | null;
};

type PublicCatalogProps = {
    items: CatalogItem[];
    categories: CatalogCategory[];
    filters: PublicCatalogFilters;
};

type CategorySection = {
    id: number;
    name: string;
    items: CatalogItem[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Katalog',
        href: catalogIndex(),
    },
];

export default function CatalogIndex({
    items,
    categories,
    filters,
}: PublicCatalogProps) {
    const [search, setSearch] = useState(filters.search);

    const activeCategoryId = filters.category_id;
    const totalActiveItems = useMemo(
        () => categories.reduce((sum, cat) => sum + cat.items_count, 0),
        [categories],
    );

    const groupedSections = useMemo<CategorySection[]>(() => {
        const byCategory = new Map<number, CatalogItem[]>();

        for (const item of items) {
            const list = byCategory.get(item.category_id) ?? [];
            list.push(item);
            byCategory.set(item.category_id, list);
        }

        const sections: CategorySection[] = [];

        for (const category of categories) {
            const categoryItems = byCategory.get(category.id);
            if (categoryItems && categoryItems.length > 0) {
                sections.push({
                    id: category.id,
                    name: category.name,
                    items: categoryItems,
                });
            }
        }

        return sections;
    }, [categories, items]);

    const applyFilters = (
        nextSearch: string,
        nextCategoryId: number | null,
    ) => {
        const query: Record<string, string | number> = {};
        const trimmedSearch = nextSearch.trim();

        if (trimmedSearch !== '') {
            query.search = trimmedSearch;
        }

        if (nextCategoryId !== null) {
            query.category_id = nextCategoryId;
        }

        router.get(catalogIndex(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleSearchSubmit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyFilters(search, activeCategoryId);
    };

    const handleSelectCategory = (categoryId: number | null) => {
        applyFilters(search, categoryId);
    };

    const handleResetFilters = () => {
        setSearch('');
        applyFilters('', null);
    };

    const hasActiveFilter =
        filters.search.trim() !== '' || activeCategoryId !== null;

    return (
        <TenantLayout breadcrumbs={breadcrumbs}>
            <Head title="Katalog" />

            <section className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight md:text-4xl">
                        Katalog Booth &amp; Backdrop
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Jelajahi unit booth dan backdrop aktif per kategori
                        lengkap dengan deskripsi dan harga sewa per hari.
                    </p>
                </div>

                <div className="space-y-4">
                    <form
                        onSubmit={handleSearchSubmit}
                        className="flex flex-col gap-2 sm:flex-row sm:items-center"
                    >
                        <div className="relative min-w-0 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nama booth atau backdrop..."
                                aria-label="Cari nama booth atau backdrop"
                                className="pl-9"
                            />
                        </div>
                        <div className="flex items-center gap-2">
                            <Button
                                type="submit"
                                className="flex-1 sm:flex-none"
                            >
                                Cari
                            </Button>
                            {hasActiveFilter && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={handleResetFilters}
                                    aria-label="Reset filter katalog"
                                >
                                    <X className="size-4" />
                                    Reset
                                </Button>
                            )}
                        </div>
                    </form>

                    {categories.length > 0 && (
                        <div
                            className="flex flex-wrap items-center gap-2"
                            role="group"
                            aria-label="Filter kategori"
                        >
                            <Button
                                type="button"
                                size="sm"
                                variant={
                                    activeCategoryId === null
                                        ? 'default'
                                        : 'outline'
                                }
                                className="rounded-full"
                                onClick={() => handleSelectCategory(null)}
                            >
                                Semua ({totalActiveItems})
                            </Button>
                            {categories.map((category) => (
                                <Button
                                    key={category.id}
                                    type="button"
                                    size="sm"
                                    variant={
                                        activeCategoryId === category.id
                                            ? 'default'
                                            : 'outline'
                                    }
                                    className="rounded-full"
                                    onClick={() =>
                                        handleSelectCategory(category.id)
                                    }
                                >
                                    {category.name} ({category.items_count})
                                </Button>
                            ))}
                        </div>
                    )}
                </div>

                {groupedSections.length === 0 ? (
                    <Card className="flex flex-col items-center justify-center text-center text-muted-foreground">
                        <CardContent className="flex flex-col items-center">
                            <Package className="mb-2 size-10 stroke-1 text-muted-foreground/60" />
                            <p className="font-medium text-foreground">
                                {hasActiveFilter
                                    ? 'Unit tidak ditemukan'
                                    : 'Belum ada unit tersedia'}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {hasActiveFilter
                                    ? 'Coba ubah kata kunci pencarian atau pilih kategori lain.'
                                    : 'Unit booth dan backdrop aktif akan segera tampil di halaman ini.'}
                            </p>
                            {hasActiveFilter && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="mt-4"
                                    onClick={handleResetFilters}
                                >
                                    Tampilkan semua unit
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-8">
                        {groupedSections.map((section, sectionIndex) => (
                            <div key={section.id} className="space-y-4">
                                {sectionIndex > 0 && <Separator />}

                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-2xl font-semibold tracking-tight md:text-3xl">
                                        {section.name}
                                    </h2>
                                    <Badge variant="outline">
                                        {section.items.length} unit
                                    </Badge>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    {section.items.map((item) => (
                                        <Card
                                            key={item.id}
                                            className="justify-between"
                                        >
                                            <CardHeader>
                                                <div className="mb-2 aspect-4/3 w-full overflow-hidden rounded-lg border border-border bg-muted">
                                                    {item.photo_url ? (
                                                        <img
                                                            src={item.photo_url}
                                                            alt={`Foto ${item.name}`}
                                                            loading="lazy"
                                                            className="size-full object-cover"
                                                        />
                                                    ) : (
                                                        <div className="flex size-full items-center justify-center text-muted-foreground/60">
                                                            <Package className="size-10 stroke-1" />
                                                        </div>
                                                    )}
                                                </div>

                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    {item.category_name && (
                                                        <Badge variant="outline">
                                                            {item.category_name}
                                                        </Badge>
                                                    )}
                                                    <span className="text-xs text-muted-foreground">
                                                        Stok: {item.total_stock}{' '}
                                                        unit
                                                    </span>
                                                </div>

                                                <CardTitle className="mt-1 text-base leading-snug font-semibold">
                                                    {item.name}
                                                </CardTitle>
                                            </CardHeader>

                                            <CardContent className="min-w-0 flex-1">
                                                <p className="line-clamp-3 text-sm text-muted-foreground">
                                                    {item.description ??
                                                        'Belum ada deskripsi untuk unit ini.'}
                                                </p>
                                            </CardContent>

                                            <CardFooter className="justify-between gap-2">
                                                <div className="min-w-0 flex-1 border-t border-border pt-4">
                                                    <p className="text-xs text-muted-foreground">
                                                        Harga sewa
                                                    </p>
                                                    <p className="text-base font-semibold text-foreground tabular-nums">
                                                        {formatRupiah(
                                                            item.price_per_day,
                                                        )}
                                                        <span className="text-xs font-normal text-muted-foreground">
                                                            {' '}
                                                            / hari
                                                        </span>
                                                    </p>
                                                </div>
                                            </CardFooter>
                                        </Card>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </section>
        </TenantLayout>
    );
}
