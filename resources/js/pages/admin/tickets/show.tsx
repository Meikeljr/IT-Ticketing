import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime, formatDuration, formatFileSize } from '@/lib/utils';
import {
    activities as adminTicketActivities,
    destroy as adminTicketDestroy,
    index as adminTicketsIndex,
    priority as adminTicketPriority,
    resolve as adminTicketResolve,
    status as adminTicketStatus,
} from '@/routes/admin/tickets';
import type {
    TicketActivityItem,
    TicketAttachmentItem,
    TicketChoice,
    TicketDetail,
    TicketOption,
    TicketRatingItem,
    TicketResolutionItem,
    TicketSlaSummary,
    TicketStatusHistoryItem,
} from '@/types';

type Props = {
    ticket: TicketDetail;
    availableStatuses: TicketChoice[];
    canResolve: boolean;
    priorities: TicketChoice[];
    itPersonnel: TicketOption[];
    activities: TicketActivityItem[];
    activityTypes: TicketChoice[];
    visibilities: TicketChoice[];
    resolutions: TicketResolutionItem[];
    statusHistories: TicketStatusHistoryItem[];
    attachments: TicketAttachmentItem[];
    rating: TicketRatingItem | null;
    sla: TicketSlaSummary;
};

const activityTypeLabels: Record<string, string> = {
    troubleshooting: 'Troubleshooting',
    note: 'Catatan',
    update: 'Pembaruan',
};

const slaStatusPresentation: Record<
    TicketSlaSummary['status'],
    { label: string; className: string }
