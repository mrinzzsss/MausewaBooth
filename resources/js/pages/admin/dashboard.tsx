import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { dashboard } from '@/routes/admin';

export default function AdminDashboard() {
    return (
        <div className="p-6">
            <Head title="Dashboard Admin" />

            <Heading
                title="Dashboard Admin"
                description="Ringkasan operasional MAUSEWABOOTH akan ditampilkan di sini (FR-21)."
            />
        </div>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
