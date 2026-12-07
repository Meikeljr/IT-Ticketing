<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveTicketRequest;
use App\Http\Requests\StoreAdminTicketRequest;
use App\Http\Requests\StoreTicketActivityRequest;
use App\Http\Requests\SyncTicketAssignmentsRequest;
use App\Http\Requests\UpdateTicketPriorityRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItPersonnel;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketResolution;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\TicketAssignmentManager;
use App\Services\TicketCreator;
use App\Services\TicketEventNotifier;
use App\Services\TicketResolver;
use App\Services\TicketSla;
use App\Services\TicketStatusUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketStatusUpdater $statusUpdater,
        private readonly TicketAssignmentManager $assignmentManager,
        private readonly TicketResolver $ticketResolver,
        private readonly TicketEventNotifier $eventNotifier,
        private readonly TicketSla $ticketSla,
    ) {}

    /**
     * Display all tickets for the IT team.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('date_from'), ['after_or_equal:date_from']),
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $tickets = Ticket::query()
            ->with(['category:id,name', 'department:id,name', 'creator:id,name'])
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['priority'] ?? null,
                fn ($query, string $priority) => $query->where('priority', $priority),
            )
            ->when(
                $filters['category_id'] ?? null,
                fn ($query, int|string $categoryId) => $query->where('category_id', $categoryId),
            )
            ->when(
                $filters['department_id'] ?? null,
                fn ($query, int|string $departmentId) => $query->where('department_id', $departmentId),
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($query, string $dateFrom) => $query->where(
                    'created_at',
                    '>=',
                    Carbon::createFromFormat('Y-m-d', $dateFrom)->startOfDay(),
                ),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, string $dateTo) => $query->where(
                    'created_at',
                    '<=',
                    Carbon::createFromFormat('Y-m-d', $dateTo)->endOfDay(),
                ),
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
                'priority' => $ticket->priority?->value,
                'priority_label' => $ticket->priority?->label(),
                'category' => $ticket->category?->name,
                'department' => $ticket->department?->name,
                'creator' => $ticket->creator?->name,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ]),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'priority' => $filters['priority'] ?? null,
                'category_id' => isset($filters['category_id']) ? (string) $filters['category_id'] : null,
                'department_id' => isset($filters['department_id']) ? (string) $filters['department_id'] : null,
                'date_from' => $filters['date_from'] ?? null,
                'date_to' => $filters['date_to'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            'statuses' => array_map(
                fn (TicketStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                TicketStatus::cases(),
            ),
            'priorities' => array_map(
                fn (TicketPriority $priority): array => [
                    'value' => $priority->value,
                    'label' => $priority->label(),
                ],
                TicketPriority::cases(),
            ),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Show the form for creating a ticket on behalf of a user.
     */
    public function create(): Response
    {
        return Inertia::render('admin/tickets/create', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'users' => User::query()
                ->where('role', UserRole::User)
                ->where('is_active', true)
                ->whereNotNull('department_id')
                ->with('department:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'department_id'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'department' => $user->department?->name,
                ])
                ->all(),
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
     * Store a ticket entered by the IT team for a user who reported directly.
     */
    public function store(StoreAdminTicketRequest $request, TicketCreator $ticketCreator): RedirectResponse
    {
        $owner = User::query()->findOrFail($request->integer('user_id'));

        /** @var array<int, UploadedFile> $attachments */
        $attachments = $request->file('attachments', []);

        [$ticket] = $ticketCreator->create(
            owner: $owner,
            actor: $request->user(),
            categoryId: $request->integer('category_id'),
            description: $request->string('description')->trim()->value(),
            assetInformation: $request->filled('asset_information')
                ? $request->string('asset_information')->trim()->value()
                : null,
            priority: $request->filled('priority')
                ? TicketPriority::from($request->string('priority')->value())
                : null,
            activityNote: 'Tiket dicatat oleh '.$request->user()->name.' atas laporan langsung ke tim IT.',
            notify: false,
            attachments: $attachments,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tiket berhasil dibuat.')]);

        return to_route('admin.tickets.show', $ticket);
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
            'department:id,name',
            'assignments.personnel:id,name',
            'activities.personnel:id,name',
            'resolutions.personnel:id,name',
            'statusHistories.changedBy:id,name',
        ]);

        $rating = $ticket->rating()
            ->with('user:id,name')
            ->first(['id', 'ticket_id', 'user_id', 'rating', 'comment', 'created_at']);

        return Inertia::render('admin/tickets/show', [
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
                'creator' => [
                    'name' => $ticket->creator?->name,
                    'email' => $ticket->creator?->email,
                ],
                'created_at' => $ticket->created_at?->toIso8601String(),
                'resolved_at' => $ticket->resolved_at?->toIso8601String(),
                'closed_at' => $ticket->closed_at?->toIso8601String(),
            ],
            'availableStatuses' => array_map(
                fn (TicketStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                $ticket->status->allowedTransitions(),
            ),
            'canResolve' => $ticket->status->canTransitionTo(TicketStatus::Resolved),
            'priorities' => array_map(
                fn (TicketPriority $priority): array => [
                    'value' => $priority->value,
                    'label' => $priority->label(),
                ],
                TicketPriority::cases(),
            ),
            'visibilities' => array_map(
                fn (ActivityVisibility $visibility): array => [
                    'value' => $visibility->value,
                    'label' => $visibility->label(),
                ],
                ActivityVisibility::cases(),
            ),
            'activityTypes' => [
                ['value' => 'troubleshooting', 'label' => 'Troubleshooting'],
                ['value' => 'note', 'label' => 'Catatan'],
                ['value' => 'update', 'label' => 'Pembaruan'],
            ],
            'itPersonnel' => ItPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'activePersonnelIds' => $ticket->assignments
                ->whereNull('unassigned_at')
                ->pluck('it_personnel_id')
                ->values()
                ->all(),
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
                    'user_name' => $rating->user?->name,
                    'created_at' => $rating->created_at?->toIso8601String(),
                ],
            'sla' => $this->ticketSla->summary($ticket),
        ]);
    }

    /**
     * Delete a ticket and its uploaded attachment files.
     */
    public function destroy(Ticket $ticket): RedirectResponse
    {
        $attachmentPaths = $ticket->attachments()->pluck('path')->all();
        $unsentNotificationLogIds = NotificationLog::query()
            ->where('ticket_id', $ticket->id)
            ->whereIn('status', [
                NotificationStatus::Pending->value,
                NotificationStatus::Failed->value,
            ])
            ->pluck('id');

        if ($attachmentPaths !== [] && ! Storage::disk('local')->delete($attachmentPaths)) {
            throw new RuntimeException(__('Lampiran tiket tidak dapat dihapus.'));
        }

        DB::transaction(function () use ($ticket, $unsentNotificationLogIds): void {
            if (! $ticket->delete()) {
                throw new RuntimeException(__('Tiket tidak dapat dihapus.'));
            }

            NotificationLog::query()->whereKey($unsentNotificationLogIds)->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tiket berhasil dihapus.')]);

        return to_route('admin.tickets.index');
    }

    /**
     * Update the ticket status and record the transition.
     */
    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): RedirectResponse
    {
        $newStatus = TicketStatus::from($request->string('status')->value());

        $this->statusUpdater->update(
            $ticket,
            $newStatus,
            $request->user(),
            $request->filled('note') ? $request->string('note')->trim()->value() : null,
        );

        match ($newStatus) {
            TicketStatus::Resolved => $this->eventNotifier->resolved($ticket),
            TicketStatus::Reopened => $this->eventNotifier->reopened($ticket),
            default => null,
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status tiket diperbarui.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Update the ticket priority.
     */
    public function updatePriority(UpdateTicketPriorityRequest $request, Ticket $ticket): RedirectResponse
    {
        $oldPriority = $ticket->priority;
        $newPriority = TicketPriority::from($request->string('priority')->value());

        $ticket->update(['priority' => $newPriority]);

        $this->eventNotifier->priorityChanged($ticket, $oldPriority, $newPriority);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Prioritas tiket diperbarui.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Synchronize active IT personnel assignments for the ticket.
     */
    public function syncAssignments(SyncTicketAssignmentsRequest $request, Ticket $ticket): RedirectResponse
    {
        /** @var array<int, int|string> $personnelIds */
        $personnelIds = $request->validated('personnel_ids');

        $previouslyAssigned = $ticket->assignments()
            ->whereNull('unassigned_at')
            ->pluck('it_personnel_id')
            ->all();

        $this->assignmentManager->sync(
            $ticket,
            array_map(fn (int|string $id): int => (int) $id, $personnelIds),
        );

        $newPersonnelNames = ItPersonnel::query()
            ->whereIn(
                'id',
                $ticket->assignments()
                    ->whereNull('unassigned_at')
                    ->whereNotIn('it_personnel_id', $previouslyAssigned)
                    ->pluck('it_personnel_id'),
            )
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $this->eventNotifier->assigned($ticket, $newPersonnelNames);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Penugasan personel diperbarui.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Record an internal or public activity on the ticket.
     */
    public function storeActivity(StoreTicketActivityRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->activities()->create([
            'it_personnel_id' => $request->integer('it_personnel_id'),
            'activity_type' => $request->string('activity_type')->value(),
            'visibility' => ActivityVisibility::from($request->string('visibility')->value()),
            'description' => $request->string('description')->trim()->value(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Aktivitas ditambahkan.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Record a resolution summary and mark the ticket as resolved.
     */
    public function resolve(ResolveTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->ticketResolver->resolve(
            $ticket,
            $request->integer('resolved_by'),
            $request->string('resolution_notes')->trim()->value(),
            $request->user(),
        );

        $this->eventNotifier->resolved($ticket);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tiket ditandai selesai.')]);

        return to_route('admin.tickets.show', $ticket);
    }
}
