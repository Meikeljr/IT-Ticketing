import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { dashboard, login } from '@/routes';
import type { Auth } from '@/types';

export default function Welcome() {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Selamat Datang" />

            <div className="flex min-h-svh flex-col items-center justify-center p-5 md:p-8">
                <main className="glass-panel w-full max-w-xl space-y-6 p-6 sm:p-8">
                    <div className="space-y-3">
                        <AppLogoIcon className="size-12 rounded-2xl" />
                        <p className="text-xs font-semibold tracking-[0.08em] text-primary uppercase">
                            Internal
                        </p>
                        <h1 className="text-2xl font-bold tracking-[-0.02em] text-ink">
                            IT Support Hub
                        </h1>
                        <p className="text-sm leading-relaxed text-body">
                            Kanal resmi pelaporan kendala IT. Laporkan masalah,
                            pantau status, dan lihat hasil penyelesaian dalam
                            satu tempat.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-3">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="brand-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
                            >
                                Buka Aplikasi
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </Link>
                        ) : (
                            <Link
                                href={login()}
                                className="brand-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
                            >
                                Masuk
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </Link>
                        )}
                    </div>

                    <p className="border-t border-border/70 pt-4 text-xs text-meta">
                        Akun dibuat oleh tim IT. Hubungi admin bila Anda belum
                        memiliki akses.
                    </p>
                </main>
            </div>
        </>
    );
}
