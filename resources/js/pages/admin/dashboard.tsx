import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import {
    RecentTickets,
    StatusBreakdown,
    StatusSummary,
    TicketsLink,
} from '@/components/ticket-summary';
import { index as adminTicketsIndex } from '@/routes/admin/tickets';
import type { StatusCount, TicketSummary } from '@/types';

type Props = {
    statusCounts: StatusCount[];
    totals: { all: number; active: number };
    recentTickets: TicketSummary[];
};

export default function AdminDashboard({
    statusCounts,
    totals,
    recentTickets,
}: Props) {
    return (
        <>
            <Head title="Dashboard Admin" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Dashboard Admin"
                        description="Ringkasan seluruh tiket yang masuk ke tim IT."
                    />
                    <TicketsLink
                        href={adminTicketsIndex()}
                        label="Lihat semua tiket"
                    />
                </div>

                <StatusSummary statusCounts={statusCounts} totals={totals} />

                <StatusBreakdown statusCounts={statusCounts} />

                <RecentTickets
                    tickets={recentTickets}
                    emptyMessage="Belum ada tiket yang masuk."
                />
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
    ],
};
