<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a user only sees their own tickets', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $ownTicket = Ticket::factory()->for($user, 'creator')->create();
    Ticket::factory()->for($otherUser, 'creator')->create();

    $this->actingAs($user)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('user/tickets/index')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.ticket_number', $ownTicket->ticket_number)
            ->missing('tickets.data.0.assignments')
            ->missing('tickets.data.0.personnel'),
        );
});

test('an admin sees every ticket', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    Ticket::factory()->count(2)->for($user, 'creator')->create();

    $this->actingAs($admin)
        ->get(route('admin.tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/tickets/index')
            ->has('tickets.data', 2),
        );
});

test('an admin can filter tickets by status and search term', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $openTicket = Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::Open)
        ->create(['title' => 'Printer rusak']);

    Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::Resolved)
        ->create(['title' => 'Email tidak bisa dikirim']);

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', ['status' => 'open']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $openTicket->id),
        );

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', ['search' => 'Printer']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $openTicket->id),
        );
});

test('an admin can filter tickets by priority, category, department, and date range', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $network = Category::factory()->create(['name' => 'Jaringan']);
    $hardware = Category::factory()->create(['name' => 'Hardware']);
    $departmentA = Department::factory()->create(['name' => 'Operasional']);
    $departmentB = Department::factory()->create(['name' => 'Pemasaran']);

    $matching = Ticket::factory()
        ->for($user, 'creator')
        ->for($network)
        ->priority(TicketPriority::Critical)
        ->create([
            'department_id' => $departmentA->id,
            'created_at' => '2026-12-02 10:00:00',
            'updated_at' => '2026-12-02 10:00:00',
        ]);

    Ticket::factory()
        ->for($user, 'creator')
        ->for($hardware)
        ->priority(TicketPriority::Low)
        ->create([
            'department_id' => $departmentB->id,
            'created_at' => '2026-11-15 10:00:00',
            'updated_at' => '2026-11-15 10:00:00',
        ]);

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', ['priority' => TicketPriority::Critical->value]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $matching->id),
        );

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', ['category_id' => $network->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $matching->id),
        );

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', ['department_id' => $departmentA->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $matching->id),
        );

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-03',
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $matching->id),
        );

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', [
            'date_from' => '2026-12-05',
            'date_to' => '2026-12-01',
        ]))
        ->assertSessionHasErrors('date_to');
});

test('admin ticket list is paginated', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    Ticket::factory()->count(16)->for($user, 'creator')->create();

    $this->actingAs($admin)
        ->get(route('admin.tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 15)
            ->where('tickets.total', 16),
        );
});

test('the admin queue starts with the oldest active tickets and exposes status counts', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $oldestActive = Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::Open)
        ->create(['created_at' => now()->subDays(3)]);
    $newerActive = Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::Pending)
        ->create(['created_at' => now()->subDay()]);
    Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::Resolved)
        ->create();

    $this->actingAs($admin)
        ->get(route('admin.tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/tickets/index')
            ->has('tickets.data', 2)
            ->where('tickets.data.0.id', $oldestActive->id)
            ->where('tickets.data.1.id', $newerActive->id)
            ->where('statusCounts.active', 2)
            ->where('statusCounts.open', 1)
            ->where('statusCounts.pending', 1)
            ->where('statusCounts.resolved', 1)
            ->where('statusCounts.all', 3),
        );

    $this->actingAs($admin)
        ->get(route('admin.tickets.index', ['status' => 'all']))
        ->assertInertia(fn (Assert $page) => $page->has('tickets.data', 3));
});

test('user ticket tabs and search filter the list', function () {
    $user = User::factory()->create();

    $active = Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::InProgress)
        ->create(['ticket_number' => 'IT-2026-000101', 'title' => 'WiFi lantai dua mati']);
    $completed = Ticket::factory()
        ->for($user, 'creator')
        ->status(TicketStatus::Resolved)
        ->create(['ticket_number' => 'IT-2026-000102', 'title' => 'Printer macet']);

    $this->actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $active->id)
            ->where('filters.status', 'active'),
        );

    $this->actingAs($user)
        ->get(route('tickets.index', ['status' => 'completed']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $completed->id)
            ->where('filters.status', 'completed'),
        );

    $this->actingAs($user)
        ->get(route('tickets.index', ['search' => 'IT-2026-000101']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $active->id),
        );

    $this->actingAs($user)
        ->get(route('tickets.index', [
            'status' => 'completed',
            'search' => 'Printer',
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $completed->id),
        );
});

test('the create ticket page accepts the category and description from the Beranda', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Network']);

    $this->actingAs($user)
        ->get(route('tickets.create', [
            'category' => $category->id,
            'desc' => 'WiFi putus: ',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('user/tickets/create')
            ->where('initialCategoryId', $category->id)
            ->where('initialDescription', 'WiFi putus:'),
        );
});

test('ticket policy prevents users from viewing other users tickets', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $ownTicket = Ticket::factory()->for($user, 'creator')->create();
    $otherTicket = Ticket::factory()->for($otherUser, 'creator')->create();

    expect($user->can('view', $ownTicket))->toBeTrue()
        ->and($user->can('view', $otherTicket))->toBeFalse()
        ->and($admin->can('view', $otherTicket))->toBeTrue();
});

test('only admins may change ticket status', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();

    expect($user->can('updateStatus', $ticket))->toBeFalse()
        ->and($admin->can('updateStatus', $ticket))->toBeTrue();
});
