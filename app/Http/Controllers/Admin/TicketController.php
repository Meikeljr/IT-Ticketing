<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityVisibility;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveTicketRequest;
use App\Http\Requests\StoreAdminTicketRequest;
use App\Http\Requests\StoreTicketActivityRequest;
use App\Http\Requests\UpdateTicketPriorityRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItPersonnel;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAttachment;
use App\Models\TicketResolution;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\TicketCreator;
use App\Services\TicketExcelExporter;
use App\Services\TicketResolver;
use App\Services\TicketSla;
use App\Services\TicketStatusUpdater;
use Illuminate\Database\Eloquent\Builder;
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
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketStatusUpdater $statusUpdater,
        private readonly TicketResolver $ticketResolver,
        private readonly TicketSla $ticketSla,
    ) {}

    /**
     * Display all tickets for the IT team.
     */
    public function index(Request $request): Response
    {
        $filters = $this->validatedFilters($request);

        $tickets = $this->orderForQueue($this->filteredTickets($filters), $filters)
            ->with(['category:id,name', 'department:id,name', 'creator:id,name'])
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/tickets/index', [
            'tickets' => $tickets->through(function (Ticket $ticket): array {
                $sla = $this->ticketSla->summary($ticket);

                return [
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
                    'creator' => $ticket->creator?->name,
                    'duration_minutes' => $sla['duration_minutes'],
                    'sla_status' => $sla['status'],
                    'created_at' => $ticket->created_at?->toIso8601String(),
                ];
            }),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'priority' => $filters['priority'] ?? null,
                'category_id' => isset($filters['category_id']) ? (string) $filters['category_id'] : null,
                'department_id' => isset($filters['department_id']) ? (string) $filters['department_id'] : null,
                'date_from' => $filters['date_from'] ?? null,
                'date_to' => $filters['date_to'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            'statusCounts' => $this->statusCounts($filters),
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
     * Download every ticket matching the active filters as an Excel workbook.
     */
    public function export(Request $request, TicketExcelExporter $exporter): BinaryFileResponse
    {
        $filters = $this->validatedFilters($request);

        $tickets = $this->filteredTickets($filters)
            ->with([
                'creator:id,name',
                'category:id,name',
                'department:id,name',
                'resolutions' => fn ($query) => $query
                    ->with('personnel:id,name')
                    ->latest('resolved_at'),
                'rating:id,ticket_id,rating,comment',
            ])
            ->latest()
            ->get();

        return $exporter->download($tickets);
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
            'departments' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'users' => User::query()
                ->where('role', UserRole::User)
                ->where('is_active', true)
                ->with('department:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'department_id'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'department_id' => $user->department_id,
                    'department' => $user->department->name ?? '-',
                ])
                ->all(),
            'itPersonnel' => ItPersonnel::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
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

        $timezone = config('app.timezone');
        $reportedAt = $request->filled('reported_at')
            ? Carbon::parse($request->string('reported_at')->value(), $timezone)
            : null;
        $startedAt = $request->filled('started_at')
            ? Carbon::parse($request->string('started_at')->value(), $timezone)
            : null;
        $resolvedAt = $request->filled('resolved_at')
            ? Carbon::parse($request->string('resolved_at')->value(), $timezone)
            : null;

        [$ticket] = $ticketCreator->create(
            owner: $owner,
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
            activityNote: 'Tiket dicatat oleh '.$request->user()->name.' atas laporan langsung ke tim IT.',
            historyNote: 'Dicatat manual oleh Admin',
            notify: false,
            attachments: $attachments,
            reportedAt: $reportedAt,
            startedAt: $startedAt,
            resolvedAt: $resolvedAt,
            resolvedByPersonnelId: $resolvedAt !== null ? $request->integer('resolved_by') : null,
            resolutionNotes: $resolvedAt !== null ? $request->string('resolution_notes')->trim()->value() : null,
            finalStatus: $resolvedAt !== null && $request->filled('final_status')
                ? TicketStatus::from($request->string('final_status')->value())
                : null,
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
                'location_text' => $ticket->location_text,
                'creator' => [
                    'name' => $ticket->creator?->name,
                    'email' => $ticket->creator?->email,
                ],
                'created_at' => $ticket->created_at?->toIso8601String(),
                'started_at' => $ticket->started_at?->toIso8601String(),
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
     * Delete a ticket, its notification logs, and uploaded attachment files.
     */
    public function destroy(Ticket $ticket): RedirectResponse
    {
        $attachmentPaths = $ticket->attachments()->pluck('path')->all();

        if ($attachmentPaths !== [] && ! Storage::disk('local')->delete($attachmentPaths)) {
            throw new RuntimeException(__('Lampiran tiket tidak dapat dihapus.'));
        }

        DB::transaction(function () use ($ticket): void {
            NotificationLog::query()->where('ticket_id', $ticket->id)->delete();

            if (! $ticket->delete()) {
                throw new RuntimeException(__('Tiket tidak dapat dihapus.'));
            }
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

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status tiket diperbarui.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Update the ticket priority.
     */
    public function updatePriority(UpdateTicketPriorityRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->update([
            'priority' => TicketPriority::from($request->string('priority')->value()),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Prioritas tiket diperbarui.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Record an internal or public activity on the ticket.
     */
    public function storeActivity(StoreTicketActivityRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->activities()->create([
            'it_personnel_id' => $request->filled('it_personnel_id')
                ? $request->integer('it_personnel_id')
                : null,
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

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tiket ditandai selesai.')]);

        return to_route('admin.tickets.show', $ticket);
    }

    /**
     * Validate the shared ticket listing filters.
     *
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in([
                'active',
                'all',
                ...array_map(fn (TicketStatus $status): string => $status->value, TicketStatus::cases()),
            ])],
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
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Ticket>
     */
    private function filteredTickets(array $filters): Builder
    {
        $status = $filters['status'] ?? 'active';

        return Ticket::query()
            ->when(
                $status === 'active',
                fn ($query) => $query->whereIn('status', TicketStatus::activeStatuses()),
            )
            ->when(
                $status !== 'active' && $status !== 'all',
                fn ($query) => $query->where('status', $status),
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
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('location_text', 'like', "%{$search}%");
                }),
            );
    }

    /**
     * Antrean aktif diurutkan dari tiket paling lama agar tidak ada laporan
     * yang tertinggal; filter lain memakai tiket terbaru lebih dulu.
     *
     * @param  Builder<Ticket>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Ticket>
     */
    private function orderForQueue(Builder $query, array $filters): Builder
    {
        return ($filters['status'] ?? 'active') === 'active'
            ? $query->oldest('created_at')
            : $query->latest('created_at');
    }

    /**
     * Jumlah tiket per status dan per kelompok antrean, mengikuti filter aktif
     * selain status sehingga chip ringkasan selalu konsisten dengan daftar.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    private function statusCounts(array $filters): array
    {
        $counts = $this->filteredTickets([...$filters, 'status' => 'all'])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];

        foreach (TicketStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return [
            'active' => array_sum(array_intersect_key(
                $statusCounts,
                array_flip(array_map(
                    fn (TicketStatus $status): string => $status->value,
                    TicketStatus::activeStatuses(),
                )),
            )),
            ...$statusCounts,
            'all' => array_sum($statusCounts),
        ];
    }
}
