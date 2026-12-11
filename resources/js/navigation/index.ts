import { adminNavItems } from '@/navigation/admin';
import { catalogNavItems } from '@/navigation/catalog';
import type { AuthPermissions, NavItem } from '@/types';

// Aggregates per-module navigation items based on authorization permissions (ADR-002).
export function getMainNavItems(can?: AuthPermissions): NavItem[] {
    if (!can?.accessAdmin) {
        return [];
    }

    return [...adminNavItems, ...catalogNavItems];
}
