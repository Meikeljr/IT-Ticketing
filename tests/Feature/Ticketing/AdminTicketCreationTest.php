<?php

use App\Enums\ActivityVisibility;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Location;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('the admin create page lists active reporters, categories, and locations', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Budi Aktif']);
    User::factory()->create(['name' => 'Siti Nonaktif', 'is_active' => false]);
    Category::factory()->create(['name' => 'Jaringan']);
    Category::factory()->inactive()->create(['name' => 'Kategori Lama']);
    Location::factory()->create(['name' => 'Kantor Pusat']);

    $this->actingAs($admin)
        ->get(route('admin.tickets.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/tickets/create')
            ->has('users', 1)
            ->where('users.0.name', 'Budi Aktif')
            ->has('categories', 1)
            ->where('categories.0.name', 'Jaringan')
            ->has('locations', 1)
            ->where('locations.0.name', 'Kantor Pusat')
            ->has('priorities', 4),
        );
});

test('an admin can create a ticket on behalf of a user', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create(['name' => 'Admin IT']);
    $owner = User::factory()->create(['name' => 'Pengguna Lapor']);
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    $response = $this->actingAs($admin)->post(route('admin.tickets.store'), [
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'location_id' => $location->id,
        'priority' => TicketPriority::High->value,
        'description' => 'User datang langsung: printer macet di lantai 2.',
        'asset_information' => 'Printer HP, inventaris PRN-002.',
    ]);

    $ticket = Ticket::query()->sole();

    $response->assertRedirect(route('admin.tickets.show', $ticket));

    expect($ticket->created_by)->toBe($owner->id)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::High)
        ->and($ticket->title)->toBe('User datang langsung: printer macet di lantai 2.')
        ->and($ticket->description)->toBe('User datang langsung: printer macet di lantai 2.');

    $history = $ticket->statusHistories()->sole();

    expect($history->changed_by)->toBe($admin->id)
        ->and($history->new_status)->toBe(TicketStatus::Open->value);

    $activity = $ticket->activities()->sole();

    expect($activity->visibility)->toBe(ActivityVisibility::Public)
        ->and($activity->description)->toBe(
            'Tiket dicatat oleh Admin IT atas laporan langsung ke tim IT.',
        );

    expect(NotificationLog::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('priority may be left empty when an admin creates a ticket', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.tickets.store'), [
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'description' => 'Laporan langsung tanpa prioritas.',
        ])
        ->assertRedirect();

    expect(Ticket::query()->sole()->priority)->toBeNull();
});

test('an admin-created ticket is visible to its owner', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.tickets.store'), [
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'description' => 'Laporan langsung dari pengguna.',
        ])
        ->assertRedirect();

    $ticket = Ticket::query()->sole();

    $this->actingAs($owner)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $ticket->id),
        );

    $this->actingAs($owner)
        ->get(route('tickets.show', $ticket))
        ->assertOk();
});

test('a regular user cannot access the admin ticket creation form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.tickets.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.tickets.store'), [])
        ->assertForbidden();
});

test('an admin cannot create a ticket for inactive users or inactive categories', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $inactiveUser = User::factory()->create(['is_active' => false]);
    $activeUser = User::factory()->create();
    $category = Category::factory()->create();
    $inactiveCategory = Category::factory()->inactive()->create();

    $this->actingAs($admin)
        ->post(route('admin.tickets.store'), [
            'user_id' => $inactiveUser->id,
            'category_id' => $category->id,
            'description' => 'Laporan langsung.',
        ])
        ->assertSessionHasErrors('user_id');

    $this->actingAs($admin)
        ->post(route('admin.tickets.store'), [
            'user_id' => 999999,
            'category_id' => $category->id,
            'description' => 'Laporan langsung.',
        ])
        ->assertSessionHasErrors('user_id');

    $this->actingAs($admin)
        ->post(route('admin.tickets.store'), [
            'user_id' => $activeUser->id,
            'category_id' => $inactiveCategory->id,
            'description' => 'Laporan langsung.',
        ])
        ->assertSessionHasErrors('category_id');

    expect(Ticket::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});
