import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import { TableSkeleton } from '@/components/table-skeleton';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import {
    create as ticketCreate,
    index as ticketsIndex,
    show as ticketShow,
} from '@/routes/tickets';
import type { Paginated, TicketSummary } from '@/types';

type Props = {
    tickets: Paginated<TicketSummary>;
};

export default function UserTicketsIndex({ tickets }: Props) {
    const isLoading = useInertiaLoading();

    return (
        <>
            <Head title="Tiket Saya" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Tiket Saya"
                        description="Laporan IT yang Anda buat beserta statusnya."
                    />
                    <Button asChild>
                        <Link href={ticketCreate()}>Buat Tiket</Link>
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table
                        className="w-full min-w-[640px] text-sm"
                        aria-busy={isLoading}
                    >
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nomor</th>
                                <th className="px-4 py-3 font-medium">Judul</th>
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
                            {isLoading ? (
                                <TableSkeleton columns={5} />
                            ) : tickets.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        Anda belum membuat tiket.
                                    </td>
                                </tr>
                            ) : (
                                tickets.data.map((ticket) => (
                                    <tr
                                        key={ticket.id}
                                        className="transition-colors duration-150 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-3 font-mono text-xs">
                                            <Link
                                                href={ticketShow(ticket.id)}
                                                className="text-primary underline-offset-4 hover:underline"
                                            >
                                                {ticket.ticket_number}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={ticketShow(ticket.id)}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {ticket.title}
                                            </Link>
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

UserTicketsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Tiket Saya',
            href: ticketsIndex(),
        },
    ],
};
