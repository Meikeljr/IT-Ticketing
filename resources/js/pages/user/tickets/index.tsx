import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, Plus, Search, Ticket } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Pagination } from '@/components/pagination';
import { TableSkeleton } from '@/components/table-skeleton';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import { cn, formatDateTime } from '@/lib/utils';
import {
    create as ticketCreate,
    index as ticketsIndex,
    show as ticketShow,
} from '@/routes/tickets';
import type { Paginated, TicketSummary } from '@/types';

type Props = {
    tickets: Paginated<TicketSummary>;
    filters: {
        status: 'active' | 'completed' | 'all';
        search: string | null;
    };
};

const tabs: { value: Props['filters']['status']; label: string }[] = [
    { value: 'active', label: 'Aktif' },
    { value: 'completed', label: 'Selesai' },
    { value: 'all', label: 'Semua' },
];

const emptyMessages: Record<Props['filters']['status'], string> = {
    active: 'Tidak ada tiket aktif. Semua laporan Anda sudah selesai.',
    completed: 'Belum ada tiket yang selesai.',
    all: 'Anda belum membuat tiket.',
};

export default function UserTicketsIndex({ tickets, filters }: Props) {
    const isLoading = useInertiaLoading();
    const [search, setSearch] = useState(filters.search ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            ticketsIndex.url(),
            {
                status:
                    filters.status === 'active' ? undefined : filters.status,
                search: search.trim() || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Tiket Saya" />

            <div className="flex flex-1 flex-col gap-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-[-0.02em] text-ink">
                            Tiket Saya
                        </h1>
                        <p className="mt-0.5 text-sm text-body">
                            Laporan IT yang Anda buat beserta statusnya.
                        </p>
                    </div>
                    <Button
                        asChild
                        className="brand-gradient rounded-xl text-white shadow-sm"
                    >
                        <Link href={ticketCreate()}>
                            <Plus aria-hidden="true" className="size-4" />
                            Buat Tiket
                        </Link>
                    </Button>
                </div>

                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div
                        role="tablist"
                        aria-label="Filter tiket"
                        className="flex flex-wrap gap-1.5"
                    >
                        {tabs.map((tab) => {
                            const active = filters.status === tab.value;

                            return (
                                <Link
                                    key={tab.value}
                                    href={ticketsIndex({
                                        query: {
                                            status:
                                                tab.value === 'active'
                                                    ? undefined
                                                    : tab.value,
                                            search: filters.search ?? undefined,
                                        },
                                    })}
                                    role="tab"
                                    aria-selected={active}
                                    preserveScroll
                                    className={cn(
                                        'rounded-full border px-3.5 py-1.5 text-[13px] font-medium transition-colors duration-200',
                                        active
                                            ? 'border-primary/30 bg-primary/10 text-primary'
                                            : 'border-border bg-white/70 text-body hover:border-primary/25 hover:text-ink dark:bg-white/5',
                                    )}
                                >
                                    {tab.label}
                                </Link>
                            );
                        })}
                    </div>

                    <form
                        onSubmit={submit}
                        role="search"
                        className="flex h-11 w-full items-center gap-2.5 rounded-2xl border border-border bg-white px-3.5 shadow-sm md:max-w-64 dark:bg-white/5"
                    >
                        <Search
                            aria-hidden="true"
                            className="size-4 shrink-0 text-meta"
                        />
                        <label htmlFor="ticket-search" className="sr-only">
                            Cari tiket saya
                        </label>
                        <input
                            id="ticket-search"
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nomor atau judul"
                            className="min-w-0 flex-1 bg-transparent text-sm text-ink placeholder:text-quiet focus:outline-none"
                        />
                    </form>
                </div>

                {isLoading ? (
                    <div className="rounded-2xl border border-border bg-card">
                        <table className="w-full">
                            <tbody>
                                <TableSkeleton columns={1} />
                            </tbody>
                        </table>
                    </div>
                ) : tickets.data.length === 0 ? (
                    <div className="glass-panel flex flex-col items-center gap-3 px-6 py-12 text-center">
                        <span
                            aria-hidden="true"
                            className="flex size-12 items-center justify-center rounded-full bg-primary/10 text-primary"
                        >
                            <Ticket className="size-6" />
                        </span>
                        <p className="max-w-sm text-sm text-body">
                            {emptyMessages[filters.status]}
                        </p>
                        {filters.search && (
                            <p className="text-xs text-meta">
                                Tidak ada hasil untuk “{filters.search}”.
                            </p>
                        )}
                    </div>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {tickets.data.map((ticket) => (
                            <li key={ticket.id}>
                                <Link
                                    href={ticketShow(ticket.id)}
                                    className="glass-card group flex items-start gap-4 p-4 md:p-5"
                                >
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-mono text-[11px] text-meta">
                                                #{ticket.ticket_number}
                                            </span>
                                            <TicketStatusBadge
                                                status={ticket.status}
                                                label={ticket.status_label}
                                            />
                                        </div>
                                        <p className="mt-1.5 truncate text-[15px] font-semibold text-ink">
                                            {ticket.title}
                                        </p>
                                        <p className="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-meta">
                                            <span>
                                                {ticket.category ??
                                                    'Tanpa kategori'}
                                            </span>
                                            {ticket.department && (
                                                <>
                                                    <span aria-hidden="true">
                                                        •
                                                    </span>
                                                    <span>
                                                        {ticket.department}
                                                    </span>
                                                </>
                                            )}
                                            <span aria-hidden="true">•</span>
                                            <span>
                                                {formatDateTime(
                                                    ticket.created_at,
                                                )}
                                            </span>
                                        </p>
                                    </div>

                                    <ArrowRight
                                        aria-hidden="true"
                                        className="mt-1 size-4 shrink-0 text-quiet transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-primary"
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination pagination={tickets} />
            </div>
        </>
    );
}
