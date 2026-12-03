<?php

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\Category;
use App\Models\Location;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('the create page lists active categories and locations', function () {
    $user = User::factory()->create();
    Category::factory()->create(['name' => 'Jaringan']);
    Category::factory()->inactive()->create(['name' => 'Kategori Lama']);
    Location::factory()->create(['name' => 'Kantor Pusat']);

    $this->actingAs($user)
        ->get(route('tickets.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('user/tickets/create')
            ->has('categories', 1)
            ->where('categories.0.name', 'Jaringan')
            ->has('locations', 1)
            ->where('locations.0.name', 'Kantor Pusat'),
        );
});

test('a user can create a ticket', function () {
    Queue::fake();

    $user = User::factory()->create();
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    $response = $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $category->id,
        'location_id' => $location->id,
        'title' => 'Printer tidak bisa mencetak',
        'description' => 'Printer di lantai 2 menampilkan error kertas macet.',
        'asset_information' => 'Printer HP LaserJet, inventaris PRN-001.',
    ]);

    $ticket = Ticket::query()->sole();

    $response->assertRedirect(route('tickets.show', $ticket));

    expect($ticket->ticket_number)->toMatch('/^IT-\d{4}-\d{6}$/')
        ->and($ticket->created_by)->toBe($user->id)
        ->and($ticket->category_id)->toBe($category->id)
        ->and($ticket->location_id)->toBe($location->id)
        ->and($ticket->title)->toBe('Printer tidak bisa mencetak')
        ->and($ticket->description)->toBe('Printer di lantai 2 menampilkan error kertas macet.')
        ->and($ticket->asset_information)->toBe('Printer HP LaserJet, inventaris PRN-001.')
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::Medium);

    expect($ticket->statusHistories()->count())->toBe(1)
        ->and($ticket->activities()->count())->toBe(1);

    $activity = $ticket->activities()->sole();
    expect($activity->visibility)->toBe(ActivityVisibility::Public)
        ->and($activity->activity_type)->toBe('created');

    $log = NotificationLog::query()->sole();
    expect($log->ticket_id)->toBe($ticket->id)
        ->and($log->channel)->toBe('telegram')
        ->and($log->event_type)->toBe('ticket.created')
        ->and($log->status)->toBe(NotificationStatus::Pending)
        ->and($log->message)->toContain($ticket->ticket_number)
        ->and($log->message)->toContain($ticket->title)
        ->and($log->message)->toContain(route('admin.tickets.show', $ticket));

    Queue::assertPushed(
        SendTelegramTicketNotification::class,
        fn (SendTelegramTicketNotification $job): bool => $job->notificationLogId === $log->id,
    );
});

test('location and asset information are optional', function () {
    Queue::fake();

    $user = User::factory()->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $category->id,
        'title' => 'Aplikasi lambat',
        'description' => 'Aplikasi internal lambat sejak pagi.',
    ])->assertRedirect();

    $ticket = Ticket::query()->sole();

    expect($ticket->location_id)->toBeNull()
        ->and($ticket->asset_information)->toBeNull();
});

test('ticket creation validates input and rejects inactive categories', function () {
    Queue::fake();

    $user = User::factory()->create();
    $inactiveCategory = Category::factory()->inactive()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $inactiveCategory->id,
        'location_id' => 999999,
        'title' => '',
        'description' => '',
        'asset_information' => str_repeat('a', 2001),
    ])->assertSessionHasErrors([
        'category_id',
        'location_id',
        'title',
        'description',
        'asset_information',
    ]);

    expect(Ticket::count())->toBe(0)
        ->and(NotificationLog::count())->toBe(0);

    Queue::assertNothingPushed();
});

test('an inactive user cannot create a ticket', function () {
    Queue::fake();

    $user = User::factory()->inactive()->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $category->id,
        'title' => 'Tidak boleh',
        'description' => 'Tidak boleh',
    ])->assertForbidden();

    expect(Ticket::count())->toBe(0);

    Queue::assertNothingPushed();
});

test('guests cannot create tickets', function () {
    $this->get(route('tickets.create'))->assertRedirect(route('login'));
    $this->post(route('tickets.store'))->assertRedirect(route('login'));
});
