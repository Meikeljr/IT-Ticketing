<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the Beranda for users and send admins straight to the ticket queue.
     *
     * Admin tidak memakai dashboard statistik sebagai halaman awal (FR-23);
     * statistik hanya tersedia pada halaman Laporan.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return to_route('admin.tickets.index');
        }

        $owned = Ticket::query()->ownedBy($user);

        $activeTickets = (clone $owned)
            ->whereIn('status', TicketStatus::activeStatuses())
            ->with(['category:id,name'])
            ->latest()
            ->limit(4)
            ->get(['id', 'ticket_number', 'title', 'status', 'category_id', 'created_at']);

        return Inertia::render('user/dashboard', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'summary' => [
                'active' => (clone $owned)
                    ->whereIn('status', [TicketStatus::Open, TicketStatus::InProgress])
                    ->count(),
                'waiting' => (clone $owned)->where('status', TicketStatus::Pending)->count(),
                'toRate' => (clone $owned)
                    ->whereIn('status', [TicketStatus::Resolved, TicketStatus::Closed])
                    ->whereDoesntHave('rating')
                    ->count(),
            ],
            'activeTicketCount' => (clone $owned)
                ->whereIn('status', TicketStatus::activeStatuses())
                ->count(),
            'activeTickets' => $activeTickets
                ->map(fn (Ticket $ticket): array => [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'title' => $ticket->title,
                    'status' => $ticket->status->value,
                    'status_label' => $ticket->status->label(),
                    'category' => $ticket->category?->name,
                    'created_at' => $ticket->created_at?->toIso8601String(),
                    'latest_update' => $ticket->activities()
                        ->visibleToUsers()
                        ->latest()
                        ->value('description'),
                ])
                ->all(),
            'recentResolved' => (clone $owned)
                ->whereIn('status', [TicketStatus::Resolved, TicketStatus::Closed])
                ->withCount('rating')
                ->orderByRaw('COALESCE(resolved_at, closed_at, updated_at) DESC')
                ->limit(3)
                ->get(['id', 'ticket_number', 'title', 'status', 'resolved_at', 'closed_at', 'updated_at'])
                ->map(fn (Ticket $ticket): array => [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'title' => $ticket->title,
                    'status' => $ticket->status->value,
                    'status_label' => $ticket->status->label(),
                    'is_rated' => $ticket->rating_count > 0,
                    'finished_at' => ($ticket->resolved_at ?? $ticket->closed_at ?? $ticket->updated_at)?->toIso8601String(),
                ])
                ->all(),
        ]);
    }
}
