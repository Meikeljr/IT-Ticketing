<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAssignment;
use App\Models\TicketResolution;
use App\Models\TicketStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    /**
     * Display all tickets for the IT team.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $tickets = Ticket::query()
            ->with(['category:id,name', 'location:id,name', 'creator:id,name'])
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['search'] ?? null,
                fn ($query, string $search) => $query->where(function ($query) use ($search): void {
                    $query->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                }),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/tickets/index', [
            'tickets' => $tickets->through(fn (Ticket $ticket): array => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'title' => $ticket->title,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'priority' => $ticket->priority->value,
                'priority_label' => $ticket->priority->label(),
                'category' => $ticket->category?->name,
                'location' => $ticket->location?->name,
                'creator' => $ticket->creator?->name,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ]),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            'statuses' => array_map(
                fn (TicketStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                TicketStatus::cases(),
            ),
        ]);
    }

    /**
     * Display the full internal view of a ticket.
     */
    public function show(Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'creator:id,name,email',
            'category:id,name',
            'location:id,name',
            'assignments.personnel:id,name',
            'activities.personnel:id,name',
            'resolutions.personnel:id,name',
            'statusHistories.changedBy:id,name',
        ]);

        return Inertia::render('admin/tickets/show', [
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'asset_information' => $ticket->asset_information,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'priority' => $ticket->priority->value,
                'priority_label' => $ticket->priority->label(),
                'category' => $ticket->category?->name,
                'location' => $ticket->location?->name,
                'creator' => [
                    'name' => $ticket->creator?->name,
                    'email' => $ticket->creator?->email,
                ],
                'created_at' => $ticket->created_at?->toIso8601String(),
                'resolved_at' => $ticket->resolved_at?->toIso8601String(),
                'closed_at' => $ticket->closed_at?->toIso8601String(),
            ],
            'assignments' => $ticket->assignments
                ->sortBy('assigned_at')
                ->values()
                ->map(fn (TicketAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'personnel' => $assignment->personnel?->name,
                    'assigned_at' => $assignment->assigned_at->toIso8601String(),
                    'unassigned_at' => $assignment->unassigned_at?->toIso8601String(),
                ])
                ->all(),
            'activities' => $ticket->activities
                ->sortBy('created_at')
                ->values()
                ->map(fn (TicketActivity $activity): array => [
                    'id' => $activity->id,
                    'activity_type' => $activity->activity_type,
                    'visibility' => $activity->visibility->value,
                    'visibility_label' => $activity->visibility->label(),
                    'description' => $activity->description,
                    'personnel' => $activity->personnel?->name,
                    'created_at' => $activity->created_at?->toIso8601String(),
                ])
                ->all(),
            'resolutions' => $ticket->resolutions
                ->sortBy('resolved_at')
                ->values()
                ->map(fn (TicketResolution $resolution): array => [
                    'id' => $resolution->id,
                    'resolution_notes' => $resolution->resolution_notes,
                    'personnel' => $resolution->personnel?->name,
                    'resolved_at' => $resolution->resolved_at->toIso8601String(),
                ])
                ->all(),
            'statusHistories' => $ticket->statusHistories
                ->sortBy('created_at')
                ->values()
                ->map(fn (TicketStatusHistory $history): array => [
                    'id' => $history->id,
                    'old_status_label' => $history->old_status === null
                        ? null
                        : TicketStatus::tryFrom($history->old_status)?->label(),
                    'new_status_label' => TicketStatus::tryFrom($history->new_status)?->label(),
                    'changed_by' => $history->changedBy?->name,
                    'note' => $history->note,
                    'created_at' => $history->created_at?->toIso8601String(),
                ])
                ->all(),
        ]);
    }
}
