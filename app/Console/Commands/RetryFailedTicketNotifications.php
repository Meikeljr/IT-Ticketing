<?php

namespace App\Console\Commands;

use App\Enums\NotificationStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\NotificationLog;
use Illuminate\Console\Command;

class RetryFailedTicketNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:retry-notifications {--limit=50 : Maximum number of logs to retry}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Re-queue failed Telegram notifications for new tickets';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $logs = NotificationLog::query()
            ->where('channel', 'telegram')
            ->where('event_type', 'ticket.created')
            ->where('status', NotificationStatus::Failed)
            ->whereNotNull('ticket_id')
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($logs as $log) {
            $log->update([
                'status' => NotificationStatus::Pending,
                'response' => null,
            ]);

            SendTelegramTicketNotification::dispatch($log->id);
        }

        $this->info("Re-queued {$logs->count()} failed notification(s).");

        return self::SUCCESS;
    }
}
