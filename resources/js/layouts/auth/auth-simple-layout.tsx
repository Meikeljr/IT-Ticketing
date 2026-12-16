import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 p-5 md:p-8">
            <div className="w-full max-w-md animate-in duration-300 fade-in-0 slide-in-from-bottom-2">
                <div className="glass-panel flex flex-col gap-7 p-6 md:p-8">
                    <div className="flex flex-col items-center gap-4 text-center">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-3"
                        >
                            <AppLogoIcon className="size-12 rounded-2xl" />
                            <span className="text-base font-bold tracking-[-0.01em] text-ink">
                                IT Support Hub
                            </span>
                        </Link>

                        <div className="space-y-1.5">
                            <h1 className="text-2xl font-bold tracking-[-0.02em] text-ink">
                                {title}
                            </h1>
                            {description && (
                                <p className="text-sm text-body">
                                    {description}
                                </p>
                            )}
                        </div>
                    </div>

                    {children}
                </div>
            </div>
        </div>
    );
}
