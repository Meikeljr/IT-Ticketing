<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    /**
     * Display the tickets owned by the authenticated user.
     *
     * Internal assignments and personnel data are never included here.
     */
    public function index(Request $request): Response
    {
        $tickets = Ticket::query()
            ->ownedBy($request->user())
            ->with(['category:id,name', 'location:id,name'])
            ->latest()
            ->paginate(15);

        return Inertia::render('user/tickets/index', [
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
                'created_at' => $ticket->created_at?->toIso8601String(),
            ]),
        ]);
    }
}
