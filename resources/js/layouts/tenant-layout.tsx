import { Link, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    LayoutDashboard,
    LogIn,
    Moon,
    Package,
    PlusCircle,
    Sun,
    UserPlus,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { AppContent } from '@/components/app-content';
import AppLogo from '@/components/app-logo';
import { AppShell } from '@/components/app-shell';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Button } from '@/components/ui/button';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarTrigger,
    useSidebar,
} from '@/components/ui/sidebar';
import { useAppearance } from '@/hooks/use-appearance';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { login, register } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as catalogIndex } from '@/routes/catalog';
import { create as createOrder, index as ordersIndex } from '@/routes/orders';
import type { Auth, BreadcrumbItem, NavItem } from '@/types';

type TenantLayoutProps = {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    title?: string;
    subtitle?: string;
    extraNav?: ReactNode;
};

type TenantPageProps = {
    auth: {
        user: Auth['user'] | null;
        can?: Auth['can'];
    };
};

function TenantGuestFooter() {
    const { setOpenMobile } = useSidebar();

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton asChild tooltip={{ children: 'Masuk' }}>
                    <Link
                        href={login()}
                        onClick={() => setOpenMobile(false)}
                    >
                        <LogIn />
                        <span>Masuk</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem>
                <SidebarMenuButton asChild tooltip={{ children: 'Daftar' }}>
                    <Link
                        href={register()}
                        onClick={() => setOpenMobile(false)}
                    >
                        <UserPlus />
                        <span>Daftar</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}

// Public and tenant sidebar layout (variant="inset", 360px safe, Light & Dark Mode — DESIGN.md §3.1).
export default function TenantLayout({
    children,
    breadcrumbs = [],
    title,
    subtitle,
    extraNav,
}: TenantLayoutProps) {
    useFlashToast();

    const { auth } = usePage<TenantPageProps>().props;
    const { resolvedAppearance, updateAppearance } = useAppearance();

    const canAccessAdmin = Boolean(auth.can?.accessAdmin);
    const isTenant = Boolean(auth.user) && !canAccessAdmin;
    const isDark = resolvedAppearance === 'dark';

    const tenantNavItems: NavItem[] = [
        {
            title: 'Katalog',
            href: catalogIndex(),
            icon: Package,
        },
        ...(isTenant
            ? [
                  {
                      title: 'Pesanan Saya',
                      href: ordersIndex(),
                      icon: ClipboardList,
                  },
                  {
                      title: 'Buat Pesanan',
                      href: createOrder(),
                      icon: PlusCircle,
                  },
              ]
            : []),
        ...(canAccessAdmin
            ? [
                  {
                      title: 'Dashboard Admin',
                      href: adminDashboard(),
                      icon: LayoutDashboard,
                  },
              ]
            : []),
    ];

    const toggleAppearance = () => {
        updateAppearance(isDark ? 'light' : 'dark');
    };

    return (
        <AppShell variant="sidebar">
            <Sidebar collapsible="icon" variant="inset">
                <SidebarHeader>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton size="lg" asChild>
                                <Link href={catalogIndex()} prefetch>
                                    <AppLogo />
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarHeader>

                <SidebarContent>
                    <NavMain items={tenantNavItems} label="Menu" />
                </SidebarContent>

                <SidebarFooter>
                    {auth.user ? <NavUser /> : <TenantGuestFooter />}
                </SidebarFooter>
            </Sidebar>

            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6">
                    <div className="flex min-w-0 items-center gap-2">
                        <SidebarTrigger className="-ml-1" />
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>

                    <div className="flex items-center gap-2">
                        {extraNav}
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={toggleAppearance}
                            aria-label={
                                isDark
                                    ? 'Aktifkan mode terang'
                                    : 'Aktifkan mode gelap'
                            }
                            title={isDark ? 'Mode terang' : 'Mode gelap'}
                        >
                            {isDark ? (
                                <Sun className="size-4" />
                            ) : (
                                <Moon className="size-4" />
                            )}
                        </Button>
                    </div>
                </header>

                <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 px-4 py-6 md:px-6 md:py-8">
                    {(title || subtitle) && (
                        <div className="space-y-1">
                            {title && (
                                <h1 className="text-2xl font-semibold tracking-tight md:text-3xl">
                                    {title}
                                </h1>
                            )}
                            {subtitle && (
                                <p className="text-sm text-muted-foreground">
                                    {subtitle}
                                </p>
                            )}
                        </div>
                    )}
                    {children}
                </div>
            </AppContent>
        </AppShell>
    );
}
