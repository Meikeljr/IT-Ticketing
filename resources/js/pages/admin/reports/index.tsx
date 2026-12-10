import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import {
    exportMethod as exportReport,
    index as reportsIndex,
    print as printReport,
} from '@/routes/admin/reports';
import type { TicketCountItem, TicketMonthlyReport } from '@/types';

type Props = {
    report: TicketMonthlyReport;
    months: { value: number; label: string }[];
    years: number[];
};

export default function AdminReportsIndex({ report, months, years }: Props) {
    const [month, setMonth] = useState(report.period.month);
    const [year, setYear] = useState(report.period.year);
    const isLoading = useInertiaLoading();
    const responseAverage = report.response.average_hours;
    const resolutionAverage = report.resolution.average_hours;

    const applyPeriod = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            reportsIndex.url(),
            { month, year },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Laporan Tiket" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Laporan Tiket"
                        description={`Statistik tiket untuk periode ${report.period.label}.`}
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <a
                                href={exportReport.url({
                                    query: { month, year },
                                })}
                            >
                                Ekspor CSV
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <a
                                href={printReport.url({
                                    query: { month, year },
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
                            <Button type="submit">Tampilkan</Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    {isLoading ? (
                        Array.from({ length: 5 }).map((_, index) => (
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
                                label="Tiket dibuat"
                                value={report.totals.created.toString()}
                            />
                            <SummaryCard
                                label="Tiket selesai"
                                value={report.totals.resolved.toString()}
                            />
                            <SummaryCard
                                label="Tiket aktif"
                                value={report.totals.active.toString()}
                            />
                            <SummaryCard
                                label="Rata-rata respons"
                                value={
                                    responseAverage === null
                                        ? '-'
                                        : `${responseAverage} jam`
                                }
                                hint={`${report.totals.response_measured} tiket terukur`}
                            />
                            <SummaryCard
                                label="Rata-rata penyelesaian"
                                value={
                                    resolutionAverage === null
                                        ? '-'
                                        : `${resolutionAverage} jam`
                                }
                                hint={`${report.totals.resolution_measured} tiket terukur`}
                            />
                        </>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <CountTable
                        title="Tiket per Status"
                        items={report.statusCounts.map((status) => ({
                            name: status.label,
                            count: status.count,
                        }))}
                        isLoading={isLoading}
                    />
                    <CountTable
                        title="Tiket per Kategori"
                        items={report.categories}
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
