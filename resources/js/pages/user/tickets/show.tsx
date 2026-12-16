import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Paperclip, Star } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { TicketPriorityBadge } from '@/components/ticket-priority-badge';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { TicketStepper } from '@/components/ticket-stepper';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn, formatDateTime, formatFileSize } from '@/lib/utils';
import { index as ticketsIndex } from '@/routes/tickets';
import ticketRating from '@/routes/tickets/rating';
import type {
    TicketActivityItem,
    TicketAttachmentItem,
    TicketDetail,
    TicketRatingItem,
    TicketResolutionItem,
    TicketStatusHistoryItem,
} from '@/types';

type Props = {
    ticket: TicketDetail;
    activities: TicketActivityItem[];
    resolutions: TicketResolutionItem[];
    statusHistories: TicketStatusHistoryItem[];
    attachments: TicketAttachmentItem[];
    rating: TicketRatingItem | null;
    canRate: boolean;
};

export default function UserTicketShow({
    ticket,
    activities,
    resolutions,
    statusHistories,
    attachments,
    rating,
    canRate,
}: Props) {
    return (
        <>
            <Head title={ticket.ticket_number} />

            <div className="flex flex-1 flex-col gap-5">
                <Link
                    href={ticketsIndex()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    Kembali ke tiket saya
                </Link>

                <section className="glass-panel p-5 md:p-6">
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
                    <h1 className="mt-2.5 text-xl font-bold tracking-[-0.02em] text-ink md:text-2xl">
                        {ticket.title}
                    </h1>
                    <p className="mt-1 font-mono text-[12px] text-meta">
                        #{ticket.ticket_number} • Dibuat{' '}
                        {formatDateTime(ticket.created_at)}
                    </p>

                    <TicketStepper
                        status={ticket.status}
                        className="mt-6 max-w-xl"
                    />
                </section>

                <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-5">
                        <Section title="Deskripsi Masalah">
                            <p className="text-sm whitespace-pre-line text-body">
                                {ticket.description}
                            </p>
                        </Section>

                        <Section title="Pembaruan">
                            {activities.length === 0 ? (
                                <Empty text="Belum ada pembaruan publik." />
                            ) : (
                                <ol className="space-y-4">
                                    {activities.map((activity) => (
                                        <li
                                            key={activity.id}
                                            className="border-l-2 border-primary/40 pl-4"
                                        >
                                            <p className="text-[11px] text-meta">
                                                {formatDateTime(
                                                    activity.created_at,
                                                )}
                                            </p>
                                            <p className="mt-0.5 text-sm whitespace-pre-line text-body">
                                                {activity.description}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </Section>

                        <Section title="Ringkasan Penyelesaian">
                            {resolutions.length === 0 ? (
                                <Empty text="Belum ada ringkasan penyelesaian." />
                            ) : (
                                <ol className="space-y-4">
                                    {resolutions.map((resolution) => (
                                        <li
                                            key={resolution.id}
                                            className="space-y-1 border-l-2 border-emerald-500 pl-4"
                                        >
                                            <p className="text-[11px] text-meta">
                                                {formatDateTime(
                                                    resolution.resolved_at,
                                                )}
                                            </p>
                                            <p className="text-sm whitespace-pre-line text-body">
                                                {resolution.resolution_notes}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </Section>

                        <Section title="Riwayat Status">
                            {statusHistories.length === 0 ? (
                                <Empty text="Belum ada riwayat status." />
                            ) : (
                                <ol className="space-y-3">
                                    {statusHistories.map((history) => (
                                        <li
                                            key={history.id}
                                            className="flex flex-col gap-1 text-sm sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <span className="text-body">
                                                {history.old_status_label ===
                                                null
                                                    ? `Status awal: ${history.new_status_label}`
                                                    : `${history.old_status_label} → ${history.new_status_label}`}
                                            </span>
                                            <span className="text-[11px] text-meta">
                                                {formatDateTime(
                                                    history.created_at,
                                                )}
                                            </span>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </Section>
                    </div>

                    <aside className="flex min-w-0 flex-col gap-5">
                        <Section title="Informasi Tiket">
                            <dl className="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                                <Info
                                    label="Kategori"
                                    value={ticket.category}
                                />
                                <Info
                                    label="Departemen"
                                    value={ticket.department}
                                />
                                <Info
                                    label="Lokasi"
                                    value={ticket.location_text ?? null}
                                />
                                <Info
                                    label="Diselesaikan"
                                    value={formatDateTime(ticket.resolved_at)}
                                />
                            </dl>
                        </Section>

                        <Section title="Informasi Perangkat/Aset">
                            <p className="text-sm whitespace-pre-line text-body">
                                {ticket.asset_information ??
                                    'Tidak ada informasi aset.'}
                            </p>
                        </Section>

                        <Section title="Lampiran">
                            {attachments.length === 0 ? (
                                <Empty text="Tidak ada lampiran." />
                            ) : (
                                <ul className="space-y-2.5">
                                    {attachments.map((attachment) => (
                                        <li
                                            key={attachment.id}
                                            className="flex items-start justify-between gap-3 text-sm"
                                        >
                                            <a
                                                href={attachment.url}
                                                className="inline-flex min-w-0 items-center gap-1.5 font-medium text-primary underline-offset-4 hover:underline"
                                            >
                                                <Paperclip
                                                    aria-hidden="true"
                                                    className="size-3.5 shrink-0"
                                                />
                                                <span className="truncate">
                                                    {attachment.original_name}
                                                </span>
                                            </a>
                                            <span className="shrink-0 text-[11px] text-meta">
                                                {formatFileSize(
                                                    attachment.size,
                                                )}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Section>

                        {canRate && (
                            <section className="glass-panel p-5">
                                <h2 className="text-sm font-semibold text-ink">
                                    Nilai Penyelesaian
                                </h2>
                                <Form
                                    {...ticketRating.store.form(ticket.id)}
                                    className="mt-3 space-y-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <p className="text-sm text-body">
                                                Seberapa puas Anda dengan
                                                penanganan tiket ini?
                                            </p>
                                            <div className="flex flex-wrap gap-2">
                                                {[1, 2, 3, 4, 5].map(
                                                    (value) => (
                                                        <label
                                                            key={value}
                                                            className="cursor-pointer"
                                                        >
                                                            <input
                                                                type="radio"
                                                                name="rating"
                                                                value={value}
                                                                required
                                                                className="peer sr-only"
                                                            />
                                                            <span className="flex size-10 items-center justify-center rounded-full border border-border text-sm font-medium transition-colors peer-checked:border-primary peer-checked:bg-primary peer-checked:text-primary-foreground">
                                                                {value}
                                                            </span>
                                                        </label>
                                                    ),
                                                )}
                                            </div>
                                            <InputError
                                                message={errors.rating}
                                            />

                                            <div className="grid gap-1.5">
                                                <label
                                                    htmlFor="comment"
                                                    className="text-sm font-medium"
                                                >
                                                    Komentar (opsional)
                                                </label>
                                                <textarea
                                                    id="comment"
                                                    name="comment"
                                                    maxLength={1000}
                                                    rows={3}
                                                    placeholder="Ceritakan pengalaman Anda."
                                                    className="flex min-h-20 w-full rounded-xl border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-4 focus-visible:ring-ring/15"
                                                />
                                                <InputError
                                                    message={errors.comment}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                className="brand-gradient rounded-xl text-white"
                                            >
                                                {processing && <Spinner />}
                                                Kirim Penilaian
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            </section>
                        )}

                        {rating && (
                            <section className="glass-card p-5">
                                <h2 className="flex items-center gap-2 text-sm font-semibold text-ink">
                                    <Star
                                        aria-hidden="true"
                                        className="size-4 fill-amber-400 text-amber-400"
                                    />
                                    Penilaian Anda
                                </h2>
                                <p className="mt-2 text-sm font-medium text-body">
                                    {rating.rating} dari 5
                                </p>
                                {rating.comment && (
                                    <p className="mt-1 text-sm text-body">
                                        {rating.comment}
                                    </p>
                                )}
                                <p className="mt-2 text-[11px] text-meta">
                                    Dinilai pada{' '}
                                    {formatDateTime(rating.created_at)}
                                </p>
                            </section>
                        )}
                    </aside>
                </div>
            </div>
        </>
    );
}

function Section({
    title,
    children,
    className,
}: {
    title: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={cn('glass-card p-5', className)}>
            <h2 className="mb-3 text-sm font-semibold text-ink">{title}</h2>
            {children}
        </section>
    );
}

function Empty({ text }: { text: string }) {
    return <p className="text-sm text-meta">{text}</p>;
}

function Info({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <dt className="text-[11px] font-medium text-meta">{label}</dt>
            <dd className="mt-0.5 text-sm text-body">{value ?? '-'}</dd>
        </div>
    );
}
