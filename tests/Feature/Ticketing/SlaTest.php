<?php

use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketSla;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Queue::fake();
});

test('sla targets follow the ticket priority', function () {
    $sla = app(TicketSla::class);

    $critical = Ticket::factory()->create(['priority' => TicketPriority::Critical]);
    $medium = Ticket::factory()->create(['priority' => TicketPriority::Medium]);
    $unset = Ticket::factory()->create(['priority' => null]);

    expect($sla->targets($critical))->toBe([
        'response_hours' => 1,
        'resolution_hours' => 8,
    ])->and($sla->targets($medium))->toBe([
        'response_hours' => 8,
        'resolution_hours' => 48,
    ])->and($sla->targets($unset))->toBe([
        'response_hours' => 8,
        'resolution_hours' => 48,
    ]);
});

test('category sla overrides the priority defaults', function () {
    $category = Category::factory()->create([
        'sla_response_hours' => 2,
        'sla_resolution_hours' => 12,
    ]);
    $ticket = Ticket::factory()->create([
        'category_id' => $category->id,
        'priority' => TicketPriority::Low,
    ]);

    expect(app(TicketSla::class)->targets($ticket))->toBe([
        'response_hours' => 2,
        'resolution_hours' => 12,
    ]);
});

test('resolution sla is overdue only for active tickets past the deadline', function () {
    $sla = app(TicketSla::class);

    $overdue = Ticket::factory()->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(30),
    ]);
    $within = Ticket::factory()->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(2),
    ]);
    $resolved = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(30),
    ]);

    expect($sla->isResolutionOverdue($overdue))->toBeTrue()
        ->and($sla->isResolutionOverdue($within))->toBeFalse()
        ->and($sla->isResolutionOverdue($resolved))->toBeFalse();
});

test('the reminder command queues a notification once per overdue ticket', function () {
    $ticket = Ticket::factory()->create([
        'priority' => TicketPriority::Critical,
        'created_at' => now()->subHours(12),
    ]);

    $this->artisan('tickets:send-sla-reminders')->assertSuccessful();

    $log = NotificationLog::query()->sole();

    expect($log->ticket_id)->toBe($ticket->id)
        ->and($log->event_type)->toBe('ticket.sla_overdue')
        ->and($log->status)->toBe(NotificationStatus::Pending)
        ->and($log->message)->toContain($ticket->ticket_number)
        ->and($ticket->refresh()->sla_reminded_at)->not->toBeNull();

    $this->artisan('tickets:send-sla-reminders')->assertSuccessful();

    expect(NotificationLog::query()->count())->toBe(1);
});

test('the reminder command ignores tickets within sla and resolved tickets', function () {
    Ticket::factory()->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHour(),
    ]);
    Ticket::factory()->status(TicketStatus::Resolved)->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(30),
    ]);

    $this->artisan('tickets:send-sla-reminders')->assertSuccessful();

    expect(NotificationLog::query()->count())->toBe(0);
});

test('reopening a ticket clears the sla reminder marker', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'sla_reminded_at' => now()->subDay(),
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Reopened->value,
        ])
        ->assertRedirect();

    expect($ticket->refresh()->sla_reminded_at)->toBeNull();
});

test('the admin ticket page exposes the sla summary', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create([
        'priority' => TicketPriority::Critical,
        'created_at' => now()->subHours(10),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('sla.response_hours', 1)
            ->where('sla.resolution_hours', 8)
            ->where('sla.resolution_overdue', true)
            ->where('sla.response_overdue', true),
        );
});
