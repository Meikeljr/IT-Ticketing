import { Head, Link, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    index as adminTicketsIndex,
    show as adminTicketShow,
} from '@/routes/admin/tickets';
import type { Paginated, TicketSummary } from '@/types';

type Props = {
    tickets: Paginated<TicketSummary>;
    filters: {
        status: string | null;
        search: string | null;
    };
    statuses: Array<{ value: string; label: string }>;
};

export default function AdminTicketsIndex({
    tickets,
    filters,
    statuses,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            adminTicketsIndex.url(),
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Semua Tiket" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Semua Tiket"
                    description="Seluruh tiket yang dilaporkan ke tim IT."
                />

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-3 sm:flex-row sm:items-end"
                >
                    <div className="flex flex-1 flex-col gap-1">
                        <label htmlFor="search" className="text-sm font-medium">
                            Cari nomor atau judul
                        </label>
                        <Input
                            id="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="IT-2026-000001"
                        />
                    </div>

                    <div className="flex flex-col gap-1 sm:w-48">
                        <label htmlFor="status" className="text-sm font-medium">
                            Status
                        </label>
                        <select
                            id="status"
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua status</option>
                            {statuses.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <Button type="submit">Terapkan</Button>
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full min-w-[720px] text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nomor</th>
                                <th className="px-4 py-3 font-medium">Judul</th>
                                <th className="px-4 py-3 font-medium">
                                    Pelapor
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Kategori
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Prioritas
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {tickets.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        Tidak ada tiket yang cocok.
                                    </td>
                                </tr>
                            ) : (
                                tickets.data.map((ticket) => (
                                    <tr key={ticket.id}>
                                        <td className="px-4 py-3 font-mono text-xs">
                                            <Link
                                                href={adminTicketShow(ticket.id)}
                                                className="text-primary underline-offset-4 hover:underline"
                                            >
                                                {ticket.ticket_number}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={adminTicketShow(ticket.id)}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {ticket.title}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            {ticket.creator ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {ticket.category ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <TicketPriorityBadge
                                                priority={ticket.priority}
                                                label={ticket.priority_label}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <TicketStatusBadge
                                                status={ticket.status}
                                                label={ticket.status_label}
                                            />
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination pagination={tickets} />
            </div>
        </>
    );
}

function Pagination({ pagination }: { pagination: Paginated<unknown> }) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className="flex flex-wrap items-center gap-1"
            aria-label="Pagination"
        >
            {pagination.links.map((link, index) =>
                link.url ? (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll
                        className={`rounded-md border px-3 py-1 text-sm ${
                            link.active
                                ? 'bg-primary text-primary-foreground'
                                : ''
                        }`}
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ) : (
                    <span
                        key={index}
                        className="rounded-md border px-3 py-1 text-sm text-muted-foreground opacity-50"
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ),
            )}
        </nav>
    );
}

AdminTicketsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Semua Tiket',
            href: adminTicketsIndex(),
        },
    ],
};
