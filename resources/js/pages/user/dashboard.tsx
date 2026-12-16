import { Head, Link } from '@inertiajs/react';
import {
    AppWindow,
    ArrowRight,
    Box,
    CircleHelp,
    Clock,
    Laptop,
    Mail,
    Plus,
    Search,
    Star,
    Ticket,
    Wifi,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { TicketStatusBadge } from '@/components/ticket-status-badge';
import { TicketStepper } from '@/components/ticket-stepper';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime } from '@/lib/utils';
import {
    create as ticketCreate,
    index as ticketsIndex,
    show as ticketShow,
} from '@/routes/tickets';

type Category = {
    id: number;
    name: string;
};

type ActiveTicket = {
    id: number;
    ticket_number: string;
    title: string;
    status: string;
    status_label: string;
    category: string | null;
    created_at: string | null;
    latest_update: string | null;
};

type ResolvedTicket = {
    id: number;
    ticket_number: string;
    title: string;
    status: string;
    status_label: string;
    is_rated: boolean;
    finished_at: string | null;
};

type Props = {
    categories: Category[];
    summary: {
        active: number;
        waiting: number;
        toRate: number;
    };
    activeTicketCount: number;
    activeTickets: ActiveTicket[];
    recentResolved: ResolvedTicket[];
};

type CategoryMeta = {
    icon: LucideIcon;
    description: string;
    gradient: string;
};

const categoryMeta: Record<string, CategoryMeta> = {
    Network: {
        icon: Wifi,
        description: 'WiFi putus, koneksi lambat, kabel LAN',
        gradient: 'from-sky-400 to-sky-600',
    },
    Hardware: {
        icon: Laptop,
        description: 'PC lambat, monitor mati, printer, mouse',
        gradient: 'from-blue-500 to-blue-700',
    },
    Software: {
        icon: Box,
        description: 'Instal aplikasi, lisensi, sistem operasi',
        gradient: 'from-violet-500 to-purple-700',
    },
    Aplikasi: {
        icon: AppWindow,
        description: 'Aplikasi kerja error atau tidak bisa diakses',
        gradient: 'from-emerald-500 to-green-700',
    },
    Email: {
        icon: Mail,
        description: 'Outlook, login email, reset password',
        gradient: 'from-amber-400 to-orange-600',
    },
    'User Error': {
        icon: CircleHelp,
        description: 'Butuh bantuan penggunaan atau panduan',
        gradient: 'from-rose-400 to-rose-600',
    },
};

const quickTags: { label: string; category: string; text: string }[] = [
    { label: 'WiFi putus', category: 'Network', text: 'WiFi putus: ' },
    { label: 'Printer macet', category: 'Hardware', text: 'Printer macet: ' },
    {
        label: 'Reset password email',
        category: 'Email',
        text: 'Perlu reset password email: ',
    },
    { label: 'Aplikasi error', category: 'Aplikasi', text: 'Aplikasi error: ' },
];