> = {
    met: {
        label: 'Terpenuhi',
        className:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    },
    not_met: {
        label: 'Tidak terpenuhi',
        className: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    },
    within: {
        label: 'Dalam SLA',
        className:
            'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    },
};

export default function AdminTicketShow({
    ticket,
    availableStatuses,
    canResolve,
    priorities,
    itPersonnel,
    activities,
    activityTypes,
    visibilities,
    resolutions,
    statusHistories,
    attachments,
    rating,
    sla,
}: Props) {
    const currentSlaStatus = slaStatusPresentation[sla.status];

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
                    <Form
                        {...adminTicketDestroy.form(ticket.id)}
                        onBefore={() =>
                            window.confirm(
                                `Hapus tiket ${ticket.ticket_number}? Tiket, lampiran, riwayat, dan seluruh log notifikasinya akan dihapus permanen.`,
                            )
                        }
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Hapus Tiket
                            </Button>
                        )}
                    </Form>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Informasi Tiket</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <Info label="Pelapor" value={ticket.creator?.name} />
                        <Info
                            label="Email pelapor"
                            value={ticket.creator?.email}
                        />
                        <Info label="Kategori" value={ticket.category} />
                        <Info label="Departemen" value={ticket.department} />
                        <Info
                            label="Lokasi"
                            value={ticket.location_text ?? null}
                        />
                        <Info
                            label="Dibuat"
                            value={formatDateTime(ticket.created_at)}
                        />
                        <Info
                            label="Waktu mulai"
                            value={formatDateTime(ticket.started_at ?? null)}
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
                        <CardTitle>SLA</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <Info
                            label="Laporan masuk"
                            value={formatDateTime(sla.reported_at)}
                        />
                        <Info
                            label="Waktu selesai"
                            value={
                                sla.completed_at
                                    ? formatDateTime(sla.completed_at)
                                    : 'Belum selesai'
                            }
                        />
                        <Info
                            label="Durasi total"
                            value={formatDuration(sla.duration_minutes)}
                        />
                        <div className="flex items-center">
                            <span
                                className={`rounded-full px-2 py-0.5 text-xs font-medium ${currentSlaStatus.className}`}
                            >
                                {currentSlaStatus.label}
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Kelola Tiket</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-6 lg:grid-cols-2">
                        <div className="space-y-3">
                            <p className="text-sm font-medium">Ubah status</p>
                            {availableStatuses.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada transisi status yang tersedia.
                                </p>
                            ) : (
                                <Form
                                    {...adminTicketStatus.form(ticket.id)}
                                    onBefore={() =>
                                        window.confirm(
                                            'Ubah status tiket ini? Perubahan akan dicatat pada riwayat status.',
                                        )
                                    }
                                    className="space-y-3"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="status">
                                                    Status baru
                                                </Label>
                                                <select
                                                    id="status"
                                                    name="status"
                                                    defaultValue={
                                                        availableStatuses[0]
                                                            .value
                                                    }
                                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                >
                                                    {availableStatuses.map(
                                                        (status) => (
                                                            <option
                                                                key={
                                                                    status.value
                                                                }
                                                                value={
                                                                    status.value
                                                                }
                                                            >
                                                                {status.label}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <InputError
                                                    message={errors.status}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="note">
                                                    Catatan status (opsional)
                                                </Label>
                                                <textarea
                                                    id="note"
                                                    name="note"
                                                    rows={2}
                                                    maxLength={1000}
                                                    placeholder="Catatan internal untuk perubahan status."
                                                    className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                />
                                                <InputError
                                                    message={errors.note}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {processing && <Spinner />}
                                                Perbarui Status
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </div>

                        <div className="space-y-3">
                            <p className="text-sm font-medium">
                                Ubah prioritas
                            </p>
                            <Form
                                {...adminTicketPriority.form(ticket.id)}
                                onBefore={() =>
                                    window.confirm('Ubah prioritas tiket ini?')
                                }
                                className="space-y-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="priority">
                                                Prioritas baru
                                            </Label>
                                            <select
                                                key={ticket.priority ?? 'empty'}
                                                id="priority"
                                                name="priority"
                                                required
                                                defaultValue={
                                                    ticket.priority ?? ''
                                                }
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                <option value="" disabled>
                                                    Pilih prioritas
                                                </option>
                                                {priorities.map((priority) => (
                                                    <option
                                                        key={priority.value}
                                                        value={priority.value}
                                                    >
                                                        {priority.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.priority}
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Perbarui Prioritas
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Deskripsi Masalah</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm whitespace-pre-line">
                            {ticket.description}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Informasi Perangkat/Aset</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm whitespace-pre-line">
                            {ticket.asset_information ??
                                'Tidak ada informasi aset.'}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Penyelesaian</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        {canResolve ? (
                            <Form
                                {...adminTicketResolve.form(ticket.id)}
                                onBefore={() =>
                                    window.confirm(
                                        'Tandai tiket sebagai selesai? Ringkasan penyelesaian akan dicatat.',
                                    )
                                }
                                resetOnSuccess={['resolution_notes']}
                                className="space-y-4 rounded-lg border p-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <p className="text-sm font-medium">
                                            Catat penyelesaian dan tandai
                                            Resolved
                                        </p>
                                        <div className="grid gap-2 sm:max-w-sm">
                                            <Label htmlFor="resolved_by">
                                                Personel penyelesai
                                            </Label>
                                            <select
                                                id="resolved_by"
                                                name="resolved_by"
                                                required
                                                defaultValue={
                                                    itPersonnel[0]?.id ?? ''
                                                }
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                <option value="" disabled>
                                                    Pilih personel
                                                </option>
                                                {itPersonnel.map((person) => (
                                                    <option
                                                        key={person.id}
                                                        value={person.id}
                                                    >
                                                        {person.name}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.resolved_by}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="resolution_notes">
                                                Ringkasan penyelesaian
                                            </Label>
                                            <textarea
                                                id="resolution_notes"
                                                name="resolution_notes"
                                                required
                                                rows={3}
                                                maxLength={5000}
                                                placeholder="Jelaskan solusi yang diterapkan agar dapat dilihat pelapor."
                                                className="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            />
                                            <InputError
                                                message={
                                                    errors.resolution_notes
                                                }
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={
                                                processing ||
                                                itPersonnel.length === 0
                                            }
                                        >
                                            {processing && <Spinner />}
                                            Selesaikan Tiket
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Tiket berstatus {ticket.status_label}.
                                Penyelesaian hanya dapat dicatat saat tiket
                                masih aktif.
                            </p>
                        )}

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
                                                {formatDateTime(
                                                    resolution.resolved_at,
                                                )}
                                            </span>
                                            {resolution.personnel && (
                                                <span>
                                                    {resolution.personnel}
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-sm whitespace-pre-line">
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
                                        className="space-y-1 text-sm"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span>
                                                {history.old_status_label ===
                                                null
                                                    ? `Status awal: ${history.new_status_label}`
                                                    : `${history.old_status_label} → ${history.new_status_label}`}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(
                                                    history.created_at,
                                                )}
                                            </span>
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            Diubah oleh{' '}
                                            {history.changed_by ?? '-'}
                                            {history.note
                                                ? ` · ${history.note}`
                                                : ''}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Aktivitas</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        {activities.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada aktivitas.
                            </p>
                        ) : (
                            <ol className="space-y-4">
                                {activities.map((activity) => (
                                    <li
                                        key={activity.id}
                                        className="space-y-1 border-l-2 border-primary/40 pl-4"
                                    >
                                        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                            <span>
                                                {formatDateTime(
                                                    activity.created_at,
                                                )}
                                            </span>
                                            <span className="font-medium text-foreground">
                                                {activityTypeLabels[
                                                    activity.activity_type
                                                ] ?? activity.activity_type}
                                            </span>
                                            <span
                                                className={
                                                    activity.visibility ===
                                                    'internal'
                                                        ? 'rounded-full bg-amber-100 px-2 py-0.5 text-amber-800 dark:bg-amber-950 dark:text-amber-200'
                                                        : 'rounded-full bg-sky-100 px-2 py-0.5 text-sky-800 dark:bg-sky-950 dark:text-sky-200'
                                                }
                                            >
                                                {activity.visibility_label ??
                                                    (activity.visibility ===
                                                    'internal'
                                                        ? 'Internal'
                                                        : 'Publik')}
                                            </span>
                                            {activity.personnel && (
                                                <span>
                                                    {activity.personnel}
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-sm whitespace-pre-line">
                                            {activity.description}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}

                        <Form
                            {...adminTicketActivities.form(ticket.id)}
                            resetOnSuccess={['description']}
                            className="space-y-4 rounded-lg border p-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <p className="text-sm font-medium">
                                        Tambah aktivitas
                                    </p>
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <div className="grid gap-2">
                                            <Label htmlFor="activity_type">
                                                Jenis aktivitas
                                            </Label>
                                            <select
                                                id="activity_type"
                                                name="activity_type"
                                                required
                                                defaultValue={
                                                    activityTypes[0]
                                                        ?.value ?? 'note'
                                                }
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                {activityTypes.map((type) => (
                                                    <option
                                                        key={type.value}
                                                        value={type.value}
                                                    >
                                                        {type.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.activity_type}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="visibility">
                                                Visibilitas
                                            </Label>
                                            <select
                                                id="visibility"
                                                name="visibility"
                                                required
                                                defaultValue="public"
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                {visibilities.map(
                                                    (visibility) => (
                                                        <option
                                                            key={
                                                                visibility.value
                                                            }
                                                            value={
                                                                visibility.value
                                                            }
                                                        >
                                                            {
                                                                visibility.label
                                                            }
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={errors.visibility}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="it_personnel_id">
                                                Personel IT (opsional)
                                            </Label>
                                            <select
                                                id="it_personnel_id"
                                                name="it_personnel_id"
                                                defaultValue=""
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                <option value="">
                                                    Tanpa personel
                                                </option>
                                                {itPersonnel.map(
                                                    (person) => (
                                                        <option
                                                            key={person.id}
                                                            value={person.id}
                                                        >
                                                            {person.name}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={errors.it_personnel_id}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            Deskripsi aktivitas
                                        </Label>
                                        <textarea
                                            id="description"
                                            name="description"
                                            required
                                            rows={3}
                                            maxLength={5000}
                                            placeholder="Tulis catatan internal atau pembaruan untuk pelapor."
                                            className="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        />
                                        <InputError
                                            message={errors.description}
                                        />
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />}
                                        Tambah Aktivitas
                                    </Button>
                                </>
                            )}
                        </Form>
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

                {rating && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Penilaian User</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            <p className="text-sm font-medium">
                                {rating.rating} dari 5
                                {rating.user_name
                                    ? ` · ${rating.user_name}`
                                    : ''}
                            </p>
                            {rating.comment && (
                                <p className="text-sm text-muted-foreground">
                                    {rating.comment}
                                </p>
                            )}
                            <p className="text-xs text-muted-foreground">
                                Dinilai pada {formatDateTime(rating.created_at)}
                            </p>
                        </CardContent>
                    </Card>
                )}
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
