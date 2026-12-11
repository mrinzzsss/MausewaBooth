import { Head, Link, usePage } from '@inertiajs/react';
import { login, register } from '@/routes';
import type { Auth } from '@/types';

type PageProps = {
    auth: {
        user: Auth['user'] | null;
    };
};

export default function CatalogIndex() {
    const { auth } = usePage<PageProps>().props;

    return (
        <div className="min-h-screen bg-background p-6 text-foreground">
            <Head title="Katalog" />

            <div className="mx-auto max-w-5xl space-y-6">
                <header className="flex items-center justify-between border-b pb-4">
                    <h1 className="text-xl font-semibold">MAUSEWABOOTH</h1>
                    <nav className="flex items-center gap-4 text-sm">
                        {auth.user ? (
                            <span>{auth.user.name}</span>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="underline underline-offset-4"
                                >
                                    Masuk
                                </Link>
                                <Link
                                    href={register()}
                                    className="underline underline-offset-4"
                                >
                                    Daftar
                                </Link>
                            </>
                        )}
                    </nav>
                </header>

                <main>
                    <p className="text-sm text-muted-foreground">
                        Katalog publik booth dan backdrop akan ditampilkan di
                        sini (FR-05).
                    </p>
                </main>
            </div>
        </div>
    );
}
