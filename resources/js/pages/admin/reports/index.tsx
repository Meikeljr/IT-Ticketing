import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import { formatDuration } from '@/lib/utils';
import {
    exportMethod as exportReport,
    index as reportsIndex,
    print as printReport,
} from '@/routes/admin/reports';
import type {
    TicketCategoryStat,
    TicketCountItem,
    TicketMonthlyReport,
} from '@/types';

type Props = {
    report: TicketMonthlyReport;
    months: { value: number; label: string }[];
    years: number[];
};

const CHART_COLORS = [
    'var(--chart-1)',
    'var(--chart-2)',
    'var(--chart-3)',
    'var(--chart-4)',
    'var(--chart-5)',
    '#ec4899',
    '#14b8a6',
];

export default function AdminReportsIndex({ report, months, years }: Props) {
    const [month, setMonth] = useState(report.period.month);
    const [year, setYear] = useState(report.period.year);
    const [dateFrom, setDateFrom] = useState(report.period.date_from ?? '');
    const [dateTo, setDateTo] = useState(report.period.date_to ?? '');
    const isLoading = useInertiaLoading();

    const applyPeriod = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            reportsIndex.url(),
            {
                month,
                year,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
            },
            { preserveState: true },
        );
    };

    const resetPeriod = () => {
        setDateFrom('');
        setDateTo('');
        router.get(
            reportsIndex.url(),
            { month, year },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Laporan Tiket" />

            <div className="flex flex-1 flex-col gap-6">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Laporan Tiket"
                        description={`Statistik tiket untuk periode ${report.period.label}.`}
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <a
                                href={exportReport.url({
                                    query: {
                                        month,
                                        year,
                                        date_from: dateFrom || undefined,
                                        date_to: dateTo || undefined,
                                    },
                                })}
                            >
                                Ekspor Excel
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <a
                                href={printReport.url({
                                    query: {
                                        month,
                                        year,
                                        date_from: dateFrom || undefined,
                                        date_to: dateTo || undefined,
                                    },
                                })}
                                target="_blank"
                                rel="noreferrer"
                            >
                                Cetak
                            </a>
                        </Button>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Periode</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={applyPeriod}
                            className="flex flex-wrap items-end gap-3"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="report_month">Bulan</Label>
                                <select
                                    id="report_month"
                                    value={month}
                                    onChange={(event) =>
                                        setMonth(Number(event.target.value))
                                    }
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    {months.map((option) => (
                                        <option
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="report_year">Tahun</Label>
                                <select
                                    id="report_year"
                                    value={year}
                                    onChange={(event) =>
                                        setYear(Number(event.target.value))
                                    }
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    {years.map((option) => (
                                        <option key={option} value={option}>
                                            {option}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="report_date_from">
                                    Dari tanggal (opsional)
                                </Label>
                                <Input
                                    id="report_date_from"
                                    type="date"
                                    value={dateFrom}
                                    onChange={(event) =>
                                        setDateFrom(event.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="report_date_to">
                                    Sampai tanggal (opsional)
                                </Label>
                                <Input
                                    id="report_date_to"
                                    type="date"
                                    value={dateTo}
                                    onChange={(event) =>
                                        setDateTo(event.target.value)
                                    }
                                />
                            </div>
                            <Button type="submit">Tampilkan</Button>
                            {(dateFrom !== '' || dateTo !== '') && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={resetPeriod}
                                >
                                    Reset Tanggal
                                </Button>
                            )}
                        </form>
                    </CardContent>
                </Card>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    {isLoading ? (
                        Array.from({ length: 6 }).map((_, index) => (
                            <Card key={index}>
                                <CardContent className="space-y-2 pt-6">
                                    <Skeleton className="h-3 w-24" />
                                    <Skeleton className="h-7 w-20" />
                                </CardContent>
                            </Card>
                        ))
                    ) : (
                        <>
                            <SummaryCard
                                label="Total tiket"
                                value={report.totals.created.toString()}
                                hint={`${report.totals.active} aktif · ${report.totals.resolved} selesai`}
                            />
                            <SummaryCard
                                label="SLA Terpenuhi"
                                value={report.sla.met.toString()}
                            />
                            <SummaryCard
                                label="SLA Tidak Terpenuhi"
                                value={report.sla.not_met.toString()}
                            />
                            <SummaryCard
                                label="SLA Compliance"
                                value={
                                    report.sla.compliance_percent === null
                                        ? '-'
                                        : `${report.sla.compliance_percent}%`
                                }
                            />
                            <SummaryCard
                                label="Rata-rata respons"
                                value={
                                    report.response.average_minutes === null
                                        ? '-'
                                        : formatDuration(
                                              report.response.average_minutes,
                                          )
                                }
                                hint={`${report.totals.response_measured} tiket terukur`}
                            />
                            <SummaryCard
                                label="Rata-rata penyelesaian"
                                value={
                                    report.resolution.average_minutes === null
                                        ? '-'
                                        : formatDuration(
                                              report.resolution.average_minutes,
                                          )
                                }
                                hint={`${report.totals.resolution_measured} tiket terukur`}
                            />
                        </>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <CategoryDonutChart
                        categories={report.categories}
                        isLoading={isLoading}
                    />
                    <CategoryRecapTable
                        categories={report.categories}
                        isLoading={isLoading}
                    />
                    <CountTable
                        title="Tiket per Status"
                        items={report.statusCounts.map((status) => ({
                            name: status.label,
                            count: status.count,
                        }))}
                        isLoading={isLoading}
                    />
                    <CountTable
                        title="Tiket per Departemen"
                        items={report.departments}
                        isLoading={isLoading}
                    />
                </div>
            </div>
        </>
    );
}

function CategoryDonutChart({
    categories,
    isLoading = false,
}: {
    categories: TicketCategoryStat[];
    isLoading?: boolean;
}) {
    const total = categories.reduce((sum, item) => sum + item.count, 0);
    const radius = 56;
    const circumference = 2 * Math.PI * radius;
    let cumulative = 0;

    return (
        <Card>
            <CardHeader>
                <CardTitle>Distribusi Tiket per Kategori</CardTitle>
            </CardHeader>
            <CardContent>
                {isLoading ? (
                    <Skeleton className="h-44 w-full" />
                ) : total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada tiket pada periode ini.
                    </p>
                ) : (
                    <div className="flex flex-col items-center gap-6 sm:flex-row">
                        <svg
                            viewBox="0 0 160 160"
                            className="size-40 shrink-0 -rotate-90"
                            role="img"
                            aria-label="Grafik distribusi kategori"
                        >
                            {categories.map((category, index) => {
                                if (category.count === 0) {
                                    return null;
                                }
                                const fraction = category.count / total;
                                const dashLength = fraction * circumference;
                                const dashOffset = -cumulative * circumference;
                                cumulative += fraction;

                                return (
                                    <circle
                                        key={category.name}
                                        cx="80"
                                        cy="80"
                                        r={radius}
                                        fill="transparent"
                                        stroke={
                                            CHART_COLORS[
                                                index % CHART_COLORS.length
                                            ]
                                        }
                                        strokeWidth="24"
                                        strokeDasharray={`${dashLength} ${circumference}`}
                                        strokeDashoffset={dashOffset}
                                    />
                                );
                            })}
                        </svg>
                        <ul className="w-full space-y-2 text-sm">
                            {categories.map((category, index) => (
                                <li
                                    key={category.name}
                                    className="flex items-center justify-between gap-2"
                                >
                                    <span className="flex items-center gap-2">
                                        <span
                                            className="inline-block size-3 rounded-full"
                                            style={{
                                                backgroundColor:
                                                    CHART_COLORS[
                                                        index %
                                                            CHART_COLORS.length
                                                    ],
                                            }}
                                        />
                                        <span>{category.name}</span>
                                    </span>
                                    <span className="font-medium">
                                        {category.count}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function CategoryRecapTable({
    categories,
    isLoading = false,
}: {
    categories: TicketCategoryStat[];
    isLoading?: boolean;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Rekap per Kategori</CardTitle>
            </CardHeader>
            <CardContent>
                {isLoading ? (
                    <div className="space-y-3 py-1" aria-hidden="true">
                        {Array.from({ length: 5 }).map((_, index) => (
                            <Skeleton key={index} className="h-4 w-full" />
                        ))}
                    </div>
                ) : categories.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada kategori aktif.
                    </p>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="pb-2 font-medium">Kategori</th>
                                <th className="pb-2 font-medium">
                                    Rata-rata Waktu Penyelesaian
                                </th>
                                <th className="pb-2 text-right font-medium">
                                    Jumlah Pengerjaan
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {categories.map((category) => (
                                <tr
                                    key={category.name}
                                    className="border-b last:border-0"
                                >
                                    <td className="py-2">{category.name}</td>
                                    <td className="py-2 text-muted-foreground">
                                        {category.average_duration_minutes ===
                                        null
                                            ? '-'
                                            : formatDuration(
                                                  category.average_duration_minutes,
                                              )}
                                    </td>
                                    <td className="py-2 text-right">
                                        {category.count}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </CardContent>
        </Card>
    );
}

function SummaryCard({
    label,
    value,
    hint,
}: {
    label: string;
    value: string;
    hint?: string;
}) {
    return (
        <Card className="card-hover">
            <CardContent className="space-y-1 pt-6">
                <p className="text-xs font-medium text-muted-foreground">
                    {label}
                </p>
                <p className="text-2xl font-semibold">{value}</p>
                {hint && (
                    <p className="text-xs text-muted-foreground">{hint}</p>
                )}
            </CardContent>
        </Card>
    );
}

function CountTable({
    title,
    items,
    isLoading = false,
}: {
    title: string;
    items: TicketCountItem[];
    isLoading?: boolean;
}) {
    const total = items.reduce((sum, item) => sum + item.count, 0);

    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent>
                {isLoading ? (
                    <div className="space-y-3 py-1" aria-hidden="true">
                        {Array.from({ length: 5 }).map((_, index) => (
                            <Skeleton key={index} className="h-4 w-full" />
                        ))}
                    </div>
                ) : items.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada data.
                    </p>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="pb-2 font-medium">Nama</th>
                                <th className="pb-2 text-right font-medium">
                                    Jumlah
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.map((item) => (
                                <tr
                                    key={item.name}
                                    className="border-b transition-colors duration-150 last:border-0 hover:bg-muted/40"
                                >
                                    <td className="py-2">{item.name}</td>
                                    <td className="py-2 text-right">
                                        {item.count}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr className="text-xs text-muted-foreground">
                                <td className="pt-2">Total</td>
                                <td className="pt-2 text-right">{total}</td>
                            </tr>
                        </tfoot>
                    </table>
                )}
            </CardContent>
        </Card>
    );
}

AdminReportsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Laporan Tiket',
            href: reportsIndex(),
        },
    ],
};
