<?php

use App\Enums\NotificationStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Services\TelegramNotifier;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config([
        'services.telegram.bot_token' => 'test-token',
        'services.telegram.chat_id' => '-100123456',
    ]);
});

test('the job sends a telegram message for a new ticket', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

    $ticket = Ticket::factory()->create();
    $log = NotificationLog::factory()->for($ticket)->create();

    (new SendTelegramTicketNotification($log->id))->handle(app(TelegramNotifier::class));

    expect($log->refresh()->status)->toBe(NotificationStatus::Sent)
        ->and($log->sent_at)->not->toBeNull();

    Http::assertSent(function ($request) use ($ticket) {
        return str_contains($request->url(), 'sendMessage')
            && $request['chat_id'] === '-100123456'
            && str_contains($request['text'], $ticket->ticket_number)
            && str_contains($request['text'], $ticket->title);
    });
});

test('a telegram failure marks the log as failed without throwing', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 500)]);

    $ticket = Ticket::factory()->create();
    $log = NotificationLog::factory()->for($ticket)->create();

    (new SendTelegramTicketNotification($log->id))->handle(app(TelegramNotifier::class));

    expect($log->refresh()->status)->toBe(NotificationStatus::Failed)
        ->and($log->response)->not->toBeNull()
        ->and(Ticket::whereKey($ticket->id)->exists())->toBeTrue();
});

test('a missing telegram configuration marks the log as failed', function () {
    config(['services.telegram.bot_token' => null]);

    $ticket = Ticket::factory()->create();
    $log = NotificationLog::factory()->for($ticket)->create();

    (new SendTelegramTicketNotification($log->id))->handle(app(TelegramNotifier::class));

    expect($log->refresh()->status)->toBe(NotificationStatus::Failed);
});

test('the retry command requeues failed notifications', function () {
    Queue::fake();

    $log = NotificationLog::factory()->create([
        'status' => NotificationStatus::Failed,
        'event_type' => 'ticket.created',
    ]);

    $this->artisan('tickets:retry-notifications')->assertSuccessful();

    expect($log->refresh()->status)->toBe(NotificationStatus::Pending);

    Queue::assertPushed(SendTelegramTicketNotification::class, function (SendTelegramTicketNotification $job) use ($log) {
        return $job->notificationLogId === $log->id;
    });
});
