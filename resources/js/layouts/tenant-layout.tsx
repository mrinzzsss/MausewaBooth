import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { login, register } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';
import { create as createOrder, index as ordersIndex } from '@/routes/orders';
import type { Auth } from '@/types';

type TenantLayoutProps = {
    children: ReactNode;
    title?: string;
    subtitle?: string;
    extraNav?: ReactNode;
};

type SharedProps = {
    auth: {
        user: Auth['user'] | null;
    };
    flash?: {
        toast?: {
            type: 'success' | 'error';
            message: string;
        };
    };
};

export default function TenantLayout({
    children,
    title,
    subtitle,
    extraNav,
}: TenantLayoutProps) {
    const { auth, flash } = usePage<SharedProps>().props;

    return (
        <div className="min-h-screen overflow-x-hidden bg-background text-foreground">
            <header className="sticky top-0 z-20 border-b border-border bg-card/95 backdrop-blur">
                <div className="mx-auto flex w-full max-w-4xl flex-wrap items-center justify-between gap-2 px-4 py-3">
                    <Link
                        href={catalogIndex()}
                        className="text-base font-bold tracking-tight text-foreground"
                    >
                        MAUSEWABOOTH
                    </Link>

                    <nav className="flex flex-wrap items-center gap-3 text-sm">
                        <Link
                            href={catalogIndex()}
                            className="text-muted-foreground transition-colors hover:text-foreground"
                        >
                            Katalog
                        </Link>
                        {auth.user ? (
                            <>
                                <Link
                                    href={ordersIndex()}
                                    className="text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    Pesanan Saya
                                </Link>
                                <Link
                                    href={createOrder()}
                                    className="text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    Buat Pesanan
                                </Link>
                                {extraNav}
                            </>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="text-muted-foreground underline underline-offset-4 hover:text-foreground"
                                >
                                    Masuk
                                </Link>
                                <Link
                                    href={register()}
                                    className="rounded-md bg-primary px-3 py-1.5 font-medium text-primary-foreground"
                                >
                                    Daftar
                                </Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto w-full max-w-4xl space-y-5 px-4 py-5">
                {flash?.toast && (
                    <div
                        role="status"
                        className={`rounded-lg border px-4 py-3 text-sm ${
                            flash.toast.type === 'error'
                                ? 'border-destructive/40 bg-destructive/10 text-destructive'
                                : 'border-primary/30 bg-primary/10 text-foreground'
                        }`}
                    >
                        {flash.toast.message}
                    </div>
                )}

                {(title || subtitle) && (
                    <div className="space-y-1">
                        {title && (
                            <h1 className="text-xl font-bold tracking-tight text-foreground sm:text-2xl">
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
            </main>
        </div>
    );
}
