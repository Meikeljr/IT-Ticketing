<?php

use App\Enums\NotificationStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Services\TelegramNotifier;
use App\Services\TicketNotificationMessage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config([
        'services.telegram.bot_token' => 'test-token',
        'services.telegram.chat_id' => '-100123456',
    ]);
});

test('the job sends the stored telegram message for a new ticket', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

    $ticket = Ticket::factory()->create();
    $message = app(TicketNotificationMessage::class)->forNewTicket($ticket);
    $log = NotificationLog::factory()->for($ticket)->create(['message' => $message]);

    (new SendTelegramTicketNotification($log->id))->handle(app(TelegramNotifier::class));

    expect($log->refresh()->status)->toBe(NotificationStatus::Sent)
        ->and($log->sent_at)->not->toBeNull();

    expect($message)->toContain($ticket->ticket_number)
        ->and($message)->toContain($ticket->title)
        ->and($message)->toContain(route('admin.tickets.show', $ticket));

    Http::assertSent(function ($request) use ($message) {
        return str_contains($request->url(), 'sendMessage')
            && $request['chat_id'] === '-100123456'
            && $request['text'] === $message;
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

    Queue::assertPushed(
        SendTelegramTicketNotification::class,
        fn (SendTelegramTicketNotification $job): bool => $job->notificationLogId === $log->id,
    );
});

test('failed notifications older than the retry window are skipped', function () {
    Queue::fake();

    $recent = NotificationLog::factory()->create([
        'status' => NotificationStatus::Failed,
        'event_type' => 'ticket.created',
        'created_at' => now()->subDays(2),
    ]);
    $stale = NotificationLog::factory()->create([
        'status' => NotificationStatus::Failed,
        'event_type' => 'ticket.created',
        'created_at' => now()->subDays(30),
    ]);

    $this->artisan('tickets:retry-notifications', ['--days' => 7])
        ->assertSuccessful();

    expect($recent->refresh()->status)->toBe(NotificationStatus::Pending)
        ->and($stale->refresh()->status)->toBe(NotificationStatus::Failed);
});

test('the retry command is scheduled hourly', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events->contains(
        fn ($event): bool => str_contains((string) $event->command, 'tickets:retry-notifications'),
    ))->toBeTrue();
});
