import { ClipboardList, LayoutGrid } from 'lucide-react';
import { dashboard } from '@/routes/admin';
import { index as adminOrdersIndex } from '@/routes/admin/orders';
import type { NavItem } from '@/types';

// Module navigation pattern (ADR-002): Admin dashboard menu items live here.
export const adminNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Pesanan Masuk',
        href: adminOrdersIndex(),
        icon: ClipboardList,
    },
];
