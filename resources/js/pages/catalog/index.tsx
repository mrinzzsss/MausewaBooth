import { Head } from '@inertiajs/react';
import { Package } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import TenantLayout from '@/layouts/tenant-layout';
import { index as catalogIndex } from '@/routes/catalog';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Katalog',
        href: catalogIndex(),
    },
];

export default function CatalogIndex() {
    return (
        <TenantLayout breadcrumbs={breadcrumbs}>
            <Head title="Katalog" />

            <section className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight md:text-3xl">
                        Katalog Booth &amp; Backdrop
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Pilih unit booth atau backdrop dan cek ketersediaan
                        tanggal acara Anda.
                    </p>
                </div>

                <Card className="flex flex-col items-center justify-center text-center text-muted-foreground">
                    <CardContent className="flex flex-col items-center">
                        <Package className="mb-2 size-10 stroke-1 text-muted-foreground/60" />
                        <p className="font-medium text-foreground">
                            Katalog publik sedang disiapkan
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Daftar unit booth dan backdrop aktif akan
                            ditampilkan di halaman ini (FR-05).
                        </p>
                    </CardContent>
                </Card>
            </section>
        </TenantLayout>
    );
}
