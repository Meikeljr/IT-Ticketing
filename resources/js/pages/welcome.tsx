import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard, login } from '@/routes';
import type { Auth } from '@/types';

export default function Welcome() {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Selamat Datang" />

            <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-background p-6">
                <div aria-hidden="true" className="absolute inset-x-0 top-0 h-1 bg-primary" />
                <main className="w-full max-w-xl space-y-6 rounded-xl border border-primary/15 bg-card p-6 text-card-foreground shadow-sm sm:p-8">
                    <div className="space-y-2">
                        <p className="text-sm font-medium text-muted-foreground">
                            Internal
                        </p>
                        <h1 className="text-2xl font-semibold">
                            IT Ticketing System
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kanal resmi pelaporan kendala IT. Laporkan masalah,
                            pantau status, dan lihat hasil penyelesaian dalam
                            satu tempat.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-3">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                            >
                                Buka Dashboard
                            </Link>
                        ) : (
                            <Link
                                href={login()}
                                className="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                            >
                                Masuk
                            </Link>
                        )}
                    </div>

                    <p className="text-xs text-muted-foreground">
                        Akun dibuat oleh tim IT. Hubungi admin bila Anda belum
                        memiliki akses.
                    </p>
                </main>
            </div>
        </>
    );
}
