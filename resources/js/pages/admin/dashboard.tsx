import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import {
    RecentTickets,
    StatusBreakdown,
    StatusSummary,
    TicketsLink,
} from '@/components/ticket-summary';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDuration } from '@/lib/utils';
import { index as reportsIndex } from '@/routes/admin/reports';
import { index as adminTicketsIndex } from '@/routes/admin/tickets';
import type {
    StatusCount,
    TicketMonthlyReport,
    TicketSummary,
} from '@/types';

type Props = {
    statusCounts: StatusCount[];
    totals: { all: number; active: number };
    recentTickets: TicketSummary[];
    monthlyReport: TicketMonthlyReport;
};

export default function AdminDashboard({
    statusCounts,
    totals,
    recentTickets,
    monthlyReport,
}: Props) {
    const responseAverage = monthlyReport.response.average_minutes;
    const resolutionAverage = monthlyReport.resolution.average_minutes;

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

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>
                            Statistik {monthlyReport.period.label}
                        </CardTitle>
                        <Link
                            href={reportsIndex()}
                            className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Buka laporan lengkap
                        </Link>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        <Stat
                            label="Tiket dibuat"
                            value={monthlyReport.totals.created.toString()}
                        />
                        <Stat
                            label="Tiket selesai"
                            value={monthlyReport.totals.resolved.toString()}
                        />
                        <Stat
                            label="Tiket aktif"
                            value={monthlyReport.totals.active.toString()}
                        />
                        <Stat
                            label="Rata-rata respons"
                            value={
                                responseAverage === null
                                    ? '-'
                                    : formatDuration(responseAverage)
                            }
                        />
                        <Stat
                            label="Rata-rata penyelesaian"
                            value={
                                resolutionAverage === null
                                    ? '-'
                                    : formatDuration(resolutionAverage)
                            }
                        />
                    </CardContent>
                </Card>

                <StatusBreakdown statusCounts={statusCounts} />

                <RecentTickets
                    tickets={recentTickets}
                    emptyMessage="Belum ada tiket yang masuk."
                />
            </div>
        </>
    );
}

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div className="space-y-1">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="text-lg font-semibold">{value}</p>
        </div>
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
