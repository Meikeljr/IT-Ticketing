<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the Beranda only summarises the signed-in user tickets', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    Ticket::factory()->for($user, 'creator')->status(TicketStatus::Open)->create();
    Ticket::factory()->for($user, 'creator')->status(TicketStatus::InProgress)->create();
    Ticket::factory()->for($user, 'creator')->status(TicketStatus::Pending)->create();
    Ticket::factory()->for($user, 'creator')->status(TicketStatus::Resolved)->create();
    Ticket::factory()->for($user, 'creator')->status(TicketStatus::Closed)->create();
    Ticket::factory()->for($otherUser, 'creator')->status(TicketStatus::Open)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('user/dashboard')
            ->where('summary.active', 2)
            ->where('summary.waiting', 1)
            ->where('summary.toRate', 2)
            ->has('activeTickets', 3)
            ->has('recentResolved', 2)
            ->has('categories')
            ->where('auth.activeTicketCount', 3),
        );
});
