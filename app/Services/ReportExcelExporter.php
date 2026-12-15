<?php

namespace App\Services;

use App\Support\XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExcelExporter
{
    public function __construct(private readonly XlsxWriter $writer) {}

    /**
     * Build a downloadable Excel workbook from a monthly report.
     *
     * @param  array<string, mixed>  $report
     */
    public function download(array $report): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'ticketing-report-');

        if ($path === false) {
            throw new \RuntimeException(__('Berkas sementara Excel tidak dapat dibuat.'));
        }

        try {
            $this->writer->write(
                $path,
                $this->rows($report),
                'Laporan',
                [38, 16, 20, 36],
            );
        } catch (\Throwable $exception) {
            @unlink($path);

            throw $exception;
        }

        $filename = sprintf(
            'laporan-tiket-%04d-%02d.xlsx',
            $report['period']['year'],
            $report['period']['month'],
        );

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, array{cells: array<int, string|int|float|null>, style?: string}>
     */
    private function rows(array $report): array
    {
        $formatMinutes = static function (?int $minutes): string {
            if ($minutes === null) {
                return '-';
            }

            $hours = intdiv($minutes, 60);
            $remaining = $minutes % 60;

            if ($hours === 0) {
                return $remaining.' menit';
            }

            return $remaining === 0
                ? $hours.' jam'
                : $hours.' jam '.$remaining.' menit';
        };

        $rows = [
            ['cells' => ['Laporan Tiket IT'], 'style' => 'title'],
            ['cells' => ['Periode', $report['period']['label']]],
            ['cells' => []],
            ['cells' => ['Ringkasan', 'Nilai'], 'style' => 'header'],
            ['cells' => ['Tiket dibuat', $report['totals']['created']]],
            ['cells' => ['Tiket selesai', $report['totals']['resolved']]],
            ['cells' => ['Tiket aktif', $report['totals']['active']]],
            ['cells' => ['SLA terpenuhi', $report['sla']['met']]],
            ['cells' => ['SLA tidak terpenuhi', $report['sla']['not_met']]],
            ['cells' => ['SLA compliance (%)', $report['sla']['compliance_percent'] ?? '-']],
            ['cells' => ['Rata-rata waktu respons', $formatMinutes($report['response']['average_minutes'])]],
            ['cells' => ['Rata-rata waktu penyelesaian', $formatMinutes($report['resolution']['average_minutes'])]],
            ['cells' => []],
            ['cells' => ['Status', 'Jumlah'], 'style' => 'header'],
        ];

        foreach ($report['statusCounts'] as $status) {
            $rows[] = ['cells' => [$status['label'], $status['count']]];
        }

        $rows[] = ['cells' => []];
        $rows[] = [
            'cells' => ['Kategori', 'Jumlah', 'Jumlah Pengerjaan', 'Rata-rata Waktu Penyelesaian'],
            'style' => 'header',
        ];

        foreach ($report['categories'] as $category) {
            $rows[] = [
                'cells' => [
                    $category['name'],
                    $category['count'],
                    $category['completed_count'],
                    $formatMinutes($category['average_duration_minutes']),
                ],
            ];
        }

        $rows[] = ['cells' => []];
        $rows[] = ['cells' => ['Departemen', 'Jumlah'], 'style' => 'header'];

        foreach ($report['departments'] as $department) {
            $rows[] = ['cells' => [$department['name'], $department['count']]];
        }

        return $rows;
    }
}
