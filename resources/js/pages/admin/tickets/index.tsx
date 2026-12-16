import { Head, Link, router } from '@inertiajs/react';
import { Download, Plus, Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Pagination } from '@/components/pagination';
import { TableSkeleton } from '@/components/table-skeleton';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import { cn, formatDate } from '@/lib/utils';
import {
    create as adminTicketsCreate,
    exportMethod as exportTickets,
    index as adminTicketsIndex,
    show as adminTicketShow,
} from '@/routes/admin/tickets';
import type {
    Paginated,
    StatusCountMap,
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
    statusCounts: StatusCountMap;
    priorities: TicketChoice[];
    categories: TicketOption[];
    departments: TicketOption[];
};

const statusChips: { value: string; label: string }[] = [
    { value: 'active', label: 'Aktif' },
    { value: 'open', label: 'Open' },
    { value: 'in_progress', label: 'In Progress' },
    { value: 'pending', label: 'Pending' },
    { value: 'resolved', label: 'Resolved' },
    { value: 'all', label: 'Semua' },
];

const selectClassName =
    'h-11 rounded-xl border border-input bg-background px-3 text-sm shadow-xs outline-none transition-[border-color,box-shadow] duration-200 hover:border-ring/50 focus-visible:border-ring focus-visible:ring-4 focus-visible:ring-ring/15';

