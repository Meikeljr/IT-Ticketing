<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

class TicketSla
{
    /**
     * Resolve the effective SLA targets for a ticket.
     *
     * Category overrides win over the priority defaults; tickets without a
     * priority use the configured fallback targets.
     *
     * @return array{response_hours: int, resolution_hours: int}
     */
    public function targets(Ticket $ticket): array
    {
        $ticket->loadMissing('category:id,sla_response_hours,sla_resolution_hours');

        /** @var array<string, array{response_hours: int, resolution_hours: int}> $priorities */
        $priorities = config('ticketing.sla.priorities', []);

        /** @var array{response_hours: int, resolution_hours: int} $fallback */
        $fallback = config('ticketing.sla.fallback', [
            'response_hours' => 8,
            'resolution_hours' => 48,
        ]);

        $defaults = $ticket->priority === null
            ? $fallback
            : ($priorities[$ticket->priority->value] ?? $fallback);

        return [
            'response_hours' => $ticket->category->sla_response_hours
                ?? $defaults['response_hours'],
            'resolution_hours' => $ticket->category->sla_resolution_hours
                ?? $defaults['resolution_hours'],
        ];
    }

    /**
     * The moment a first response is due.
     */
    public function responseDueAt(Ticket $ticket): Carbon
    {
        return $this->createdAt($ticket)->addHours($this->targets($ticket)['response_hours']);
    }

    /**
     * The moment resolution is due.
     */
    public function resolutionDueAt(Ticket $ticket): Carbon
    {
        return $this->createdAt($ticket)->addHours($this->targets($ticket)['resolution_hours']);
    }

    /**
     * The first status transition recorded for the ticket, if any.
     */
    public function respondedAt(Ticket $ticket): ?Carbon
    {
        return $ticket->statusHistories()
            ->whereNotNull('old_status')
            ->orderBy('created_at')
            ->first(['created_at'])
            ?->created_at;
    }

    public function isResponseOverdue(Ticket $ticket): bool
    {
        return $this->respondedAt($ticket) === null
            && now()->greaterThan($this->responseDueAt($ticket));
    }

    public function isResolutionOverdue(Ticket $ticket): bool
    {
        return in_array($ticket->status, TicketStatus::activeStatuses(), true)
            && now()->greaterThan($this->resolutionDueAt($ticket));
    }

    /**
     * Build a serializable SLA summary for the admin ticket detail page.
     *
     * @return array{
     *     response_due_at: string,
     *     resolution_due_at: string,
     *     response_hours: int,
     *     resolution_hours: int,
     *     responded_at: string|null,
     *     response_overdue: bool,
     *     resolution_overdue: bool
     * }
     */
    public function summary(Ticket $ticket): array
    {
        $targets = $this->targets($ticket);
        $respondedAt = $this->respondedAt($ticket);

        return [
            'response_due_at' => $this->responseDueAt($ticket)->toIso8601String(),
            'resolution_due_at' => $this->resolutionDueAt($ticket)->toIso8601String(),
            'response_hours' => $targets['response_hours'],
            'resolution_hours' => $targets['resolution_hours'],
            'responded_at' => $respondedAt?->toIso8601String(),
            'response_overdue' => $this->isResponseOverdue($ticket),
            'resolution_overdue' => $this->isResolutionOverdue($ticket),
        ];
    }

    private function createdAt(Ticket $ticket): Carbon
    {
        return Carbon::parse($ticket->created_at ?? now());
    }
}
