import { Tag } from 'lucide-react';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import type { NavItem } from '@/types';

// Module navigation pattern (SETUP-10, ADR-002): Catalog menu items live here.
export const catalogNavItems: NavItem[] = [
    {
        title: 'Kategori',
        href: categoriesIndex(),
        icon: Tag,
    },
];
