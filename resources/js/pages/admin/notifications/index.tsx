import { Head, Link, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import { TableSkeleton } from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import { formatDateTime } from '@/lib/utils';
import {
    clear as clearNotifications,
    index as adminNotificationsIndex,
    retry as adminNotificationsRetry,
} from '@/routes/admin/notifications';
import { show as adminTicketShow } from '@/routes/admin/tickets';
import type { NotificationLogItem, Paginated, TicketChoice } from '@/types';

type Props = {
    logs: Paginated<NotificationLogItem>;
    filters: {
        status: string | null;
        event_type: string | null;
        search: string | null;
    };
    statuses: TicketChoice[];
    eventTypes: string[];
    counts: {
        pending: number;
        sent: number;
        failed: number;
    };
};

const EVENT_LABELS: Record<string, string> = {
    'ticket.created': 'Tiket baru dibuat',
};

export default function AdminNotificationsIndex({
    logs,
    filters,
    statuses,
    eventTypes,
    counts,
}: Props) {
    const [status, setStatus] = useState(filters.status ?? '');
    const [eventType, setEventType] = useState(filters.event_type ?? '');
    const [search, setSearch] = useState(filters.search ?? '');
    const isLoading = useInertiaLoading();
    const total = counts.pending + counts.sent + counts.failed;

    const submitFilters = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            adminNotificationsIndex.url(),
            {
                status: status || undefined,
                event_type: eventType || undefined,
                search: search || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setStatus('');
        setEventType('');
        setSearch('');

        router.get(
            adminNotificationsIndex.url(),
            {},
            { preserveState: true, replace: true },
        );
    };

    const retry = (log: NotificationLogItem) => {
        if (
            !window.confirm(
                'Kirim ulang notifikasi ini? Pastikan konfigurasi Telegram sudah benar.',
            )
        ) {
            return;
        }

        router.post(
            adminNotificationsRetry.url(log.id),
            {},
            { preserveScroll: true },
        );
    };

    const clearAll = () => {
        if (
            !window.confirm(
                'Hapus seluruh log notifikasi? Tindakan ini permanen dan tidak dapat dibatalkan.',
            )
        ) {
            return;
        }

        router.delete(clearNotifications.url(), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Log Notifikasi" />

            <div className="flex flex-1 flex-col gap-6">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Log Notifikasi"
                        description="Pantau pengiriman notifikasi Telegram dan kirim ulang yang gagal."
                    />
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={clearAll}
                        disabled={total === 0}
                    >
                        Hapus Semua Log
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <SummaryCard
                        label="Total log"
                        value={total}
                        tone="neutral"
                    />
                    <SummaryCard
                        label="Gagal"
                        value={counts.failed}
                        tone="danger"
                    />
                    <SummaryCard
                        label="Menunggu"
                        value={counts.pending}
                        tone="warning"
                    />
                    <SummaryCard
                        label="Terkirim"
                        value={counts.sent}
                        tone="success"
                    />
                </div>

                <form
                    onSubmit={submitFilters}
                    className="grid gap-3 rounded-xl border bg-card p-4 text-card-foreground sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="notification_status"
                            className="text-sm font-medium"
                        >
                            Status
                        </label>
                        <select
                            id="notification_status"
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua status</option>
                            {statuses.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="notification_event_type"
                            className="text-sm font-medium"
                        >
                            Jenis event
                        </label>
                        <select
                            id="notification_event_type"
                            value={eventType}
                            onChange={(event) =>
                                setEventType(event.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua event</option>
                            {eventTypes.map((type) => (
                                <option key={type} value={type}>
                                    {eventLabel(type)}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-1 sm:col-span-2">
                        <label
                            htmlFor="notification_search"
                            className="text-sm font-medium"
                        >
                            Tiket
                        </label>
                        <Input
                            id="notification_search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nomor atau judul tiket"
                        />
                    </div>

                    <div className="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-4">
                        <Button type="submit">Terapkan</Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={resetFilters}
                        >
                            Reset
                        </Button>
                    </div>
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table
                        className="w-full min-w-[980px] text-sm"
                        aria-busy={isLoading}
                    >
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Waktu</th>
                                <th className="px-4 py-3 font-medium">Tiket</th>
                                <th className="px-4 py-3 font-medium">Event</th>
                                <th className="px-4 py-3 font-medium">
                                    Tujuan
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">Pesan</th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {isLoading ? (
                                <TableSkeleton columns={7} />
                            ) : logs.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        {total === 0
                                            ? 'Belum ada log notifikasi.'
                                            : 'Tidak ada log yang cocok dengan filter.'}
                                    </td>
                                </tr>
                            ) : (
                                logs.data.map((log) => (
                                    <tr
                                        key={log.id}
                                        className="transition-colors duration-150 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-3 align-top whitespace-nowrap">
                                            <p className="text-muted-foreground">
                                                {formatDateTime(log.created_at)}
                                            </p>
                                            {log.status === 'sent' &&
                                                log.sent_at && (
                                                    <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                        Dikirim:{' '}
                                                        {formatDateTime(
                                                            log.sent_at,
                                                        )}
                                                    </p>
                                                )}
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            {log.ticket_id ? (
                                                <Link
                                                    href={adminTicketShow(
                                                        log.ticket_id,
                                                    )}
                                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                                >
                                                    {log.ticket_number ??
                                                        `#${log.ticket_id}`}
                                                </Link>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    -
                                                </span>
                                            )}
                                            {log.ticket_title && (
                                                <p
                                                    className="max-w-56 truncate text-xs text-muted-foreground"
                                                    title={log.ticket_title}
                                                >
                                                    {log.ticket_title}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            {eventLabel(log.event_type)}
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            <span
                                                className="block max-w-36 truncate font-mono text-xs text-muted-foreground"
                                                title={log.destination ?? '-'}
                                            >
                                                {log.destination ?? '-'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            <NotificationStatusBadge
                                                status={log.status}
                                                label={log.status_label}
                                            />
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            <MessageDetail log={log} />
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            <div className="flex justify-end">
                                                {log.status === 'failed' ? (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            retry(log)
                                                        }
                                                    >
                                                        Kirim Ulang
                                                    </Button>
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">
                                                        -
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination pagination={logs} />
            </div>
        </>
    );
}

function eventLabel(eventType: string): string {
    return EVENT_LABELS[eventType] ?? eventType;
}

function plainMessage(message: string): string {
    return message
        .replace(/<[^>]*>/g, '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

function MessageDetail({ log }: { log: NotificationLogItem }) {
    const message = plainMessage(log.message);

    return (
        <div className="max-w-sm space-y-1">
            <p
                className="line-clamp-2 text-xs text-muted-foreground"
                title={message}
            >
                {message}
            </p>
            {log.response && (
                <p
                    className="line-clamp-2 text-[11px] text-rose-700 dark:text-rose-300"
                    title={log.response}
                >
                    {log.response}
                </p>
            )}
            <details>
                <summary className="cursor-pointer text-[11px] font-medium text-primary">
                    Lihat detail
                </summary>
                <pre className="mt-2 max-h-56 overflow-auto rounded-md bg-muted/60 p-2 font-mono text-[11px] leading-relaxed break-words whitespace-pre-wrap">
                    {message}
                </pre>
                {log.response && (
                    <p className="mt-2 rounded-md bg-rose-50 p-2 text-[11px] text-rose-800 dark:bg-rose-950 dark:text-rose-200">
                        {log.response}
                    </p>
                )}
            </details>
        </div>
    );
}

function SummaryCard({
    label,
    value,
    tone,
}: {
    label: string;
    value: number;
    tone: 'success' | 'warning' | 'danger' | 'neutral';
}) {
    const tones = {
        success:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
        warning:
            'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100',
        danger: 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-100',
        neutral:
            'border-border bg-card text-card-foreground dark:border-border',
    };

    return (
        <div
            className={`rounded-xl border p-4 transition-[translate,box-shadow,border-color] duration-200 ease-out hover:-translate-y-0.5 hover:shadow-md motion-reduce:translate-y-0 ${tones[tone]}`}
        >
            <p className="text-sm font-medium opacity-80">{label}</p>
            <p className="mt-1 text-2xl font-semibold">{value}</p>
        </div>
    );
}

function NotificationStatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    const classes =
        status === 'sent'
            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
            : status === 'failed'
              ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200'
              : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200';

    return (
        <span
            className={`rounded-full px-2 py-0.5 text-xs font-medium ${classes}`}
        >
            {label}
        </span>
    );
}

AdminNotificationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Log Notifikasi',
            href: adminNotificationsIndex(),
        },
    ],
};
