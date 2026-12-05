<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketStatusUpdater
{
    /**
     * Move a ticket to a new status and record the change.
     *
     * Resolution and closure timestamps follow the status: they are set when
     * the ticket is resolved or closed and cleared when it is reopened.
     *
     * @throws ValidationException
     */
    public function update(Ticket $ticket, TicketStatus $newStatus, User $changedBy, ?string $note = null): void
    {
        $oldStatus = $ticket->status;

        if (! $oldStatus->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'status' => __('Status tidak dapat diubah dari :from ke :to.', [
                    'from' => $oldStatus->label(),
                    'to' => $newStatus->label(),
                ]),
            ]);
        }

        DB::transaction(function () use ($ticket, $oldStatus, $newStatus, $changedBy, $note): void {
            $ticket->forceFill([
                'status' => $newStatus,
                'resolved_at' => $this->resolvedAt($ticket, $newStatus),
                'closed_at' => $this->closedAt($ticket, $newStatus),
                'sla_reminded_at' => $this->slaRemindedAt($ticket, $newStatus),
            ])->save();

            $ticket->statusHistories()->create([
                'old_status' => $oldStatus->value,
                'new_status' => $newStatus->value,
                'changed_by' => $changedBy->id,
                'note' => $note,
            ]);
        });
    }

    private function resolvedAt(Ticket $ticket, TicketStatus $newStatus): ?DateTimeInterface
    {
        return match ($newStatus) {
            TicketStatus::Resolved => $ticket->resolved_at ?? now(),
            TicketStatus::Reopened => null,
            default => $ticket->resolved_at,
        };
    }

    private function closedAt(Ticket $ticket, TicketStatus $newStatus): ?DateTimeInterface
    {
        return match ($newStatus) {
            TicketStatus::Closed => $ticket->closed_at ?? now(),
            TicketStatus::Reopened => null,
            default => $ticket->closed_at,
        };
    }

    private function slaRemindedAt(Ticket $ticket, TicketStatus $newStatus): ?DateTimeInterface
    {
        return $newStatus === TicketStatus::Reopened
            ? null
            : $ticket->sla_reminded_at;
    }
}
