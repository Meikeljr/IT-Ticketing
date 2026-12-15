import { Link, type InertiaLinkProps } from '@inertiajs/react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import type { StatusCount, TicketSummary } from '@/types';

export function StatusSummary({
    statusCounts,
    totals,
}: {
    statusCounts: StatusCount[];
    totals: { all: number; active: number };
}) {
    return (
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
            <Card className="card-hover border-primary/15">
                <CardHeader>
                    <CardDescription>Total Tiket</CardDescription>
                    <CardTitle className="text-3xl">{totals.all}</CardTitle>
                </CardHeader>
            </Card>
            <Card className="card-hover">
                <CardHeader>
                    <CardDescription>Tiket Aktif</CardDescription>
                    <CardTitle className="text-3xl">{totals.active}</CardTitle>
                </CardHeader>
            </Card>
            {statusCounts.slice(0, 2).map((status) => (
                <Card key={status.value} className="card-hover">
                    <CardHeader>
                        <CardDescription>{status.label}</CardDescription>
                        <CardTitle className="text-3xl">
                            {status.count}
                        </CardTitle>
                    </CardHeader>
                </Card>
            ))}
        </div>
    );
}

export function StatusBreakdown({
    statusCounts,
}: {
    statusCounts: StatusCount[];
}) {
    return (
        <div className="flex flex-wrap gap-3">
            {statusCounts.map((status) => (
                <div
                    key={status.value}
                    className="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-[background-color,border-color,translate] duration-150 ease-out hover:-translate-y-0.5 hover:border-primary/30 hover:bg-muted/40 motion-reduce:translate-y-0"
                >
                    <TicketStatusBadge
                        status={status.value}
                        label={status.label}
                    />
                    <span className="font-semibold">{status.count}</span>
                </div>
            ))}
        </div>
    );
}

export function RecentTickets({
    tickets,
    emptyMessage,
}: {
    tickets: TicketSummary[];
    emptyMessage: string;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Tiket Terbaru</CardTitle>
                <CardDescription>
                    Lima tiket yang terakhir dibuat.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {tickets.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {emptyMessage}
                    </p>
                ) : (
                    <ul className="divide-y">
                        {tickets.map((ticket) => (
                            <li
                                key={ticket.id}
                                className="-mx-2 flex flex-col gap-2 rounded-lg px-2 py-3 transition-colors duration-150 hover:bg-muted/40 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="min-w-0">
                                    <p className="font-mono text-xs text-muted-foreground">
                                        {ticket.ticket_number}
                                    </p>
                                    <p className="truncate font-medium">
                                        {ticket.title}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {ticket.category ?? '-'} ·{' '}
                                        {ticket.department ?? '-'}
                                    </p>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <TicketPriorityBadge
                                        priority={ticket.priority}
                                        label={ticket.priority_label}
                                    />
                                    <TicketStatusBadge
                                        status={ticket.status}
                                        label={ticket.status_label}
                                    />
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export function TicketsLink({
    href,
    label,
}: {
    href: NonNullable<InertiaLinkProps['href']>;
    label: string;
}) {
    return (
        <Link
            href={href}
            className="text-sm font-medium text-primary underline-offset-4 transition-colors duration-150 hover:text-primary/80 hover:underline"
        >
            {label}
        </Link>
    );
}
