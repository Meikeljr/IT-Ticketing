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

        return implode("\n", [
            '<b>Tiket IT Baru</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Kategori: '.e($ticket->category->name ?? '-'),
            'Departemen: '.e($ticket->department->name ?? '-'),
            'Waktu: '.e($ticket->created_at?->format('d/m/Y H:i') ?? '-'),
            'Tautan: '.e($url),
        ]);
    }
}
