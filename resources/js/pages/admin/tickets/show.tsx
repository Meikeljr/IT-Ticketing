import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime, formatDuration, formatFileSize } from '@/lib/utils';
import {
    activities as adminTicketActivities,
    assignments as adminTicketAssignments,
    destroy as adminTicketDestroy,
    index as adminTicketsIndex,
    priority as adminTicketPriority,
    resolve as adminTicketResolve,
    status as adminTicketStatus,
} from '@/routes/admin/tickets';
import type {
    TicketActivityItem,
    TicketAssignmentItem,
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
    activePersonnelIds: number[];
    assignments: TicketAssignmentItem[];
    activities: TicketActivityItem[];
    activityTypes: TicketChoice[];
    visibilities: TicketChoice[];
    resolutions: TicketResolutionItem[];
    statusHistories: TicketStatusHistoryItem[];
    attachments: TicketAttachmentItem[];
    rating: TicketRatingItem | null;
    sla: TicketSlaSummary;
};

const slaStatusPresentation: Record<
    TicketSlaSummary['status'],
    { label: string; className: string }
> = {
    met: {
        label: 'Terpenuhi',
        className: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    },
    not_met: {
        label: 'Tidak terpenuhi',
        className: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    },
    within: {
        label: 'Dalam SLA',
        className: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    },
};

export default function AdminTicketShow({
    ticket,
    availableStatuses,
    canResolve,
    priorities,
    itPersonnel,
    activePersonnelIds,
    assignments,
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
                                `Hapus tiket ${ticket.ticket_number}? Tiket, lampiran, dan riwayatnya akan dihapus permanen; notifikasi yang belum terkirim dibatalkan.`,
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
                        <Info label="Email pelapor" value={ticket.creator?.email} />
                        <Info label="Kategori" value={ticket.category} />
                        <Info label="Departemen" value={ticket.department} />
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
                                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                                                    className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                            <p className="text-sm font-medium">Ubah prioritas</p>
                            <Form
                                {...adminTicketPriority.form(ticket.id)}
                                onBefore={() =>
                                    window.confirm(
                                        'Ubah prioritas tiket ini?',
                                    )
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
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                    <CardContent className="space-y-6">
                        {itPersonnel.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada personel IT aktif.
                            </p>
                        ) : (
                            <Form
                                {...adminTicketAssignments.form(ticket.id)}
                                onBefore={() =>
                                    window.confirm(
                                        'Simpan perubahan penugasan personel?',
                                    )
                                }
                                className="space-y-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                            {itPersonnel.map((person) => (
                                                <label
                                                    key={person.id}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <Checkbox
                                                        name="personnel_ids[]"
                                                        value={person.id}
                                                        defaultChecked={activePersonnelIds.includes(
                                                            person.id,
                                                        )}
                                                    />
                                                    {person.name}
                                                </label>
                                            ))}
                                        </div>
                                        <InputError
                                            message={errors.personnel_ids}
                                        />
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Simpan Penugasan
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}

                        {assignments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada riwayat penugasan.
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
                                            {formatDateTime(
                                                assignment.assigned_at,
                                            )}
                                            {assignment.unassigned_at
                                                ? ` · dilepas ${formatDateTime(
                                                      assignment.unassigned_at,
                                                  )}`
                                                : ' · aktif'}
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
                    <CardContent className="space-y-6">
                        {itPersonnel.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Tambahkan personel IT aktif sebelum mencatat
                                aktivitas.
                            </p>
                        ) : (
                            <Form
                                {...adminTicketActivities.form(ticket.id)}
                                resetOnSuccess={['description']}
                                className="space-y-4 rounded-lg border p-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-4 sm:grid-cols-3">
                                            <div className="grid gap-2">
                                                <Label htmlFor="it_personnel_id">
                                                    Personel
                                                </Label>
                                                <select
                                                    id="it_personnel_id"
                                                    name="it_personnel_id"
                                                    required
                                                    defaultValue={
                                                        itPersonnel[0]?.id ?? ''
                                                    }
                                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                                >
                                                    {itPersonnel.map(
                                                        (person) => (
                                                            <option
                                                                key={person.id}
                                                                value={
                                                                    person.id
                                                                }
                                                            >
                                                                {person.name}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <InputError
                                                    message={
                                                        errors.it_personnel_id
                                                    }
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="activity_type">
                                                    Jenis aktivitas
                                                </Label>
                                                <select
                                                    id="activity_type"
                                                    name="activity_type"
                                                    required
                                                    defaultValue="troubleshooting"
                                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                                >
                                                    {activityTypes.map(
                                                        (type) => (
                                                            <option
                                                                key={type.value}
                                                                value={
                                                                    type.value
                                                                }
                                                            >
                                                                {type.label}
                                                            </option>
                                                        ),
                                                    )}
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
                                                    defaultValue="internal"
                                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                                                placeholder="Tuliskan tindakan atau pembaruan yang dilakukan."
                                                className="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                        )}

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
                                                {formatDateTime(
                                                    activity.created_at,
                                                )}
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
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                                                className="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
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
                                Tiket berstatus {ticket.status_label}. Buka
                                kembali tiket terlebih dahulu jika perlu
                                mencatat penyelesaian baru.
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
