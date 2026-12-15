<?php

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\Category;
use App\Models\Department;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('the create page lists active categories and the authenticated user department', function () {
    $department = Department::factory()->create(['name' => 'Keuangan']);
    $user = User::factory()->for($department)->create();
    Category::factory()->create(['name' => 'Jaringan']);
    Category::factory()->inactive()->create(['name' => 'Kategori Lama']);

    $this->actingAs($user)
        ->get(route('tickets.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('user/tickets/create')
            ->has('categories', 1)
            ->where('categories.0.name', 'Jaringan')
            ->has('departments', 1)
            ->where('defaultDepartmentId', $department->id)
            ->has('priorities', 4)
            ->where('priorities.0.value', 'low')
            ->missing('locations'),
        );
});

test('a user can create a ticket', function () {
    Queue::fake();

    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    $category = Category::factory()->create();
    $otherDepartment = Department::factory()->create();

    $response = $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => $otherDepartment->id,
        'category_id' => $category->id,
        'location_text' => 'Pos Security',
        'description' => 'Printer di lantai 2 menampilkan error kertas macet.',
        'asset_information' => 'Printer HP LaserJet, inventaris PRN-001.',
    ]);

    $ticket = Ticket::query()->sole();

    $response->assertRedirect(route('tickets.show', $ticket));

    expect($ticket->ticket_number)->toMatch('/^IT-\d{4}-\d{6}$/')
        ->and($ticket->created_by)->toBe($user->id)
        ->and($ticket->category_id)->toBe($category->id)
        ->and($ticket->department_id)->toBe($otherDepartment->id)
        ->and($ticket->location_text)->toBe('Pos Security')
        ->and($ticket->title)->toBe('Printer di lantai 2 menampilkan error kertas macet.')
        ->and($ticket->description)->toBe('Printer di lantai 2 menampilkan error kertas macet.')
        ->and($ticket->asset_information)->toBe('Printer HP LaserJet, inventaris PRN-001.')
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBeNull();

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
        ->and($log->message)->toContain('Pos Security')
        ->and($log->message)->toContain(route('admin.tickets.show', $ticket));

    Queue::assertPushed(
        SendTelegramTicketNotification::class,
        fn (SendTelegramTicketNotification $job): bool => $job->notificationLogId === $log->id,
    );
});

test('a user can set the initial ticket priority', function () {
    Queue::fake();

    $user = User::factory()->for(Department::factory())->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => $user->department_id,
        'category_id' => $category->id,
        'description' => 'Server ruang IT tidak dapat diakses sejak pagi.',
        'priority' => TicketPriority::High->value,
    ])->assertRedirect();

    expect(Ticket::query()->sole()->priority)->toBe(TicketPriority::High);
});

test('asset information is optional and the ticket department comes from its owner', function () {
    Queue::fake();

    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => $department->id,
        'category_id' => $category->id,
        'description' => 'Aplikasi internal lambat sejak pagi.',
    ])->assertRedirect();

    $ticket = Ticket::query()->sole();

    expect($ticket->department_id)->toBe($department->id)
        ->and($ticket->asset_information)->toBeNull();
});

test('manual time fields are ignored when a user creates a ticket', function () {
    Queue::fake();

    $user = User::factory()->for(Department::factory())->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => $user->department_id,
        'category_id' => $category->id,
        'description' => 'Laporan user tanpa isian waktu manual.',
        'reported_at' => now()->subDays(3)->format('Y-m-d H:i:s'),
        'started_at' => now()->subDays(2)->format('Y-m-d H:i:s'),
        'resolved_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'resolution_notes' => 'Tidak boleh tersimpan dari form User.',
        'final_status' => TicketStatus::Closed->value,
    ])->assertRedirect();

    $ticket = Ticket::query()->sole();

    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->started_at)->toBeNull()
        ->and($ticket->resolved_at)->toBeNull()
        ->and($ticket->closed_at)->toBeNull()
        ->and($ticket->resolutions()->count())->toBe(0);
});

test('a user cannot create a ticket with an unknown department', function () {
    Queue::fake();

    $user = User::factory()->for(Department::factory())->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => 999999,
        'category_id' => $category->id,
        'description' => 'Departemen tidak dikenal.',
    ])->assertSessionHasErrors('department_id');

    expect(Ticket::query()->count())->toBe(0);
});

test('ticket creation validates input and rejects inactive categories', function () {
    Queue::fake();

    $user = User::factory()->create();
    $inactiveCategory = Category::factory()->inactive()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $inactiveCategory->id,
        'description' => '',
        'asset_information' => str_repeat('a', 2001),
        'priority' => 'urgent',
    ])->assertSessionHasErrors([
        'category_id',
        'description',
        'asset_information',
        'priority',
    ]);

    expect(Ticket::count())->toBe(0)
        ->and(NotificationLog::count())->toBe(0);

    Queue::assertNothingPushed();
});

test('a user without a department cannot create a ticket', function () {
    Queue::fake();

    $user = User::factory()->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $category->id,
        'description' => 'Laptop tidak dapat menyala.',
    ])->assertSessionHasErrors('department_id');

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
        'description' => 'Tidak boleh',
    ])->assertForbidden();

    expect(Ticket::count())->toBe(0);

    Queue::assertNothingPushed();
});

test('guests cannot create tickets', function () {
    $this->get(route('tickets.create'))->assertRedirect(route('login'));
    $this->post(route('tickets.store'))->assertRedirect(route('login'));
});
