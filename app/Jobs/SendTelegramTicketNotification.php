<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Services\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendTelegramTicketNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $notificationLogId) {}

    /**
     * Send the ticket notification and record the outcome.
     *
     * Failures are recorded on the notification log and never bubble up, so a
     * Telegram outage can never undo or block a saved ticket.
     */
    public function handle(TelegramNotifier $notifier): void
    {
        $log = NotificationLog::query()
            ->with(['ticket.category:id,name', 'ticket.location:id,name'])
            ->find($this->notificationLogId);

        if ($log === null || $log->status !== NotificationStatus::Pending || $log->ticket === null) {
            return;
        }

        try {
            $notifier->send($this->message($log->ticket));

            $log->update([
                'status' => NotificationStatus::Sent,
                'response' => null,
                'sent_at' => now(),
            ]);
        } catch (Throwable) {
            $log->update([
                'status' => NotificationStatus::Failed,
                'response' => 'Pengiriman Telegram gagal. Periksa konfigurasi dan log notifikasi.',
            ]);
        }
    }

    private function message(Ticket $ticket): string
    {
        $url = route('admin.tickets.index');
        $categoryName = $ticket->category?->name;
        $locationName = $ticket->location?->name;

        return implode("\n", [
            '<b>Tiket IT Baru</b>',
            'Nomor: '.e($ticket->ticket_number),
            'Judul: '.e($ticket->title),
            'Kategori: '.e($categoryName ?? '-'),
            'Lokasi: '.e($locationName ?? '-'),
            'Waktu: '.e($ticket->created_at?->format('d/m/Y H:i') ?? '-'),
            'Tautan: '.e($url),
        ]);
    }
}
