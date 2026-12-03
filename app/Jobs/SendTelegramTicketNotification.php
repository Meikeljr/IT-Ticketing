<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\NotificationLog;
use App\Services\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendTelegramTicketNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $notificationLogId) {}

    /**
     * Send the stored notification message and record the outcome.
     *
     * Failures are recorded on the notification log and never bubble up, so a
     * Telegram outage can never undo or block a saved ticket.
     */
    public function handle(TelegramNotifier $notifier): void
    {
        $log = NotificationLog::query()->find($this->notificationLogId);

        if ($log === null || $log->status !== NotificationStatus::Pending) {
            return;
        }

        try {
            $notifier->send($log->message);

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
}
