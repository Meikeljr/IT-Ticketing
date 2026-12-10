<?php

use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\ItPersonnel;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
});

test('changing priority does not queue a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create([
        'priority' => TicketPriority::Medium,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.tickets.priority', $ticket), [
            'priority' => TicketPriority::High->value,
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    expect(NotificationLog::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('assigning personnel does not queue a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create();
    $personnel = ItPersonnel::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [$personnel->id],
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    expect(NotificationLog::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('resolving a ticket does not queue a telegram notification', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create(['status' => TicketStatus::InProgress]);
    $personnel = ItPersonnel::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $personnel->id,
            'resolution_notes' => 'Sudah diperbaiki.',
        ])
        ->assertRedirect();

    expect(NotificationLog::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('the retry command requeues failed ticket notifications', function () {
    $log = NotificationLog::factory()->create([
        'event_type' => 'ticket.created',
        'status' => NotificationStatus::Failed,
    ]);

    $this->artisan('tickets:retry-notifications')->assertSuccessful();

    expect($log->refresh()->status)->toBe(NotificationStatus::Pending);
});
