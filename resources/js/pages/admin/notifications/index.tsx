import { Head, Link, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/utils';
import {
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

    return (
        <>
            <Head title="Log Notifikasi" />

            <div className="space-y-6">
                <Heading
                    title="Log Notifikasi"
                    description="Pantau pengiriman notifikasi Telegram dan kirim ulang yang gagal."
                />

                <div className="grid gap-4 sm:grid-cols-3">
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
                    className="flex flex-wrap items-end gap-3 rounded-xl border p-4"
                >
                    <div className="grid gap-2">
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

                    <div className="grid gap-2">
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
                                    {type}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="grid gap-2">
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
                            placeholder="Nomor atau judul tiket"
                            className="w-56"
                        />
                    </div>

                    <Button type="submit">Terapkan</Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={resetFilters}
                    >
                        Reset
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full min-w-[900px] text-sm">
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
                                <th className="px-4 py-3 font-medium">
                                    Keterangan
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {logs.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        Belum ada log notifikasi yang sesuai.
                                    </td>
                                </tr>
                            ) : (
                                logs.data.map((log) => (
                                    <tr key={log.id}>
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            {formatDateTime(log.created_at)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {log.ticket_id ? (
                                                <Link
                                                    href={adminTicketShow(
                                                        log.ticket_id,
                                                    )}
                                                    className="font-medium text-primary hover:underline"
                                                >
                                                    {log.ticket_number ?? `#${log.ticket_id}`}
                                                </Link>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    -
                                                </span>
                                            )}
                                            {log.ticket_title && (
                                                <p className="max-w-56 truncate text-xs text-muted-foreground">
                                                    {log.ticket_title}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {log.event_type}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {log.destination ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <NotificationStatusBadge
                                                status={log.status}
                                                label={log.status_label}
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {log.response ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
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

                {logs.last_page > 1 && (
                    <nav
                        className="flex flex-wrap items-center gap-1"
                        aria-label="Pagination"
                    >
                        {logs.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded-md border px-3 py-1 text-sm ${
                                        link.active
                                            ? 'bg-primary text-primary-foreground'
                                            : ''
                                    }`}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <span
                                    key={index}
                                    className="rounded-md border px-3 py-1 text-sm text-muted-foreground opacity-50"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

function SummaryCard({
    label,
    value,
    tone,
}: {
    label: string;
    value: number;
    tone: 'success' | 'warning' | 'danger';
}) {
    const tones = {
        success:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
        warning:
            'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100',
        danger: 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-100',
    };

    return (
        <div className={`rounded-xl border p-4 ${tones[tone]}`}>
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
