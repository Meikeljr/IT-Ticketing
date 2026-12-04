<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketResolution;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TicketResolver
{
    public function __construct(private readonly TicketStatusUpdater $statusUpdater) {}

    /**
     * Record a ticket resolution and move the ticket to Resolved.
     */
    public function resolve(Ticket $ticket, int $resolvedByPersonnelId, string $resolutionNotes, User $changedBy): TicketResolution
    {
        return DB::transaction(function () use ($ticket, $resolvedByPersonnelId, $resolutionNotes, $changedBy): TicketResolution {
            $this->statusUpdater->update($ticket, TicketStatus::Resolved, $changedBy);

            return $ticket->resolutions()->create([
                'resolved_by' => $resolvedByPersonnelId,
                'resolution_notes' => $resolutionNotes,
                'resolved_at' => $ticket->resolved_at ?? now(),
            ]);
        });
    }
}
