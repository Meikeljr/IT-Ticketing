<?php

use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\ItPersonnel;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
});

test('changing priority to high queues a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create([
        'priority' => TicketPriority::Medium,
        'title' => 'Server lambat',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.tickets.priority', $ticket), [
            'priority' => TicketPriority::High->value,
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $log = NotificationLog::query()->sole();

    expect($log->event_type)->toBe('ticket.priority_changed')
        ->and($log->status)->toBe(NotificationStatus::Pending)
        ->and($log->message)->toContain('Server lambat')
        ->and($log->message)->toContain('High');

    Queue::assertPushed(SendTelegramTicketNotification::class);
});

test('changing priority to a low level does not notify', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create([
        'priority' => TicketPriority::Medium,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.tickets.priority', $ticket), [
            'priority' => TicketPriority::Low->value,
        ])
        ->assertRedirect();

    expect(NotificationLog::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('assigning new personnel queues a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create(['title' => 'Printer macet']);
    $personnel = ItPersonnel::factory()->create(['name' => 'Budi Teknisi']);

    $this->actingAs($admin)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [$personnel->id],
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $log = NotificationLog::query()->sole();

    expect($log->event_type)->toBe('ticket.assigned')
        ->and($log->message)->toContain('Budi Teknisi');
});

test('re-saving the same assignment does not notify twice', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create();
    $personnel = ItPersonnel::factory()->create();

    $this->actingAs($admin)->put(route('admin.tickets.assignments', $ticket), [
        'personnel_ids' => [$personnel->id],
    ]);

    $this->actingAs($admin)->put(route('admin.tickets.assignments', $ticket), [
        'personnel_ids' => [$personnel->id],
    ]);

    expect(NotificationLog::query()->count())->toBe(1);
});

test('resolving a ticket queues a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create(['status' => TicketStatus::InProgress]);
    $personnel = ItPersonnel::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $personnel->id,
            'resolution_notes' => 'Sudah diperbaiki.',
        ])
        ->assertRedirect();

    $log = NotificationLog::query()->sole();

    expect($log->event_type)->toBe('ticket.resolved')
        ->and($log->message)->toContain('Tiket Diselesaikan');
});

test('reopening a ticket queues a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Reopened->value,
        ])
        ->assertRedirect();

    $log = NotificationLog::query()->sole();

    expect($log->event_type)->toBe('ticket.reopened')
        ->and($log->message)->toContain('Tiket Dibuka Kembali');
});

test('the retry command requeues failed notifications of any event type', function () {
    $log = NotificationLog::factory()->create([
        'event_type' => 'ticket.resolved',
        'status' => NotificationStatus::Failed,
    ]);

    $this->artisan('tickets:retry-notifications')->assertSuccessful();

    expect($log->refresh()->status)->toBe(NotificationStatus::Pending);
});
