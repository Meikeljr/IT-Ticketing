<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TicketAssignmentManager
{
    /**
     * Synchronize active IT personnel assignments while preserving history.
     *
     * @param  array<int, int>  $personnelIds
     */
    public function sync(Ticket $ticket, array $personnelIds): void
    {
        $desiredIds = Collection::make($personnelIds)
            ->map(fn (int|string $id): int => (int) $id)
            ->unique()
            ->values();

        DB::transaction(function () use ($ticket, $desiredIds): void {
            $now = now();

            /** @var Collection<int, TicketAssignment> $activeAssignments */
            $activeAssignments = $ticket->assignments()
                ->whereNull('unassigned_at')
                ->get();

            foreach ($activeAssignments as $assignment) {
                if (! $desiredIds->contains($assignment->it_personnel_id)) {
                    $assignment->update(['unassigned_at' => $now]);
                }
            }

            $currentlyAssignedIds = $activeAssignments->pluck('it_personnel_id');

            foreach ($desiredIds as $personnelId) {
                if (! $currentlyAssignedIds->contains($personnelId)) {
                    $ticket->assignments()->create([
                        'it_personnel_id' => $personnelId,
                        'assigned_at' => $now,
                    ]);
                }
            }
        });
    }
}
