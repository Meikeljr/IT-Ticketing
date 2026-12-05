<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketRating;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the owner can rate a resolved ticket', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->post(route('tickets.rating.store', $ticket), [
            'rating' => 5,
            'comment' => '  Penanganan cepat dan jelas.  ',
        ])
        ->assertRedirect(route('tickets.show', $ticket));

    $rating = TicketRating::query()->sole();

    expect($rating->ticket_id)->toBe($ticket->id)
        ->and($rating->user_id)->toBe($owner->id)
        ->and($rating->rating)->toBe(5)
        ->and($rating->comment)->toBe('Penanganan cepat dan jelas.');
});

test('the owner can rate a closed ticket', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Closed)->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->post(route('tickets.rating.store', $ticket), ['rating' => 4])
        ->assertRedirect();

    expect(TicketRating::query()->sole()->comment)->toBeNull();
});

test('a ticket that is not resolved or closed cannot be rated', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::InProgress)->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->post(route('tickets.rating.store', $ticket), ['rating' => 5])
        ->assertForbidden();

    expect(TicketRating::count())->toBe(0);
});

test('a ticket can only be rated once', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'created_by' => $owner->id,
    ]);

    TicketRating::factory()->create([
        'ticket_id' => $ticket->id,
        'user_id' => $owner->id,
        'rating' => 3,
    ]);

    $this->actingAs($owner)
        ->post(route('tickets.rating.store', $ticket), ['rating' => 5])
        ->assertForbidden();

    expect(TicketRating::query()->sole()->rating)->toBe(3);
});

test('another user cannot rate someone elses ticket', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($other)
        ->post(route('tickets.rating.store', $ticket), ['rating' => 5])
        ->assertForbidden();

    expect(TicketRating::count())->toBe(0);
});

test('an admin cannot rate a ticket', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create();

    $this->actingAs($admin)
        ->post(route('tickets.rating.store', $ticket), ['rating' => 5])
        ->assertForbidden();

    expect(TicketRating::count())->toBe(0);
});

test('the rating is validated', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->post(route('tickets.rating.store', $ticket), [
            'rating' => 6,
            'comment' => str_repeat('a', 1001),
        ])
        ->assertSessionHasErrors(['rating', 'comment']);

    $this->actingAs($owner)
        ->post(route('tickets.rating.store', $ticket), [])
        ->assertSessionHasErrors('rating');

    expect(TicketRating::count())->toBe(0);
});

test('the user ticket page exposes the rating and whether rating is allowed', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRate', true)
            ->where('rating', null),
        );

    TicketRating::factory()->create([
        'ticket_id' => $ticket->id,
        'user_id' => $owner->id,
        'rating' => 4,
        'comment' => 'Baik.',
    ]);

    $this->actingAs($owner)
        ->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRate', false)
            ->where('rating.rating', 4)
            ->where('rating.comment', 'Baik.'),
        );
});

test('the admin ticket page exposes the user rating', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create(['name' => 'Pengguna Penilai']);
    $ticket = Ticket::factory()->status(TicketStatus::Closed)->create([
        'created_by' => $owner->id,
    ]);

    TicketRating::factory()->create([
        'ticket_id' => $ticket->id,
        'user_id' => $owner->id,
        'rating' => 5,
        'comment' => 'Sangat membantu.',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rating.rating', 5)
            ->where('rating.comment', 'Sangat membantu.')
            ->where('rating.user_name', 'Pengguna Penilai'),
        );
});
