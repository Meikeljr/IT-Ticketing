<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\NotificationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NotificationLogController extends Controller
{
    /**
     * Display the Telegram notification history for the IT admin.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(NotificationStatus::class)],
            'event_type' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = NotificationLog::query()
            ->with('ticket:id,ticket_number,title')
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['event_type'] ?? null,
                fn ($query, string $eventType) => $query->where('event_type', $eventType),
            )
            ->when(
                $filters['search'] ?? null,
                fn ($query, string $search) => $query->whereHas(
                    'ticket',
                    fn ($query) => $query->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%"),
                ),
            )
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $counts = NotificationLog::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/notifications/index', [
            'logs' => $logs->through(fn (NotificationLog $log): array => [
                'id' => $log->id,
                'ticket_id' => $log->ticket_id,
                'ticket_number' => $log->ticket?->ticket_number,
                'ticket_title' => $log->ticket?->title,
                'channel' => $log->channel,
                'event_type' => $log->event_type,
                'destination' => $log->destination,
                'message' => $log->message,
                'status' => $log->status->value,
                'status_label' => $log->status->label(),
                'response' => $log->response,
                'sent_at' => $log->sent_at?->toIso8601String(),
                'created_at' => $log->created_at?->toIso8601String(),
            ]),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'event_type' => $filters['event_type'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            'statuses' => collect(NotificationStatus::cases())
                ->map(fn (NotificationStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->all(),
            'eventTypes' => NotificationLog::query()
                ->select('event_type')
                ->distinct()
                ->orderBy('event_type')
                ->pluck('event_type')
                ->all(),
            'counts' => [
                'pending' => (int) ($counts[NotificationStatus::Pending->value] ?? 0),
                'sent' => (int) ($counts[NotificationStatus::Sent->value] ?? 0),
                'failed' => (int) ($counts[NotificationStatus::Failed->value] ?? 0),
            ],
        ]);
    }

    /**
     * Remove every stored notification log.
     */
    public function clear(): RedirectResponse
    {
        NotificationLog::query()->delete();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Seluruh log notifikasi berhasil dihapus.',
        ]);
    }

    /**
     * Re-queue a failed notification for delivery.
     */
    public function retry(NotificationLog $notificationLog): RedirectResponse
    {
        if ($notificationLog->status !== NotificationStatus::Failed) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'Hanya notifikasi berstatus gagal yang dapat dikirim ulang.',
            ]);
        }

        $notificationLog->update([
            'status' => NotificationStatus::Pending,
            'response' => null,
        ]);

        SendTelegramTicketNotification::dispatch($notificationLog->id);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Notifikasi dimasukkan ke antrean pengiriman ulang.',
        ]);
    }
}
