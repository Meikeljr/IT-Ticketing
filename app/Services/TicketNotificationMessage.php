<?php

namespace App\Services;

use App\Models\Ticket;

class TicketNotificationMessage
{
    /**
     * Build the Telegram message for a newly created ticket.
     */
    public function forNewTicket(Ticket $ticket): string
    {
        $ticket->loadMissing(['category:id,name', 'department:id,name']);

        $url = route('admin.tickets.show', $ticket);
        $lines = [
            '<b>Tiket IT Baru</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Kategori: '.e($ticket->category->name ?? '-'),
            'Departemen: '.e($ticket->department->name ?? '-'),
        ];

        if ($ticket->location_text !== null && $ticket->location_text !== '') {
            $lines[] = 'Lokasi: '.e($ticket->location_text);
        }

        $lines[] = 'Waktu: '.e(
            $ticket->created_at !== null
                ? $ticket->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i').' WITA'
                : '-',
        );
        $lines[] = 'Tautan: '.e($url);

        return implode("\n", $lines);
    }
}
