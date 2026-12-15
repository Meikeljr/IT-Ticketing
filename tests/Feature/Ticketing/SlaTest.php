<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketSla;
use Inertia\Testing\AssertableInertia as Assert;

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

    $overdue = Ticket::factory()->status(TicketStatus::InProgress)->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(30),
        'started_at' => now()->subHours(26),
    ]);
    $unstarted = Ticket::factory()->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(30),
        'started_at' => null,
    ]);
    $within = Ticket::factory()->status(TicketStatus::InProgress)->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(2),
        'started_at' => now()->subHour(),
    ]);
    $resolved = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'priority' => TicketPriority::High,
        'created_at' => now()->subHours(30),
        'started_at' => now()->subHours(26),
    ]);

    expect($sla->isResolutionOverdue($overdue))->toBeTrue()
        ->and($sla->isResolutionOverdue($unstarted))->toBeFalse()
        ->and($sla->isResolutionOverdue($within))->toBeFalse()
        ->and($sla->isResolutionOverdue($resolved))->toBeFalse();
});

test('a completed ticket reports its total duration and fulfilled sla status', function () {
    $completedAt = now()->startOfMinute();
    $reportedAt = $completedAt->copy()->subHours(5)->subMinutes(30);
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'priority' => TicketPriority::Critical,
        'created_at' => $reportedAt,
        'resolved_at' => $completedAt,
    ]);

    $summary = app(TicketSla::class)->summary($ticket);

    expect($summary['reported_at'])->toBe($reportedAt->toIso8601String())
        ->and($summary['completed_at'])->toBe($completedAt->toIso8601String())
        ->and($summary['duration_minutes'])->toBe(330)
        ->and($summary['status'])->toBe('met');
});

test('a completed ticket is not fulfilled when it exceeds its resolution sla', function () {
    $completedAt = now()->startOfMinute();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'priority' => TicketPriority::Critical,
        'created_at' => $completedAt->copy()->subHours(9),
        'resolved_at' => $completedAt,
    ]);

    expect(app(TicketSla::class)->summary($ticket)['status'])->toBe('not_met');
});

test('a resolved ticket without a completion time is not marked within sla', function () {
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'priority' => TicketPriority::Critical,
        'created_at' => now()->subHour(),
        'resolved_at' => null,
    ]);

    expect(app(TicketSla::class)->summary($ticket)['status'])->toBe('not_met');
});

test('an active ticket within its resolution sla is marked as within sla', function () {
    $ticket = Ticket::factory()->create([
        'priority' => TicketPriority::Critical,
        'created_at' => now()->subHour(),
    ]);

    expect(app(TicketSla::class)->summary($ticket)['status'])->toBe('within');
});

test('the admin ticket page exposes the sla summary', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::InProgress)->create([
        'priority' => TicketPriority::Critical,
        'created_at' => now()->subHours(10),
        'started_at' => now()->subHours(9),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('sla.reported_at', $ticket->created_at?->toIso8601String())
            ->where('sla.completed_at', null)
            ->where('sla.duration_minutes', null)
            ->where('sla.status', 'not_met')
            ->missing('sla.response_hours')
            ->missing('sla.resolution_hours')
            ->missing('sla.response_due_at')
            ->missing('sla.resolution_due_at'),
        );
});
