<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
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
}
