<?php

namespace App\Http\Controllers\User;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAttachment;
use App\Models\TicketResolution;
use App\Models\TicketStatusHistory;
use App\Services\TicketCreator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    /**
     * Display the tickets owned by the authenticated user.
     *
     * Personel IT dan catatan internal tidak pernah disertakan di sini.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'completed', 'all'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $filters['status'] ?? 'active';

        $tickets = Ticket::query()
            ->ownedBy($request->user())
            ->when(
                $status === 'active',
                fn ($query) => $query->whereIn('status', TicketStatus::activeStatuses()),
            )
            ->when(
                $status === 'completed',
                fn ($query) => $query->whereIn('status', [TicketStatus::Resolved, TicketStatus::Closed]),
            )
            ->when(
                $filters['search'] ?? null,
                fn ($query, string $search) => $query->where(function ($query) use ($search): void {
                    $query->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                }),
            )
            ->with(['category:id,name', 'department:id,name'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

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
                'department' => $ticket->department?->name,
                'location_text' => $ticket->location_text,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ]),
            'filters' => [
                'status' => $status,
                'search' => $filters['search'] ?? null,
            ],
        ]);
    }

    /**
     * Show the form for creating a new ticket.
     */
    public function create(Request $request): Response
    {
        $initial = $request->validate([
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'desc' => ['nullable', 'string', 'max:5000'],
        ]);

        $initialCategoryId = isset($initial['category'])
            ? Category::query()
                ->where('is_active', true)
                ->whereKey($initial['category'])
                ->value('id')
            : null;

        return Inertia::render('user/tickets/create', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'departments' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'defaultDepartmentId' => $request->user()->department_id,
            'initialCategoryId' => $initialCategoryId,
            'initialDescription' => $initial['desc'] ?? null,
            'priorities' => array_map(
                fn (TicketPriority $priority): array => [
                    'value' => $priority->value,
                    'label' => $priority->label(),
                ],
                TicketPriority::cases(),
            ),
        ]);
    }

    /**
     * Store a newly created ticket for the authenticated user.
     */
    public function store(StoreTicketRequest $request, TicketCreator $ticketCreator): RedirectResponse
    {
        /** @var array<int, UploadedFile> $attachments */
        $attachments = $request->file('attachments', []);

        [$ticket, $notificationLog] = $ticketCreator->create(
            owner: $request->user(),
            actor: $request->user(),
            categoryId: $request->integer('category_id'),
            description: $request->string('description')->trim()->value(),
            departmentId: $request->integer('department_id'),
            locationText: $request->filled('location_text')
                ? $request->string('location_text')->trim()->value()
                : null,
            assetInformation: $request->filled('asset_information')
                ? $request->string('asset_information')->trim()->value()
                : null,
            priority: $request->filled('priority')
                ? TicketPriority::from($request->string('priority')->value())
                : null,
            activityNote: 'Tiket dibuat oleh pelapor.',
            attachments: $attachments,
        );

        if ($notificationLog !== null) {
            SendTelegramTicketNotification::dispatch($notificationLog->id);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tiket berhasil dibuat.')]);

        return to_route('tickets.show', $ticket);
    }

    /**
     * Display the ticket for its owner.
     *
     * Only public activities and public resolution summaries are exposed;
     * IT personnel identities and internal notes never reach this response.
     */
    public function show(Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['category:id,name', 'department:id,name']);

        $rating = $ticket->rating()->first(['id', 'rating', 'comment', 'created_at']);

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
                'department' => $ticket->department?->name,
                'location_text' => $ticket->location_text,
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
            'attachments' => $ticket->attachments()
                ->orderBy('id')
                ->get(['id', 'original_name', 'mime_type', 'size', 'created_at'])
                ->map(fn (TicketAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size,
                    'url' => route('tickets.attachments.download', [$ticket, $attachment]),
                    'created_at' => $attachment->created_at?->toIso8601String(),
                ])
                ->all(),
            'rating' => $rating === null
                ? null
                : [
                    'id' => $rating->id,
                    'rating' => $rating->rating,
                    'comment' => $rating->comment,
                    'created_at' => $rating->created_at?->toIso8601String(),
                ],
            'canRate' => $ticket->created_by === request()->user()?->id
                && $rating === null
                && in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true),
        ]);
    }
}
