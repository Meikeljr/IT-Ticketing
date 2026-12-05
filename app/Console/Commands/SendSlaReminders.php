<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketEventNotifier;
use App\Services\TicketSla;
use Illuminate\Console\Command;

class SendSlaReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:send-sla-reminders {--limit=200 : Maximum reminders to queue per run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Queue Telegram reminders for active tickets past their resolution SLA';

    /**
     * Execute the console command.
     */
    public function handle(TicketSla $sla, TicketEventNotifier $notifier): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $sent = 0;

        Ticket::query()
            ->whereIn('status', array_map(
                fn (TicketStatus $status): string => $status->value,
                TicketStatus::activeStatuses(),
            ))
            ->whereNull('sla_reminded_at')
            ->with('category:id,name,sla_response_hours,sla_resolution_hours')
            ->orderBy('id')
            ->chunkById(100, function ($tickets) use ($sla, $notifier, $limit, &$sent): bool {
                foreach ($tickets as $ticket) {
                    if ($sent >= $limit) {
                        return false;
                    }

                    if (! $sla->isResolutionOverdue($ticket)) {
                        continue;
                    }

                    $notifier->slaOverdue($ticket, $sla->resolutionDueAt($ticket));

                    $ticket->forceFill(['sla_reminded_at' => now()])->save();

                    $sent++;
                }

                return true;
            });

        $this->info("Queued {$sent} SLA reminder(s).");

        return self::SUCCESS;
    }
}
