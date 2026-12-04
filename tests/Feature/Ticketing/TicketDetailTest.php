<?php

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAssignment;
use App\Models\TicketResolution;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a user can view their own ticket with public updates only', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create([
        'title' => 'Printer rusak',
        'description' => 'Tidak bisa mencetak.',
        'asset_information' => 'PRN-001',
    ]);

    TicketActivity::factory()->for($ticket)->public()->create([
        'description' => 'Sedang diperiksa oleh tim IT.',
    ]);
    TicketActivity::factory()->for($ticket)->create([
        'description' => 'Catatan internal rahasia.',
    ]);
    TicketAssignment::factory()->for($ticket)->create();
    TicketResolution::factory()->for($ticket)->create([
        'resolution_notes' => 'Tinta dan driver printer sudah diperbarui.',
    ]);

    $this->actingAs($user)
        ->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('user/tickets/show')
            ->where('ticket.ticket_number', $ticket->ticket_number)
            ->where('ticket.title', 'Printer rusak')
            ->where('ticket.description', 'Tidak bisa mencetak.')
            ->where('ticket.asset_information', 'PRN-001')
            ->has('activities', 1)
            ->where('activities.0.description', 'Sedang diperiksa oleh tim IT.')
            ->has('resolutions', 1)
            ->where('resolutions.0.resolution_notes', 'Tinta dan driver printer sudah diperbarui.')
            ->missing('ticket.assignments')
            ->missing('activities.0.personnel')
            ->missing('resolutions.0.personnel')
            ->missing('resolutions.0.resolved_by'),
        );
});

test('a user cannot view another users ticket', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ticket = Ticket::factory()->for($otherUser, 'creator')->create();

    $this->actingAs($user)
        ->get(route('tickets.show', $ticket))
        ->assertForbidden();
});

test('a user sees status history without internal notes', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();

    TicketStatusHistory::factory()->for($ticket)->create([
        'old_status' => null,
        'new_status' => 'open',
        'changed_by' => $user->id,
        'note' => 'Catatan internal status.',
    ]);

    $this->actingAs($user)
        ->get(route('tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->has('statusHistories', 1)
            ->where('statusHistories.0.new_status_label', 'Open')
            ->missing('statusHistories.0.note'),
        );
});

test('an admin sees the full internal ticket detail', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();

    TicketActivity::factory()->for($ticket)->create([
        'description' => 'Catatan internal rahasia.',
    ]);
    TicketAssignment::factory()->for($ticket)->create();
    TicketResolution::factory()->for($ticket)->create([
        'resolution_notes' => 'Solusi internal rahasia.',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/tickets/show')
            ->where('ticket.ticket_number', $ticket->ticket_number)
            ->where('ticket.creator.name', $user->name)
            ->has('activities', 1)
            ->where('activities.0.description', 'Catatan internal rahasia.')
            ->has('assignments', 1)
            ->has('resolutions', 1)
            ->where('resolutions.0.resolution_notes', 'Solusi internal rahasia.'),
        );
});

test('a user cannot open the admin ticket detail', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();

    $this->actingAs($user)
        ->get(route('admin.tickets.show', $ticket))
        ->assertForbidden();
});
