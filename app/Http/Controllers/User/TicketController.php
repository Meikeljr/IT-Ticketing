<?php

namespace App\Http\Controllers\User;

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\Category;
use App\Models\Location;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketResolution;
use App\Models\TicketStatusHistory;
use App\Services\TicketNotificationMessage;
use App\Services\TicketNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketNumberGenerator $ticketNumbers,
        private readonly TicketNotificationMessage $notificationMessages,
    ) {}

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
                'priority' => $ticket->priority?->value,
                'priority_label' => $ticket->priority?->label(),
                'category' => $ticket->category?->name,
                'location' => $ticket->location?->name,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Show the form for creating a new ticket.
     */
    public function create(): Response
    {
        return Inertia::render('user/tickets/create', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'locations' => Location::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created ticket for the authenticated user.
     */
    public function store(StoreTicketRequest $request): RedirectResponse
    {
        [$ticket, $notificationLog] = DB::transaction(function () use ($request): array {
            $description = $request->string('description')->trim()->value();

            $ticket = Ticket::query()->create([
                'ticket_number' => $this->ticketNumbers->next(),
                'created_by' => $request->user()->id,
                'category_id' => $request->integer('category_id'),
                'location_id' => $request->filled('location_id') ? $request->integer('location_id') : null,
                'title' => Str::of($description)->squish()->limit(120)->value(),
                'description' => $description,
                'asset_information' => $request->filled('asset_information')
                    ? $request->string('asset_information')->trim()->value()
                    : null,
                'priority' => null,
                'status' => TicketStatus::Open,
            ]);

            $ticket->statusHistories()->create([
                'old_status' => null,
                'new_status' => TicketStatus::Open->value,
                'changed_by' => $request->user()->id,
                'note' => null,
            ]);

            $ticket->activities()->create([
                'it_personnel_id' => null,
                'activity_type' => 'created',
                'visibility' => ActivityVisibility::Public,
                'description' => 'Tiket dibuat oleh pelapor.',
            ]);

            $notificationLog = NotificationLog::query()->create([
                'ticket_id' => $ticket->id,
                'channel' => 'telegram',
                'event_type' => 'ticket.created',
                'destination' => config('services.telegram.chat_id'),
                'message' => $this->notificationMessages->forNewTicket($ticket),
                'status' => NotificationStatus::Pending,
            ]);

            return [$ticket, $notificationLog];
        });

        SendTelegramTicketNotification::dispatch($notificationLog->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tiket berhasil dibuat.')]);

        return to_route('tickets.show', $ticket);
    }

    /**
     * Display the ticket for its owner.
     *
     * Only public activities and public resolution summaries are exposed;
     * assignments, IT personnel identities, and internal notes never reach this response.
     */
    public function show(Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['category:id,name', 'location:id,name']);

        return Inertia::render('user/tickets/show', [
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'asset_information' => $ticket->asset_information,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'priority' => $ticket->priority?->value,
                'priority_label' => $ticket->priority?->label(),
                'category' => $ticket->category?->name,
                'location' => $ticket->location?->name,
                'created_at' => $ticket->created_at?->toIso8601String(),
                'resolved_at' => $ticket->resolved_at?->toIso8601String(),
                'closed_at' => $ticket->closed_at?->toIso8601String(),
            ],
            'activities' => $ticket->activities()
                ->visibleToUsers()
                ->orderBy('created_at')
                ->get(['id', 'activity_type', 'description', 'created_at'])
                ->map(fn (TicketActivity $activity): array => [
                    'id' => $activity->id,
                    'activity_type' => $activity->activity_type,
                    'description' => $activity->description,
                    'created_at' => $activity->created_at?->toIso8601String(),
                ])
                ->all(),
            'resolutions' => $ticket->resolutions()
                ->orderBy('resolved_at')
                ->get(['id', 'resolution_notes', 'resolved_at'])
                ->map(fn (TicketResolution $resolution): array => [
                    'id' => $resolution->id,
                    'resolution_notes' => $resolution->resolution_notes,
                    'resolved_at' => $resolution->resolved_at->toIso8601String(),
                ])
                ->all(),
            'statusHistories' => $ticket->statusHistories()
                ->orderBy('created_at')
                ->get(['id', 'old_status', 'new_status', 'created_at'])
                ->map(fn (TicketStatusHistory $history): array => [
                    'id' => $history->id,
                    'old_status_label' => $history->old_status === null
                        ? null
                        : TicketStatus::tryFrom($history->old_status)?->label(),
                    'new_status_label' => TicketStatus::tryFrom($history->new_status)?->label(),
                    'created_at' => $history->created_at?->toIso8601String(),
                ])
                ->all(),
        ]);
    }
}
