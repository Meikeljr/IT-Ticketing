import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import {
    RecentTickets,
    StatusBreakdown,
    StatusSummary,
    TicketsLink,
} from '@/components/ticket-summary';
import { Button } from '@/components/ui/button';
import { create as ticketCreate, index as ticketsIndex } from '@/routes/tickets';
import type { StatusCount, TicketSummary } from '@/types';

type Props = {
    statusCounts: StatusCount[];
    totals: { all: number; active: number };
    recentTickets: TicketSummary[];
};

export default function UserDashboard({
    statusCounts,
    totals,
    recentTickets,
}: Props) {
    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Dashboard"
                        description="Ringkasan laporan IT milik Anda."
                    />
                    <div className="flex flex-wrap items-center gap-3">
                        <Button asChild>
                            <Link href={ticketCreate()}>Buat Tiket</Link>
                        </Button>
                        <TicketsLink
                            href={ticketsIndex()}
                            label="Lihat tiket saya"
                        />
                    </div>
                </div>

                <StatusSummary statusCounts={statusCounts} totals={totals} />

                <StatusBreakdown statusCounts={statusCounts} />

                <RecentTickets
                    tickets={recentTickets}
                    emptyMessage="Anda belum membuat tiket."
                />
            </div>
        </>
    );
}

UserDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
    ],
};
