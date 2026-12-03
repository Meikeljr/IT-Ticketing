import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/utils';
import { index as adminTicketsIndex } from '@/routes/admin/tickets';
import type {
    TicketActivityItem,
    TicketAssignmentItem,
    TicketDetail,
    TicketResolutionItem,
    TicketStatusHistoryItem,
} from '@/types';

type Props = {
    ticket: TicketDetail;
    assignments: TicketAssignmentItem[];
    activities: TicketActivityItem[];
    resolutions: TicketResolutionItem[];
    statusHistories: TicketStatusHistoryItem[];
};

export default function AdminTicketShow({
    ticket,
    assignments,
    activities,
    resolutions,
    statusHistories,
}: Props) {
    return (
        <>
            <Head title={ticket.ticket_number} />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <Link
                        href={adminTicketsIndex()}
                        className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Kembali ke semua tiket
                    </Link>
                    <Heading
                        title={ticket.title}
                        description={`Nomor tiket ${ticket.ticket_number}`}
                    />
                    <div className="flex flex-wrap items-center gap-2">
                        <TicketStatusBadge
                            status={ticket.status}
                            label={ticket.status_label}
                        />
                        <TicketPriorityBadge
                            priority={ticket.priority}
                            label={ticket.priority_label}
                        />
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Informasi Tiket</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <Info label="Pelapor" value={ticket.creator?.name} />
                        <Info label="Email pelapor" value={ticket.creator?.email} />
                        <Info label="Kategori" value={ticket.category} />
                        <Info label="Lokasi/unit kerja" value={ticket.location} />
                        <Info
                            label="Dibuat"
                            value={formatDateTime(ticket.created_at)}
                        />
                        <Info
                            label="Diselesaikan"
                            value={formatDateTime(ticket.resolved_at)}
                        />
                        <Info
                            label="Ditutup"
                            value={formatDateTime(ticket.closed_at)}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Deskripsi Masalah</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="whitespace-pre-line text-sm">
                            {ticket.description}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Informasi Perangkat/Aset</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="whitespace-pre-line text-sm">
                            {ticket.asset_information ?? 'Tidak ada informasi aset.'}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Penugasan Personel</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {assignments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada personel yang ditugaskan.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {assignments.map((assignment) => (
                                    <li
                                        key={assignment.id}
                                        className="flex flex-col gap-1 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <span className="font-medium">
                                            {assignment.personnel ?? '-'}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {formatDateTime(assignment.assigned_at)}
                                            {assignment.unassigned_at
                                                ? ` · dilepas ${formatDateTime(assignment.unassigned_at)}`
                                                : ''}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Aktivitas</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {activities.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada aktivitas.
                            </p>
                        ) : (
                            <ol className="space-y-4">
                                {activities.map((activity) => (
                                    <li
                                        key={activity.id}
                                        className="border-l-2 border-primary/40 pl-4"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(activity.created_at)}
                                            </span>
                                            <VisibilityBadge
                                                visibility={activity.visibility}
                                                label={activity.visibility_label}
                                            />
                                            {activity.personnel && (
                                                <span className="text-xs text-muted-foreground">
                                                    {activity.personnel}
                                                </span>
                                            )}
                                        </div>
                                        <p className="whitespace-pre-line text-sm">
                                            {activity.description}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Penyelesaian</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {resolutions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada penyelesaian.
                            </p>
                        ) : (
                            <ol className="space-y-4">
                                {resolutions.map((resolution) => (
                                    <li
                                        key={resolution.id}
                                        className="space-y-1 border-l-2 border-emerald-400 pl-4"
                                    >
                                        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                            <span>
                                                {formatDateTime(resolution.resolved_at)}
                                            </span>
                                            {resolution.personnel && (
                                                <span>{resolution.personnel}</span>
                                            )}
                                        </div>
                                        <p className="whitespace-pre-line text-sm">
                                            {resolution.resolution_notes}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Riwayat Status</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {statusHistories.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada riwayat status.
                            </p>
                        ) : (
                            <ol className="space-y-3">
                                {statusHistories.map((history) => (
                                    <li key={history.id} className="space-y-1 text-sm">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span>
                                                {history.old_status_label === null
                                                    ? `Status awal: ${history.new_status_label}`
                                                    : `${history.old_status_label} → ${history.new_status_label}`}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(history.created_at)}
                                            </span>
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            Diubah oleh {history.changed_by ?? '-'}
                                            {history.note ? ` · ${history.note}` : ''}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Info({
    label,
    value,
}: {
    label: string;
    value: string | null | undefined;
}) {
    return (
        <div className="space-y-1">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="text-sm">{value ?? '-'}</p>
        </div>
    );
}

function VisibilityBadge({
    visibility,
    label,
}: {
    visibility?: string;
    label?: string;
}) {
    return (
        <span
            className={
                visibility === 'internal'
                    ? 'rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-200'
                    : 'rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
            }
        >
            {label ?? visibility ?? '-'}
        </span>
    );
}

AdminTicketShow.layout = {
    breadcrumbs: [
        {
            title: 'Semua Tiket',
            href: adminTicketsIndex(),
        },
        {
            title: 'Detail Tiket',
            href: '/admin/tickets',
        },
    ],
};
