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
     * The moment resolution is due, measured from started_at (or created_at if completed directly).
     */
    public function resolutionDueAt(Ticket $ticket): Carbon
    {
        return $this->resolutionStartAt($ticket)->addHours($this->targets($ticket)['resolution_hours']);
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
        if ($ticket->started_at === null) {
            return false;
        }

        return in_array($ticket->status, TicketStatus::activeStatuses(), true)
            && now()->greaterThan($this->resolutionDueAt($ticket));
    }

    /**
     * Build the SLA status and completion duration for the admin ticket detail page.
     *
     * @return array{
     *     reported_at: string,
     *     completed_at: string|null,
     *     duration_minutes: int|null,
     *     status: 'met'|'not_met'|'within'
     * }
     */
    public function summary(Ticket $ticket): array
    {
        $reportedAt = $this->createdAt($ticket);
        $startReference = $this->resolutionStartAt($ticket);
        $completedAt = $ticket->resolved_at ?? $ticket->closed_at;

        if ($completedAt !== null) {
            $status = $completedAt->greaterThan($this->resolutionDueAt($ticket)) ? 'not_met' : 'met';
        } elseif (in_array($ticket->status, TicketStatus::activeStatuses(), true)) {
            $status = $ticket->started_at !== null && $this->isResolutionOverdue($ticket)
                ? 'not_met'
                : 'within';
        } else {
            $status = 'not_met';
        }

        return [
            'reported_at' => $reportedAt->toIso8601String(),
            'completed_at' => $completedAt?->toIso8601String(),
            'duration_minutes' => $completedAt === null
                ? null
                : max(0, intdiv($completedAt->getTimestamp() - $startReference->getTimestamp(), 60)),
            'status' => $status,
        ];
    }

    private function resolutionStartAt(Ticket $ticket): Carbon
    {
        return Carbon::parse($ticket->started_at ?? $ticket->created_at ?? now());
    }

    private function createdAt(Ticket $ticket): Carbon
    {
        return Carbon::parse($ticket->created_at ?? now());
    }
}
