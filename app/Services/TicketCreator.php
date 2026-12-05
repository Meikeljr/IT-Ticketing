<?php

namespace App\Services;

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketCreator
{
    public function __construct(
        private readonly TicketNumberGenerator $ticketNumbers,
        private readonly TicketNotificationMessage $notificationMessages,
    ) {}

    /**
     * Create a ticket together with its initial history, activity, and optional notification log.
     *
     * @return array{0: Ticket, 1: NotificationLog|null}
     */
    public function create(
        User $owner,
        User $actor,
        int $categoryId,
        ?int $locationId,
        string $description,
        ?string $assetInformation = null,
        ?TicketPriority $priority = null,
        ?string $activityNote = null,
        bool $notify = true,
    ): array {
        return DB::transaction(function () use (
            $owner,
            $actor,
            $categoryId,
            $locationId,
            $description,
            $assetInformation,
            $priority,
            $activityNote,
            $notify,
        ): array {
            $description = trim($description);

            $ticket = Ticket::query()->create([
                'ticket_number' => $this->ticketNumbers->next(),
                'created_by' => $owner->id,
                'category_id' => $categoryId,
                'location_id' => $locationId,
                'title' => Str::of($description)->squish()->limit(120)->value(),
                'description' => $description,
                'asset_information' => $assetInformation,
                'priority' => $priority,
                'status' => TicketStatus::Open,
            ]);

            $ticket->statusHistories()->create([
                'old_status' => null,
                'new_status' => TicketStatus::Open->value,
                'changed_by' => $actor->id,
                'note' => null,
            ]);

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
    }
}
