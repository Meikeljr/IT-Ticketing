<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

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

    /**
     * Build the Telegram message for a priority change.
     */
    public function forPriorityChanged(Ticket $ticket, ?TicketPriority $oldPriority, TicketPriority $newPriority): string
    {
        return implode("\n", [
            '<b>Prioritas Tiket Diperbarui</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Prioritas: '.e($oldPriority?->label() ?? '-').' → '.e($newPriority->label()),
            'Tautan: '.e(route('admin.tickets.show', $ticket)),
        ]);
    }

    /**
     * Build the Telegram message for a new assignment.
     *
     * @param  array<int, string>  $personnelNames
     */
    public function forAssignment(Ticket $ticket, array $personnelNames): string
    {
        return implode("\n", [
            '<b>Tiket Ditugaskan</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Personel: '.e(implode(', ', $personnelNames)),
            'Tautan: '.e(route('admin.tickets.show', $ticket)),
        ]);
    }

    /**
     * Build the Telegram message for a resolved ticket.
     */
    public function forResolved(Ticket $ticket): string
    {
        return implode("\n", [
            '<b>Tiket Diselesaikan</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Tautan: '.e(route('admin.tickets.show', $ticket)),
        ]);
    }

    /**
     * Build the Telegram message for a reopened ticket.
     */
    public function forReopened(Ticket $ticket): string
    {
        return implode("\n", [
            '<b>Tiket Dibuka Kembali</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Tautan: '.e(route('admin.tickets.show', $ticket)),
        ]);
    }

    /**
     * Build the Telegram message for a ticket that passed its resolution SLA.
     */
    public function forSlaOverdue(Ticket $ticket, Carbon $dueAt): string
    {
        $ticket->loadMissing(['category:id,name']);

        return implode("\n", [
            '<b>Tiket Melewati SLA Penyelesaian</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Kategori: '.e($ticket->category->name ?? '-'),
            'Batas: '.e($dueAt->format('d/m/Y H:i')),
            'Tautan: '.e(route('admin.tickets.show', $ticket)),
        ]);
    }
}