export default function AdminTicketsIndex({
    tickets,
    filters,
    statusCounts,
    priorities,
    categories,
    departments,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [priority, setPriority] = useState(filters.priority ?? '');
    const [categoryId, setCategoryId] = useState(filters.category_id ?? '');
    const [departmentId, setDepartmentId] = useState(
        filters.department_id ?? '',
    );
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');
    const isLoading = useInertiaLoading();

    const activeStatus = filters.status ?? 'active';

    const buildQuery = (status: string) => ({
        search: search || undefined,
        status: status === 'active' ? undefined : status,
        priority: priority || undefined,
        category_id: categoryId || undefined,
        department_id: departmentId || undefined,
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        router.get(adminTicketsIndex.url(), buildQuery(activeStatus), {
            preserveState: true,
            replace: true,
        });
    };

    const applyStatus = (status: string) => {
        router.get(
            adminTicketsIndex.url(),
            {
                ...buildQuery(status),
                search: filters.search || undefined,
                priority: filters.priority || undefined,
                category_id: filters.category_id || undefined,
                department_id: filters.department_id || undefined,
                date_from: filters.date_from || undefined,
                date_to: filters.date_to || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setSearch('');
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
            <Head title="Antrean Tiket" />

            <div className="flex flex-1 flex-col gap-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-[-0.02em] text-ink">
                            Antrean Tiket
                        </h1>
                        <p className="mt-0.5 text-sm text-body">
                            Seluruh tiket yang dilaporkan ke tim IT.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            asChild
                            className="rounded-xl"
                        >
                            <a
                                href={exportTickets.url({
                                    query: buildQuery(activeStatus),
                                })}
                            >
                                <Download
                                    aria-hidden="true"
                                    className="size-4"
                                />
                                Ekspor Excel
                            </a>
                        </Button>
                        <Button
                            asChild
                            className="brand-gradient rounded-xl text-white shadow-sm"
                        >
                            <Link href={adminTicketsCreate()}>
                                <Plus aria-hidden="true" className="size-4" />
                                Buat Tiket
                            </Link>
                        </Button>
                    </div>
                </div>

                <div
                    role="group"
                    aria-label="Filter status antrean"
                    className="flex flex-wrap gap-1.5"
                >
                    {statusChips.map((chip) => {
                        const active = activeStatus === chip.value;

                        return (
                            <button
                                key={chip.value}
                                type="button"
                                onClick={() => applyStatus(chip.value)}
                                aria-pressed={active}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-[13px] transition-colors duration-200',
                                    active
                                        ? 'border-primary/30 bg-primary/10 font-semibold text-primary'
                                        : 'border-border bg-white/70 text-body hover:border-primary/25 hover:text-ink dark:bg-white/5',
                                )}
                            >
                                {chip.label}
                                <span
                                    className={cn(
                                        'rounded-full px-1.5 text-[11px] font-semibold tabular-nums',
                                        active
                                            ? 'bg-primary/15 text-primary'
                                            : 'bg-muted text-meta',
                                    )}
                                >
                                    {
                                        statusCounts[
                                            chip.value as keyof StatusCountMap
                                        ]
                                    }
                                </span>
                            </button>
                        );
                    })}
                </div>

                <form
                    onSubmit={submit}
                    className="glass-panel grid grid-cols-2 gap-3 p-4 lg:grid-cols-4"
                >
                    <div className="col-span-2 flex flex-col gap-1.5">
                        <label
                            htmlFor="search"
                            className="text-xs font-medium text-meta"
                        >
                            Cari nomor, judul, atau lokasi
                        </label>
                        <div className="flex h-11 items-center gap-2 rounded-xl border border-input bg-background px-3">
                            <Search
                                aria-hidden="true"
                                className="size-4 shrink-0 text-meta"
                            />
                            <Input
                                id="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Nomor, judul, atau lokasi"
                                className="h-full border-0 bg-transparent px-0 shadow-none focus-visible:ring-0"
                            />
                        </div>
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <label
                            htmlFor="priority"
                            className="text-xs font-medium text-meta"
                        >
                            Prioritas
                        </label>
                        <select
                            id="priority"
                            value={priority}
                            onChange={(event) =>
                                setPriority(event.target.value)
                            }
                            className={selectClassName}
                        >
                            <option value="">Semua prioritas</option>
                            {priorities.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <label
                            htmlFor="category_id"
                            className="text-xs font-medium text-meta"
                        >
                            Kategori
                        </label>
                        <select
                            id="category_id"
                            value={categoryId}
                            onChange={(event) =>
                                setCategoryId(event.target.value)
                            }
                            className={selectClassName}
                        >
                            <option value="">Semua kategori</option>
                            {categories.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="col-span-2 flex flex-col gap-1.5 sm:col-span-1">
                        <label
                            htmlFor="department_id"
                            className="text-xs font-medium text-meta"
                        >
                            Departemen
                        </label>
                        <select
                            id="department_id"
                            value={departmentId}
                            onChange={(event) =>
                                setDepartmentId(event.target.value)
                            }
                            className={selectClassName}
                        >
                            <option value="">Semua departemen</option>
                            {departments.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <label
                            htmlFor="date_from"
                            className="text-xs font-medium text-meta"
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
                            className="h-11 rounded-xl"
                        />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <label
                            htmlFor="date_to"
                            className="text-xs font-medium text-meta"
                        >
                            Sampai tanggal
                        </label>
                        <Input
                            id="date_to"
                            type="date"
                            value={dateTo}
                            onChange={(event) => setDateTo(event.target.value)}
                            className="h-11 rounded-xl"
                        />
                    </div>

                    <div className="col-span-2 flex flex-wrap items-center gap-2 lg:col-span-4">
                        <Button type="submit" className="rounded-xl">
                            Terapkan
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={resetFilters}
                            className="rounded-xl"
                        >
                            Reset
                        </Button>
                    </div>
                </form>

                <div className="solid-card overflow-hidden">
                    <div className="overflow-x-auto">
                        <table
                            className="w-full min-w-[920px] text-[12px] lg:min-w-0"
                            aria-busy={isLoading}
                        >
                            <thead className="bg-muted/60 text-left">
                                <tr>
                                    <th className="sticky left-0 z-20 border-r border-border bg-muted px-2 py-2.5 font-medium">
                                        Pelapor
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Departemen
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Lokasi
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Kategori
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Deskripsi Masalah
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Prioritas
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Status
                                    </th>
                                    <th className="px-2 py-2.5 font-medium">
                                        Dibuat
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {isLoading ? (
                                    <TableSkeleton columns={8} />
                                ) : tickets.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-4 py-10 text-center text-meta"
                                        >
                                            Tidak ada tiket yang cocok dengan
                                            filter ini.
                                        </td>
                                    </tr>
                                ) : (
                                    tickets.data.map((ticket) => (
                                        <tr
                                            key={ticket.id}
                                            className="group transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="sticky left-0 z-10 border-r border-border bg-card px-2 py-3 group-hover:bg-muted/40">
                                                <span
                                                    className="block whitespace-nowrap"
                                                    title={
                                                        ticket.creator ??
                                                        undefined
                                                    }
                                                >
                                                    {ticket.creator ?? '-'}
                                                </span>
                                            </td>
                                            <td className="px-2 py-3">
                                                <span
                                                    className="block whitespace-nowrap"
                                                    title={
                                                        ticket.department ??
                                                        undefined
                                                    }
                                                >
                                                    {ticket.department ?? '-'}
                                                </span>
                                            </td>
                                            <td className="px-2 py-3 text-meta">
                                                <span
                                                    className="block max-w-[4rem] truncate"
                                                    title={
                                                        ticket.location_text ??
                                                        undefined
                                                    }
                                                >
                                                    {ticket.location_text ??
                                                        '-'}
                                                </span>
                                            </td>
                                            <td className="px-2 py-3">
                                                <span className="block max-w-[5rem] truncate">
                                                    {ticket.category ?? '-'}
                                                </span>
                                            </td>
                                            <td className="px-2 py-3">
                                                <Link
                                                    href={adminTicketShow(
                                                        ticket.id,
                                                    )}
                                                    className="block max-w-[8rem] truncate font-medium text-ink underline-offset-4 hover:underline"
                                                    title={ticket.title}
                                                >
                                                    {ticket.title}
                                                </Link>
                                            </td>
                                            <td className="px-2 py-3">
                                                <TicketPriorityBadge
                                                    priority={ticket.priority}
                                                    label={
                                                        ticket.priority_label
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-3">
                                                <TicketStatusBadge
                                                    status={ticket.status}
                                                    label={ticket.status_label}
                                                />
                                            </td>
                                            <td className="px-2 py-3 text-[11px] whitespace-nowrap text-meta">
                                                {formatDate(ticket.created_at)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                <Pagination pagination={tickets} />
            </div>
        </>
    );
}
