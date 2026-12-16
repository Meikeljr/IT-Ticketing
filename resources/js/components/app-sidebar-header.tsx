import { router, usePage } from '@inertiajs/react';
import { ChevronDown, Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { index as adminTicketsIndex } from '@/routes/admin/tickets';
import { index as ticketsIndex } from '@/routes/tickets';
import type { Auth } from '@/types';

/**
 * Bilah atas melayang: pencarian tiket di kiri dan menu profil di kanan.
 * Tidak ada lonceng notifikasi (design.md §4.2).
 */
export function AppSidebarHeader() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const getInitials = useInitials();
    const isAdmin = auth.user.role === 'admin';
    const page = usePage();

    const currentSearch = new URL(
        page.url,
        'http://localhost',
    ).searchParams.get('search');
    const [search, setSearch] = useState(currentSearch ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const route = isAdmin ? adminTicketsIndex : ticketsIndex;

        router.get(
            route.url({
                query: {
                    search: search.trim() || undefined,
                    status: 'all',
                },
            }),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <header className="sticky top-3 z-30 flex items-center gap-3">
            <SidebarTrigger
                aria-label="Buka menu navigasi"
                className="size-11 shrink-0 rounded-2xl bg-white/70 shadow-sm backdrop-blur-md dark:bg-white/10"
            />

            <form
                onSubmit={submit}
                role="search"
                className="glass-panel flex h-13 min-w-0 flex-1 items-center gap-2.5 rounded-[18px] px-3.5 md:max-w-md"
            >
                <Search
                    aria-hidden="true"
                    className="size-[18px] shrink-0 text-meta"
                />
                <label htmlFor="global-search" className="sr-only">
                    {isAdmin ? 'Cari semua tiket' : 'Cari tiket saya'}
                </label>
                <input
                    id="global-search"
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder={
                        isAdmin ? 'Cari semua tiket...' : 'Cari tiket saya...'
                    }
                    className="h-full min-w-0 flex-1 bg-transparent text-sm text-ink placeholder:text-quiet focus:outline-none"
                />
            </form>

            <div className="ml-auto flex shrink-0 items-center">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            aria-label="Menu profil"
                            className="glass-panel flex h-13 items-center gap-2.5 rounded-[18px] pr-3.5 pl-1.5 transition-colors hover:bg-white/90 dark:hover:bg-white/10"
                        >
                            <Avatar className="size-10">
                                <AvatarFallback className="bg-primary/12 text-sm font-semibold text-primary">
                                    {getInitials(auth.user.name)}
                                </AvatarFallback>
                            </Avatar>
                            <span className="hidden text-left leading-tight sm:grid">
                                <span className="max-w-40 truncate text-sm font-semibold text-ink">
                                    {auth.user.name}
                                </span>
                                <span className="max-w-40 truncate text-[11px] text-meta">
                                    {isAdmin
                                        ? auth.user.email
                                        : (auth.department ?? 'Umum')}
                                </span>
                            </span>
                            <ChevronDown
                                aria-hidden="true"
                                className="hidden size-4 text-meta sm:block"
                            />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        className="w-60 rounded-2xl p-1.5"
                    >
                        <UserMenuContent user={auth.user} />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    );
}
