<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the dashboard for the authenticated user's role.
     */
    public function __invoke(Request $request, TicketReport $reports): Response
    {
        $user = $request->user();
        $query = Ticket::query();

        if (! $user->isAdmin()) {
            $query->ownedBy($user);
        }

        return Inertia::render($user->isAdmin() ? 'admin/dashboard' : 'user/dashboard', [
            'statusCounts' => $this->statusCounts($query),
            'totals' => $this->totals($query),
            'recentTickets' => $this->recentTickets($query),
            ...($user->isAdmin()
                ? ['monthlyReport' => $reports->forMonth(now()->year, now()->month)]
                : []),
        ]);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return array<int, array{value: string, label: string, count: int}>
     */
    private function statusCounts(Builder $query): array
    {
        $counts = (clone $query)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return array_map(fn (TicketStatus $status): array => [
            'value' => $status->value,
            'label' => $status->label(),
            'count' => (int) ($counts[$status->value] ?? 0),
        ], TicketStatus::cases());
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return array{all: int, active: int}
     */
    private function totals(Builder $query): array
    {
        return [
            'all' => (clone $query)->count(),
            'active' => (clone $query)
                ->whereIn('status', TicketStatus::activeStatuses())
                ->count(),
        ];
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return array<int, array<string, mixed>>
     */
    private function recentTickets(Builder $query): array
    {
        return (clone $query)
            ->with(['category:id,name', 'department:id,name'])
            ->latest()
            ->limit(5)
            ->get(['id', 'ticket_number', 'title', 'status', 'priority', 'category_id', 'department_id', 'created_at'])
            ->map(fn (Ticket $ticket): array => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'title' => $ticket->title,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'priority' => $ticket->priority?->value,
                'priority_label' => $ticket->priority?->label(),
                'category' => $ticket->category?->name,
                'department' => $ticket->department?->name,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
