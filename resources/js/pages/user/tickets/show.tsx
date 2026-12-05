import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime, formatFileSize } from '@/lib/utils';
import { index as ticketsIndex } from '@/routes/tickets';
import type {
    TicketActivityItem,
    TicketAttachmentItem,
    TicketDetail,
    TicketResolutionItem,
    TicketStatusHistoryItem,
} from '@/types';

type Props = {
    ticket: TicketDetail;
    activities: TicketActivityItem[];
    resolutions: TicketResolutionItem[];
    statusHistories: TicketStatusHistoryItem[];
    attachments: TicketAttachmentItem[];
};

export default function UserTicketShow({
    ticket,
    activities,
    resolutions,
    statusHistories,
    attachments,
}: Props) {
    return (
        <>
            <Head title={ticket.ticket_number} />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <Link
                        href={ticketsIndex()}
                        className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Kembali ke tiket saya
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
                        <CardTitle>Pembaruan</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {activities.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada pembaruan publik.
                            </p>
                        ) : (
                            <ol className="space-y-4">
                                {activities.map((activity) => (
                                    <li
                                        key={activity.id}
                                        className="border-l-2 border-primary/40 pl-4"
                                    >
                                        <p className="text-xs text-muted-foreground">
                                            {formatDateTime(activity.created_at)}
                                        </p>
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
                        <CardTitle>Ringkasan Penyelesaian</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {resolutions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada ringkasan penyelesaian.
                            </p>
                        ) : (
                            <ol className="space-y-4">
                                {resolutions.map((resolution) => (
                                    <li
                                        key={resolution.id}
                                        className="space-y-1 border-l-2 border-emerald-500 pl-4"
                                    >
                                        <p className="text-xs text-muted-foreground">
                                            {formatDateTime(
                                                resolution.resolved_at,
                                            )}
                                        </p>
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
                                    <li
                                        key={history.id}
                                        className="flex flex-col gap-1 text-sm sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <span>
                                            {history.old_status_label === null
                                                ? `Status awal: ${history.new_status_label}`
                                                : `${history.old_status_label} → ${history.new_status_label}`}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {formatDateTime(history.created_at)}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Lampiran</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {attachments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Tidak ada lampiran.
                            </p>
                        ) : (
                            <ul className="space-y-2">
                                {attachments.map((attachment) => (
                                    <li
                                        key={attachment.id}
                                        className="flex flex-col gap-1 text-sm sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <a
                                            href={attachment.url}
                                            className="font-medium text-primary underline-offset-4 hover:underline"
                                        >
                                            {attachment.original_name}
                                        </a>
                                        <span className="text-xs text-muted-foreground">
                                            {formatFileSize(attachment.size)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Info({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="space-y-1">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="text-sm">{value ?? '-'}</p>
        </div>
    );
}

UserTicketShow.layout = {
    breadcrumbs: [
        {
            title: 'Tiket Saya',
            href: ticketsIndex(),
        },
        {
            title: 'Detail Tiket',
            href: '/tickets',
        },
    ],
};
