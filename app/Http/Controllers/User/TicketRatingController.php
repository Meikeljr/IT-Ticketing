<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRatingRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TicketRatingController extends Controller
{
    /**
     * Store the reporter's rating for a resolved or closed ticket.
     */
    public function store(StoreTicketRatingRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->rating()->create([
            'user_id' => $request->user()->id,
            'rating' => $request->integer('rating'),
            'comment' => $request->filled('comment')
                ? $request->string('comment')->trim()->value()
                : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Terima kasih atas penilaian Anda.')]);

        return to_route('tickets.show', $ticket);
    }
}
