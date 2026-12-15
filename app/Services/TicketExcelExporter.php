<?php

namespace App\Services;

use App\Models\Ticket;
use App\Support\XlsxWriter;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketExcelExporter
{
    public function __construct(
        private readonly XlsxWriter $writer,
        private readonly TicketSla $ticketSla,
    ) {}

    /**
     * Build a downloadable Excel workbook containing the given tickets.
     *
     * @param  Collection<int, Ticket>  $tickets
     */
    public function download(Collection $tickets): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'ticketing-tickets-');

        if ($path === false) {
            throw new \RuntimeException(__('Berkas sementara Excel tidak dapat dibuat.'));
        }

        try {
            $this->writer->write(
                $path,
                $this->rows($tickets),
                'Tiket',
                [18, 35, 50, 22, 22, 22, 24, 30, 12, 14, 18, 18, 18, 18, 16, 16, 22, 40, 10, 40],
            );
        } catch (\Throwable $exception) {
            @unlink($path);

            throw $exception;
        }

        $filename = sprintf('data-tiket-%s.xlsx', now()->format('Y-m-d_His'));

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     * @return array<int, array{cells: array<int, string|int|float|null>, style?: string}>
     */
    private function rows(Collection $tickets): array
    {
        $rows = [
            ['cells' => ['Data Tiket IT'], 'style' => 'title'],
            ['cells' => ['Diekspor', now()->format('d/m/Y H:i')]],
            ['cells' => []],
            [
                'cells' => [
                    'Nomor Tiket',
                    'Judul',
                    'Deskripsi',
                    'Pelapor',
                    'Departemen',
                    'Kategori',
                    'Lokasi',
                    'Informasi Aset',
                    'Prioritas',
                    'Status',
                    'Dibuat',
                    'Mulai',
                    'Selesai',
                    'Ditutup',
                    'Durasi',
                    'SLA',
                    'Personel Penyelesai',
                    'Ringkasan Penyelesaian',
                    'Rating',
                    'Komentar Rating',
                ],
                'style' => 'header',
            ],
        ];

        foreach ($tickets as $ticket) {
            $sla = $this->ticketSla->summary($ticket);
            $resolution = $ticket->resolutions->first();

            $rows[] = [
                'cells' => [
                    $ticket->ticket_number,
                    $ticket->title,
                    $ticket->description,
                    $ticket->creator?->name,
                    $ticket->department?->name,
                    $ticket->category?->name,
                    $ticket->location_text,
                    $ticket->asset_information,
                    $ticket->priority?->label(),
                    $ticket->status->label(),
                    $this->formatDateTime($ticket->created_at),
                    $this->formatDateTime($ticket->started_at),
                    $this->formatDateTime($ticket->resolved_at),
                    $this->formatDateTime($ticket->closed_at),
                    $this->formatMinutes($sla['duration_minutes']),
                    $this->slaLabel($sla['status']),
                    $resolution?->personnel?->name,
                    $resolution?->resolution_notes,
                    $ticket->rating?->rating,
                    $ticket->rating?->comment,
                ],
            ];
        }

        return $rows;
    }

    private function formatDateTime(?CarbonInterface $value): string
    {
        return $value?->format('d/m/Y H:i') ?? '-';
    }

    private function formatMinutes(?int $minutes): string
    {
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
    }

    private function slaLabel(string $status): string
    {
        return match ($status) {
            'met' => 'Terpenuhi',
            'not_met' => 'Tidak terpenuhi',
            default => 'Dalam SLA',
        };
    }
}
