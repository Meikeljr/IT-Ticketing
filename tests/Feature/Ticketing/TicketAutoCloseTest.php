<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

test('resolved tickets past the grace period are closed automatically', function () {
    config(['ticketing.auto_close.resolved_after_days' => 7]);

    $admin = User::factory()->admin()->create();
    $oldTicket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'resolved_at' => now()->subDays(8),
    ]);

    $this->artisan('tickets:close-resolved')->assertSuccessful();

    $oldTicket->refresh();

    expect($oldTicket->status)->toBe(TicketStatus::Closed)
        ->and($oldTicket->closed_at)->not->toBeNull();

    $history = $oldTicket->statusHistories()->latest('id')->sole();

    expect($history->old_status)->toBe(TicketStatus::Resolved->value)
        ->and($history->new_status)->toBe(TicketStatus::Closed->value)
        ->and($history->changed_by)->toBe($admin->id)
        ->and($history->note)->toContain('otomatis');
});

test('recently resolved and unfinished tickets are left untouched', function () {
    config(['ticketing.auto_close.resolved_after_days' => 7]);

    User::factory()->admin()->create();

    $recent = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'resolved_at' => now()->subDay(),
    ]);
    $unfinished = Ticket::factory()->status(TicketStatus::Open)->create([
        'created_at' => now()->subDays(30),
    ]);

    $this->artisan('tickets:close-resolved')->assertSuccessful();

    expect($recent->refresh()->status)->toBe(TicketStatus::Resolved)
        ->and($unfinished->refresh()->status)->toBe(TicketStatus::Open)
        ->and($recent->closed_at)->toBeNull();
});

test('automatic closure can be disabled with a zero grace period', function () {
    config(['ticketing.auto_close.resolved_after_days' => 0]);

    User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'resolved_at' => now()->subDays(30),
    ]);

    $this->artisan('tickets:close-resolved')->assertSuccessful();

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved);
});

test('the days option overrides the configured grace period', function () {
    config(['ticketing.auto_close.resolved_after_days' => 30]);

    User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'resolved_at' => now()->subDays(5),
    ]);

    $this->artisan('tickets:close-resolved', ['--days' => 3])->assertSuccessful();

    expect($ticket->refresh()->status)->toBe(TicketStatus::Closed);
});
