<?php

namespace App\Services;

use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\NotificationLog;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

class TicketEventNotifier
{
    public function __construct(private readonly TicketNotificationMessage $messages) {}

    /**
     * Notify the team when a ticket priority becomes High or Critical.
     */
    public function priorityChanged(Ticket $ticket, ?TicketPriority $oldPriority, TicketPriority $newPriority): void
    {
        if ($oldPriority === $newPriority) {
            return;
        }

        if (! in_array($newPriority, [TicketPriority::High, TicketPriority::Critical], true)) {
            return;
        }

        $this->queue(
            $ticket,
            'ticket.priority_changed',
            $this->messages->forPriorityChanged($ticket, $oldPriority, $newPriority),
        );
    }

    /**
     * Notify the team when new IT personnel are assigned to a ticket.
     *
     * @param  array<int, string>  $personnelNames
     */
    public function assigned(Ticket $ticket, array $personnelNames): void
    {
        if ($personnelNames === []) {
            return;
        }

        $this->queue(
            $ticket,
            'ticket.assigned',
            $this->messages->forAssignment($ticket, $personnelNames),
        );
    }

    /**
     * Notify the team when a ticket is resolved.
     */
    public function resolved(Ticket $ticket): void
    {
        $this->queue($ticket, 'ticket.resolved', $this->messages->forResolved($ticket));
    }

    /**
     * Notify the team when a ticket is reopened.
     */
    public function reopened(Ticket $ticket): void
    {
        $this->queue($ticket, 'ticket.reopened', $this->messages->forReopened($ticket));
    }

    /**
     * Notify the team when a ticket passes its resolution SLA.
     */
    public function slaOverdue(Ticket $ticket, Carbon $dueAt): void
    {
        $this->queue(
            $ticket,
            'ticket.sla_overdue',
            $this->messages->forSlaOverdue($ticket, $dueAt),
        );
    }

    private function queue(Ticket $ticket, string $eventType, string $message): void
    {
        $log = NotificationLog::query()->create([
            'ticket_id' => $ticket->id,
            'channel' => 'telegram',
            'event_type' => $eventType,
            'destination' => config('services.telegram.chat_id'),
            'message' => $message,
            'status' => NotificationStatus::Pending,
        ]);

        SendTelegramTicketNotification::dispatch($log->id);
    }
}
