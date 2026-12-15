<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportExcelExporter;
use App\Services\TicketReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
        $report = $this->resolveReport($request, $reports);

        return Inertia::render('admin/reports/index', [
            'report' => $report,
            'months' => $this->monthOptions(),
            'years' => $this->yearOptions($report['period']['year']),
        ]);
    }

    /**
     * Download the monthly report as an Excel workbook.
     */
    public function export(
        Request $request,
        TicketReport $reports,
        ReportExcelExporter $exporter,
    ): BinaryFileResponse {
        return $exporter->download($this->resolveReport($request, $reports));
    }

    /**
     * Display a print-friendly version of the monthly report.
     */
    public function print(Request $request, TicketReport $reports): View
    {
        return view('reports.print', [
            'report' => $this->resolveReport($request, $reports),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveReport(Request $request, TicketReport $reports): array
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('date_from'), ['after_or_equal:date_from']),
            ],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = (int) ($validated['month'] ?? now()->month);
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;

        if ($dateFrom !== null || $dateTo !== null) {
            $tz = config('app.timezone');
            $start = $dateFrom !== null
                ? Carbon::createFromFormat('Y-m-d', $dateFrom, $tz)->startOfDay()
                : Carbon::createFromFormat('Y-m-d', $dateTo, $tz)->startOfMonth();
            $end = $dateTo !== null
                ? Carbon::createFromFormat('Y-m-d', $dateTo, $tz)->endOfDay()
                : Carbon::createFromFormat('Y-m-d', $dateFrom, $tz)->endOfMonth();

            $label = ($dateFrom ?? '...').' – '.($dateTo ?? '...');

            return $reports->forPeriod($start, $end, $label, $year, $month, $dateFrom, $dateTo);
        }

        return $reports->forMonth($year, $month);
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
