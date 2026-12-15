<?php

namespace App\Services;

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketCreator
{
    public function __construct(
        private readonly TicketNumberGenerator $ticketNumbers,
        private readonly TicketNotificationMessage $notificationMessages,
    ) {}

    /**
     * Create a ticket together with its initial history, activity, optional notification log, resolution, and attachments.
     *
     * @param  array<int, UploadedFile>  $attachments
     * @return array{0: Ticket, 1: NotificationLog|null}
     */
    public function create(
        User $owner,
        User $actor,
        int $categoryId,
        string $description,
        ?int $departmentId = null,
        ?string $locationText = null,
        ?string $assetInformation = null,
        ?TicketPriority $priority = null,
        ?string $activityNote = null,
        ?string $historyNote = null,
        bool $notify = true,
        array $attachments = [],
        ?Carbon $reportedAt = null,
        ?Carbon $startedAt = null,
        ?Carbon $resolvedAt = null,
        ?int $resolvedByPersonnelId = null,
        ?string $resolutionNotes = null,
        ?TicketStatus $finalStatus = null,
    ): array {
        [$ticket, $notificationLog] = DB::transaction(function () use (
            $owner,
            $actor,
            $categoryId,
            $description,
            $departmentId,
            $locationText,
            $assetInformation,
            $priority,
            $activityNote,
            $historyNote,
            $notify,
            $reportedAt,
            $startedAt,
            $resolvedAt,
            $resolvedByPersonnelId,
            $resolutionNotes,
            $finalStatus,
        ): array {
            $description = trim($description);
            $createdAt = Carbon::instance($reportedAt ?? $startedAt ?? now());
            $resolvedAtCarbon = $resolvedAt !== null ? Carbon::instance($resolvedAt) : null;
            $isCompleted = $resolvedAtCarbon !== null;
            $status = $isCompleted
                ? ($finalStatus ?? TicketStatus::Closed)
                : ($startedAt !== null ? TicketStatus::InProgress : TicketStatus::Open);
            $closedAt = $isCompleted && $status === TicketStatus::Closed ? $resolvedAtCarbon : null;

            $ticket = new Ticket([
                'ticket_number' => $this->ticketNumbers->next(),
                'created_by' => $owner->id,
                'category_id' => $categoryId,
                'department_id' => $departmentId ?? $owner->department_id,
                'location_text' => $locationText !== null && trim($locationText) !== '' ? trim($locationText) : null,
                'title' => Str::of($description)->squish()->limit(120)->value(),
                'description' => $description,
                'asset_information' => $assetInformation,
                'priority' => $priority,
                'status' => $status,
                'started_at' => $startedAt,
                'resolved_at' => $resolvedAtCarbon,
                'closed_at' => $closedAt,
            ]);
            $ticket->created_at = $createdAt;
            $ticket->updated_at = $resolvedAtCarbon ?? $createdAt;
            $ticket->save();

            $history = $ticket->statusHistories()->make([
                'old_status' => null,
                'new_status' => $status->value,
                'changed_by' => $actor->id,
                'note' => $historyNote,
            ]);
            $history->created_at = $createdAt;
            $history->updated_at = $createdAt;
            $history->save();

            if ($isCompleted && $resolvedByPersonnelId !== null && $resolutionNotes !== null) {
                $ticket->resolutions()->create([
                    'resolved_by' => $resolvedByPersonnelId,
                    'resolution_notes' => trim($resolutionNotes),
                    'resolved_at' => $resolvedAt,
                ]);
            }

            $ticket->activities()->create([
                'it_personnel_id' => null,
                'activity_type' => 'created',
                'visibility' => ActivityVisibility::Public,
                'description' => $activityNote ?? 'Tiket dibuat oleh pelapor.',
            ]);

            $notificationLog = $notify
                ? NotificationLog::query()->create([
                    'ticket_id' => $ticket->id,
                    'channel' => 'telegram',
                    'event_type' => 'ticket.created',
                    'destination' => config('services.telegram.chat_id'),
                    'message' => $this->notificationMessages->forNewTicket($ticket),
                    'status' => NotificationStatus::Pending,
                ])
                : null;

            return [$ticket, $notificationLog];
        });

        foreach ($attachments as $attachment) {
            $path = $attachment->store('ticket-attachments/'.$ticket->id, 'local');

            $ticket->attachments()->create([
                'user_id' => $actor->id,
                'path' => $path,
                'original_name' => $attachment->getClientOriginalName(),
                'mime_type' => $attachment->getClientMimeType(),
                'size' => $attachment->getSize(),
            ]);
        }

        return [$ticket, $notificationLog];
    }
}