export default function UserDashboard({
    categories,
    summary,
    activeTickets,
    recentResolved,
}: Props) {
    const [quickProblem, setQuickProblem] = useState('');

    const featured = activeTickets[0];
    const otherActive = activeTickets.slice(1, 4);
    const activeCount = summary.active;

    const availableTags = quickTags
        .map((tag) => ({
            ...tag,
            categoryId: categories.find(
                (category) => category.name === tag.category,
            )?.id,
        }))
        .filter((tag) => tag.categoryId !== undefined);

    const summaryMessage =
        activeCount > 0
            ? {
                  text: `${activeCount} tiket sedang diproses`,
                  dot: 'bg-blue-500',
              }
            : summary.waiting > 0
              ? {
                    text: `${summary.waiting} tiket menunggu`,
                    dot: 'bg-amber-500',
                }
              : { text: 'Tidak ada tiket aktif', dot: 'bg-emerald-500' };

    return (
        <>
            <Head title="Beranda" />

            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_21rem]">
                <div className="flex min-w-0 flex-col gap-5">
                    <section className="glass-panel px-5 py-8 text-center md:px-10 md:py-11">
                        <h1 className="mx-auto max-w-xl text-[28px] leading-[1.15] font-bold tracking-[-0.02em] text-ink md:text-[32px]">
                            Ada kendala teknis? Kami siap bantu.
                        </h1>
                        <p className="mx-auto mt-2.5 max-w-lg text-sm text-body">
                            Laporkan masalah IT Anda ke tim support PT. Menumbar
                            Kaltim.
                        </p>

                        <div className="mx-auto mt-6 flex max-w-2xl flex-col gap-2.5 sm:flex-row">
                            <div className="flex min-w-0 flex-1 items-center gap-2.5 rounded-[18px] border border-border bg-white px-4 shadow-sm dark:bg-white/5">
                                <Search
                                    aria-hidden="true"
                                    className="size-[18px] shrink-0 text-meta"
                                />
                                <label
                                    htmlFor="quick-problem"
                                    className="sr-only"
                                >
                                    Ketik kendala Anda
                                </label>
                                <input
                                    id="quick-problem"
                                    value={quickProblem}
                                    onChange={(event) =>
                                        setQuickProblem(event.target.value)
                                    }
                                    placeholder="Ketik kendala Anda, misal: WiFi putus, Printer macet, Reset password..."
                                    className="h-12 min-w-0 flex-1 bg-transparent text-sm text-ink placeholder:text-quiet focus:outline-none"
                                />
                            </div>
                            <Button
                                asChild
                                className="brand-gradient h-12 shrink-0 rounded-[18px] px-5 text-sm font-semibold text-white shadow-md shadow-primary/25 transition-[filter,scale] hover:brightness-105 active:scale-[0.98]"
                            >
                                <Link
                                    href={ticketCreate({
                                        query: quickProblem.trim()
                                            ? { desc: quickProblem.trim() }
                                            : undefined,
                                    })}
                                >
                                    <Plus
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    Buat Tiket Baru
                                </Link>
                            </Button>
                        </div>

                        {availableTags.length > 0 && (
                            <div className="mx-auto mt-4 flex max-w-2xl flex-wrap items-center justify-center gap-2">
                                <span className="text-xs font-medium text-meta">
                                    Sering dicari
                                </span>
                                {availableTags.map((tag) => (
                                    <Link
                                        key={tag.label}
                                        href={ticketCreate({
                                            query: {
                                                category: tag.categoryId,
                                                desc: tag.text,
                                            },
                                        })}
                                        className="rounded-full border border-border bg-white/80 px-3 py-1.5 text-xs font-medium text-body transition-colors hover:border-primary/35 hover:text-primary dark:bg-white/5"
                                    >
                                        {tag.label}
                                    </Link>
                                ))}
                            </div>
                        )}
                    </section>

                    <section aria-labelledby="category-heading">
                        <div className="mb-3 px-0.5">
                            <h2
                                id="category-heading"
                                className="text-lg font-semibold tracking-[-0.01em] text-ink"
                            >
                                Pilih Kategori Kendala
                            </h2>
                            <p className="text-sm text-meta">
                                Pilih kategori untuk mulai membuat tiket
                            </p>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {categories.map((category) => {
                                const meta = categoryMeta[category.name] ?? {
                                    icon: Ticket,
                                    description:
                                        'Laporkan kendala lain kepada tim IT',
                                    gradient: 'from-indigo-500 to-violet-600',
                                };
                                const Icon = meta.icon;

                                return (
                                    <Link
                                        key={category.id}
                                        href={ticketCreate({
                                            query: { category: category.id },
                                        })}
                                        className="glass-card group flex flex-col gap-3 p-4"
                                    >
                                        <span
                                            aria-hidden="true"
                                            className={`inline-flex size-10 items-center justify-center rounded-xl bg-gradient-to-br ${meta.gradient} text-white shadow-sm transition-transform duration-200 group-hover:scale-105 motion-reduce:transform-none`}
                                        >
                                            <Icon className="size-5" />
                                        </span>
                                        <span className="space-y-1">
                                            <span className="block text-[15px] font-semibold text-ink">
                                                {category.name}
                                            </span>
                                            <span className="block text-[13px] leading-snug text-meta">
                                                {meta.description}
                                            </span>
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                    </section>
                </div>

                <aside
                    aria-label="Ringkasan tiket saya"
                    className="flex min-w-0 flex-col gap-4"
                >
                    <section className="glass-panel p-5">
                        <div className="flex items-center gap-2">
                            <span
                                aria-hidden="true"
                                className={`size-2 rounded-full ${summaryMessage.dot}`}
                            />
                            <p className="text-sm font-medium text-ink">
                                {summaryMessage.text}
                            </p>
                        </div>

                        <dl className="mt-4 grid grid-cols-3 gap-2 border-t border-border/70 pt-4">
                            <MiniStat
                                icon={Ticket}
                                label="Aktif"
                                value={summary.active}
                            />
                            <MiniStat
                                icon={Clock}
                                label="Menunggu"
                                value={summary.waiting}
                            />
                            <MiniStat
                                icon={Star}
                                label="Perlu dinilai"
                                value={summary.toRate}
                            />
                        </dl>
                    </section>

                    <section className="glass-panel p-5">
                        <div className="mb-3 flex items-center justify-between gap-2">
                            <h2 className="text-sm font-semibold text-ink">
                                Tiket Aktif Saya
                            </h2>
                            <Link
                                href={ticketsIndex()}
                                className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                            >
                                Lihat semua
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                            </Link>
                        </div>

                        {!featured ? (
                            <div className="flex flex-col items-center gap-3 py-6 text-center">
                                <span
                                    aria-hidden="true"
                                    className="flex size-11 items-center justify-center rounded-full bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                                >
                                    <Ticket className="size-5" />
                                </span>
                                <p className="text-sm text-meta">
                                    Tidak ada tiket aktif saat ini.
                                </p>
                                <Button
                                    asChild
                                    size="sm"
                                    className="rounded-xl"
                                >
                                    <Link href={ticketCreate()}>
                                        Buat Tiket
                                    </Link>
                                </Button>
                            </div>
                        ) : (
                            <>
                                <Link
                                    href={ticketShow(featured.id)}
                                    className="block space-y-1"
                                >
                                    <span className="block font-mono text-[11px] text-meta">
                                        #{featured.ticket_number}
                                        {featured.category
                                            ? ` • ${featured.category}`
                                            : ''}
                                    </span>
                                    <span className="block text-sm font-semibold text-ink underline-offset-4 hover:underline">
                                        {featured.title}
                                    </span>
                                </Link>

                                <TicketStepper
                                    status={featured.status}
                                    className="mt-4"
                                />

                                <p className="mt-3 text-[11px] text-meta">
                                    Dibuat {formatDateTime(featured.created_at)}
                                </p>

                                {featured.latest_update && (
                                    <blockquote className="mt-3 rounded-xl border-l-2 border-primary/50 bg-primary/5 px-3 py-2 text-[12px] leading-relaxed text-body">
                                        {featured.latest_update}
                                    </blockquote>
                                )}

                                {otherActive.length > 0 && (
                                    <ul className="mt-4 space-y-2.5 border-t border-border/70 pt-3">
                                        {otherActive.map((ticket) => (
                                            <li key={ticket.id}>
                                                <Link
                                                    href={ticketShow(ticket.id)}
                                                    className="group block"
                                                >
                                                    <span className="flex items-center justify-between gap-2">
                                                        <span className="truncate text-[12px] font-medium text-body group-hover:text-primary">
                                                            {ticket.title}
                                                        </span>
                                                        <TicketStatusBadge
                                                            status={
                                                                ticket.status
                                                            }
                                                            label={
                                                                ticket.status_label
                                                            }
                                                        />
                                                    </span>
                                                    <span className="mt-0.5 block font-mono text-[11px] text-meta">
                                                        #{ticket.ticket_number}
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </>
                        )}
                    </section>

                    <section className="glass-panel p-5">
                        <h2 className="mb-3 text-sm font-semibold text-ink">
                            Selesai Terbaru
                        </h2>

                        {recentResolved.length === 0 ? (
                            <p className="py-4 text-sm text-meta">
                                Belum ada tiket yang selesai.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {recentResolved.map((ticket) => (
                                    <li
                                        key={ticket.id}
                                        className="flex items-start justify-between gap-3"
                                    >
                                        <div className="min-w-0">
                                            <Link
                                                href={ticketShow(ticket.id)}
                                                className="block truncate text-[13px] font-medium text-ink underline-offset-4 hover:underline"
                                            >
                                                {ticket.title}
                                            </Link>
                                            <p className="mt-0.5 font-mono text-[11px] text-meta">
                                                {ticket.ticket_number} •{' '}
                                                {formatDate(ticket.finished_at)}
                                            </p>
                                        </div>

                                        {ticket.is_rated ? (
                                            <span
                                                aria-label="Sudah dinilai"
                                                className="mt-0.5 inline-flex shrink-0 items-center gap-0.5 text-amber-500"
                                            >
                                                <Star
                                                    aria-hidden="true"
                                                    className="size-3.5 fill-current"
                                                />
                                            </span>
                                        ) : (
                                            <Link
                                                href={ticketShow(ticket.id)}
                                                className="mt-0.5 shrink-0 rounded-full border border-primary/30 px-2.5 py-1 text-[11px] font-medium text-primary transition-colors hover:bg-primary/10"
                                            >
                                                Beri rating
                                            </Link>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </aside>
            </div>
        </>
    );
}

function MiniStat({
    icon: Icon,
    label,
    value,
}: {
    icon: LucideIcon;
    label: string;
    value: number;
}) {
    return (
        <div>
            <dt className="flex items-center gap-1 text-[11px] text-meta">
                <Icon aria-hidden="true" className="size-3.5" />
                {label}
            </dt>
            <dd className="mt-0.5 text-xl font-bold text-ink tabular-nums">
                {value}
            </dd>
        </div>
    );
}
