<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TicketReport;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Indonesian month names used in the month selector.
     *
     * @var array<int, string>
     */
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Display the monthly ticket report.
     */
    public function index(Request $request, TicketReport $reports): Response
    {
        [$year, $month] = $this->period($request);

        return Inertia::render('admin/reports/index', [
            'report' => $reports->forMonth($year, $month),
            'months' => $this->monthOptions(),
            'years' => $this->yearOptions($year),
        ]);
    }

    /**
     * Download the monthly report as CSV.
     */
    public function export(Request $request, TicketReport $reports): StreamedResponse
    {
        [$year, $month] = $this->period($request);
        $report = $reports->forMonth($year, $month);

        $filename = sprintf('laporan-tiket-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Laporan Tiket IT']);
            fputcsv($handle, ['Periode', $report['period']['label']]);
            fputcsv($handle, []);

            fputcsv($handle, ['Ringkasan', 'Nilai']);
            fputcsv($handle, ['Tiket dibuat', $report['totals']['created']]);
            fputcsv($handle, ['Tiket selesai', $report['totals']['resolved']]);
            fputcsv($handle, ['Tiket aktif', $report['totals']['active']]);
            fputcsv($handle, [
                'Rata-rata waktu respons (jam)',
                $report['response']['average_hours'] ?? '-',
            ]);
            fputcsv($handle, [
                'Rata-rata waktu penyelesaian (jam)',
                $report['resolution']['average_hours'] ?? '-',
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Status', 'Jumlah']);
            foreach ($report['statusCounts'] as $status) {
                fputcsv($handle, [$status['label'], $status['count']]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['Kategori', 'Jumlah']);
            foreach ($report['categories'] as $category) {
                fputcsv($handle, [$category['name'], $category['count']]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['Departemen', 'Jumlah']);
            foreach ($report['departments'] as $department) {
                fputcsv($handle, [$department['name'], $department['count']]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Display a print-friendly version of the monthly report.
     */
    public function print(Request $request, TicketReport $reports): View
    {
        [$year, $month] = $this->period($request);

        return view('reports.print', [
            'report' => $reports->forMonth($year, $month),
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function period(Request $request): array
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        return [
            (int) ($validated['year'] ?? now()->year),
            (int) ($validated['month'] ?? now()->month),
        ];
    }

    /**
     * @return array<int, array{value: int, label: string}>
     */
    private function monthOptions(): array
    {
        return array_map(fn (int $month): array => [
            'value' => $month,
            'label' => self::MONTHS[$month],
        ], range(1, 12));
    }

    /**
     * @return array<int, int>
     */
    private function yearOptions(int $selected): array
    {
        $years = range(now()->year - 4, now()->year + 1);

        if (! in_array($selected, $years, true)) {
            $years[] = $selected;
            sort($years);
        }

        return $years;
    }
}
