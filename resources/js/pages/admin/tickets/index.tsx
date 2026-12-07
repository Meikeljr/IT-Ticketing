import { Head, Link, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/utils';
import {
    create as adminTicketsCreate,
    index as adminTicketsIndex,
    show as adminTicketShow,
} from '@/routes/admin/tickets';
import type {
    Paginated,
    TicketChoice,
    TicketOption,
    TicketSummary,
} from '@/types';

type Props = {
    tickets: Paginated<TicketSummary>;
    filters: {
        status: string | null;
        priority: string | null;
        category_id: string | null;
        department_id: string | null;
        date_from: string | null;
        date_to: string | null;
        search: string | null;
    };
    statuses: TicketChoice[];
    priorities: TicketChoice[];
    categories: TicketOption[];
    departments: TicketOption[];
};

export default function AdminTicketsIndex({
    tickets,
    filters,
    statuses,
    priorities,
    categories,
    departments,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [priority, setPriority] = useState(filters.priority ?? '');
    const [categoryId, setCategoryId] = useState(filters.category_id ?? '');
    const [departmentId, setDepartmentId] = useState(
        filters.department_id ?? '',
    );
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            adminTicketsIndex.url(),
            {
                search: search || undefined,
                status: status || undefined,
                priority: priority || undefined,
                category_id: categoryId || undefined,
                department_id: departmentId || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setPriority('');
        setCategoryId('');
        setDepartmentId('');
        setDateFrom('');
        setDateTo('');

        router.get(
            adminTicketsIndex.url(),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Semua Tiket" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Semua Tiket"
                        description="Seluruh tiket yang dilaporkan ke tim IT."
                    />
                    <Button asChild>
                        <Link href={adminTicketsCreate()}>
                            Buat Tiket (laporan langsung)
                        </Link>
                    </Button>
                </div>

                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-xl border bg-card p-4 text-card-foreground sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div className="flex flex-col gap-1 sm:col-span-2">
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

                    <div className="flex flex-col gap-1">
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

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="priority"
                            className="text-sm font-medium"
                        >
                            Prioritas
                        </label>
                        <select
                            id="priority"
                            value={priority}
                            onChange={(event) =>
                                setPriority(event.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua prioritas</option>
                            {priorities.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="category_id"
                            className="text-sm font-medium"
                        >
                            Kategori
                        </label>
                        <select
                            id="category_id"
                            value={categoryId}
                            onChange={(event) =>
                                setCategoryId(event.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua kategori</option>
                            {categories.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="department_id"
                            className="text-sm font-medium"
                        >
                            Departemen
                        </label>
                        <select
                            id="department_id"
                            value={departmentId}
                            onChange={(event) =>
                                setDepartmentId(event.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua departemen</option>
                            {departments.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="date_from"
                            className="text-sm font-medium"
                        >
                            Dari tanggal
                        </label>
                        <Input
                            id="date_from"
                            type="date"
                            value={dateFrom}
                            onChange={(event) =>
                                setDateFrom(event.target.value)
                            }
                        />
                    </div>

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="date_to"
                            className="text-sm font-medium"
                        >
                            Sampai tanggal
                        </label>
                        <Input
                            id="date_to"
                            type="date"
                            value={dateTo}
                            onChange={(event) => setDateTo(event.target.value)}
                        />
                    </div>

                    <div className="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-4">
                        <Button type="submit">Terapkan</Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={resetFilters}
                        >
                            Reset
                        </Button>
                    </div>
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full min-w-[880px] text-sm">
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
                                    Departemen
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Prioritas
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Dibuat
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {tickets.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={8}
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
                                            {ticket.department ?? '-'}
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
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {formatDateTime(ticket.created_at)}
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
