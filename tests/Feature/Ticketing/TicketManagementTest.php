<?php

use App\Enums\ActivityVisibility;
use App\Enums\NotificationStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\ItPersonnel;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('an admin can change the ticket status and it is recorded', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Open)->create();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::InProgress->value,
            'note' => 'Mulai ditangani.',
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::InProgress)
        ->and($ticket->resolved_at)->toBeNull()
        ->and($ticket->closed_at)->toBeNull();

    $history = $ticket->statusHistories()->latest('id')->sole();

    expect($history->old_status)->toBe(TicketStatus::Open->value)
        ->and($history->new_status)->toBe(TicketStatus::InProgress->value)
        ->and($history->changed_by)->toBe($admin->id)
        ->and($history->note)->toBe('Mulai ditangani.');
});

test('an invalid status transition is rejected', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Open)->create();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Reopened->value,
        ])
        ->assertSessionHasErrors('status');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->statusHistories()->count())->toBe(0);
});

test('resolving, closing, and reopening set the matching timestamps', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::InProgress)->create();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Resolved->value,
        ])
        ->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->resolved_at)->not->toBeNull()
        ->and($ticket->closed_at)->toBeNull();

    $resolvedAt = $ticket->resolved_at;

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Closed->value,
        ])
        ->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Closed)
        ->and($ticket->resolved_at?->equalTo($resolvedAt))->toBeTrue()
        ->and($ticket->closed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Reopened->value,
        ])
        ->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Reopened)
        ->and($ticket->resolved_at)->toBeNull()
        ->and($ticket->closed_at)->toBeNull();
});

test('an admin can change the ticket priority without adding status history', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create(['priority' => null]);

    $this->actingAs($admin)
        ->get(route('admin.tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ticket.priority', null)
            ->where('ticket.priority_label', null),
        );

    $this->actingAs($admin)
        ->patch(route('admin.tickets.priority', $ticket), [
            'priority' => TicketPriority::Critical->value,
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    expect($ticket->refresh()->priority)->toBe(TicketPriority::Critical)
        ->and($ticket->statusHistories()->count())->toBe(0);
});

test('invalid status and priority values are rejected', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->priority(TicketPriority::Medium)->create();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), ['status' => 'unknown'])
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->patch(route('admin.tickets.priority', $ticket), ['priority' => 'unknown'])
        ->assertSessionHasErrors('priority');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::Medium);
});

test('a user cannot change the ticket status or priority', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create([
        'status' => TicketStatus::Open,
        'priority' => TicketPriority::Medium,
    ]);

    $this->actingAs($user)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::InProgress->value,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('admin.tickets.priority', $ticket), [
            'priority' => TicketPriority::High->value,
        ])
        ->assertForbidden();

    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::Medium)
        ->and($ticket->statusHistories()->count())->toBe(0);
});

test('an admin can assign one or multiple IT personnel and preserve unassignment history', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create();
    $andi = ItPersonnel::factory()->create(['name' => 'Andi']);
    $budi = ItPersonnel::factory()->create(['name' => 'Budi']);
    $citra = ItPersonnel::factory()->create(['name' => 'Citra']);

    $this->actingAs($admin)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [$andi->id],
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    expect($ticket->assignments()->whereNull('unassigned_at')->pluck('it_personnel_id')->all())
        ->toBe([$andi->id]);

    $this->actingAs($admin)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [$budi->id, $citra->id],
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $assignments = $ticket->assignments()->orderBy('id')->get();

    expect($assignments)->toHaveCount(3)
        ->and($assignments->firstWhere('it_personnel_id', $andi->id)?->unassigned_at)->not->toBeNull()
        ->and($assignments->whereNull('unassigned_at')->pluck('it_personnel_id')->sort()->values()->all())
        ->toBe([$budi->id, $citra->id]);

    $this->actingAs($admin)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [$andi->id],
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    expect($ticket->assignments()->count())->toBe(4)
        ->and($ticket->assignments()->whereNull('unassigned_at')->pluck('it_personnel_id')->all())
        ->toBe([$andi->id]);
});

test('inactive IT personnel cannot be assigned and users cannot modify assignments', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();
    $inactive = ItPersonnel::factory()->inactive()->create();

    $this->actingAs($admin)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [$inactive->id],
        ])
        ->assertSessionHasErrors('personnel_ids.0');

    $this->actingAs($user)
        ->put(route('admin.tickets.assignments', $ticket), [
            'personnel_ids' => [],
        ])
        ->assertForbidden();

    expect($ticket->assignments()->count())->toBe(0);
});

test('an admin can add internal and public activities and internal notes stay hidden from users', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();
    $personnel = ItPersonnel::factory()->create(['name' => 'Andi']);

    $this->actingAs($admin)
        ->post(route('admin.tickets.activities', $ticket), [
            'it_personnel_id' => $personnel->id,
            'activity_type' => 'troubleshooting',
            'visibility' => ActivityVisibility::Internal->value,
            'description' => 'Cek switch lantai 2.',
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $this->actingAs($admin)
        ->post(route('admin.tickets.activities', $ticket), [
            'it_personnel_id' => $personnel->id,
            'activity_type' => 'update',
            'visibility' => ActivityVisibility::Public->value,
            'description' => 'Sedang dilakukan pengecekan jaringan.',
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $this->actingAs($admin)
        ->get(route('admin.tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activities', 2)
            ->where('activities.0.visibility', ActivityVisibility::Internal->value)
            ->where('activities.0.personnel', 'Andi')
            ->where('activities.1.visibility', ActivityVisibility::Public->value),
        );

    $this->actingAs($user)
        ->get(route('tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activities', 1)
            ->where('activities.0.description', 'Sedang dilakukan pengecekan jaringan.')
            ->missing('activities.0.personnel')
            ->missing('activities.0.visibility'),
        );
});

test('a user cannot post ticket activities and invalid activity input is rejected', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();
    $inactive = ItPersonnel::factory()->inactive()->create();

    $this->actingAs($user)
        ->post(route('admin.tickets.activities', $ticket), [
            'it_personnel_id' => $inactive->id,
            'activity_type' => 'note',
            'visibility' => ActivityVisibility::Public->value,
            'description' => 'Tidak boleh.',
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.tickets.activities', $ticket), [
            'it_personnel_id' => $inactive->id,
            'activity_type' => 'invalid',
            'visibility' => 'secret',
            'description' => '',
        ])
        ->assertSessionHasErrors(['it_personnel_id', 'activity_type', 'visibility', 'description']);

    expect($ticket->activities()->count())->toBe(0);
});

test('an admin can resolve a ticket with required notes and personnel', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->status(TicketStatus::InProgress)->create();
    $personnel = ItPersonnel::factory()->create(['name' => 'Budi']);

    $this->actingAs($admin)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $personnel->id,
            'resolution_notes' => 'Kabel LAN diganti dan koneksi normal kembali.',
        ])
        ->assertRedirect(route('admin.tickets.show', $ticket));

    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->resolved_at)->not->toBeNull()
        ->and($ticket->resolutions()->count())->toBe(1)
        ->and($ticket->statusHistories()->latest('id')->first()?->new_status)->toBe(TicketStatus::Resolved->value);

    $resolution = $ticket->resolutions()->sole();

    expect($resolution->resolved_by)->toBe($personnel->id)
        ->and($resolution->resolution_notes)->toBe('Kabel LAN diganti dan koneksi normal kembali.');

    $this->actingAs($user)
        ->get(route('tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->has('resolutions', 1)
            ->where('resolutions.0.resolution_notes', 'Kabel LAN diganti dan koneksi normal kembali.')
            ->missing('resolutions.0.personnel')
            ->missing('resolutions.0.resolved_by'),
        );
});

test('resolving a ticket validates input and rejects non-admin users', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->status(TicketStatus::Open)->create();
    $inactive = ItPersonnel::factory()->inactive()->create();

    $this->actingAs($user)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $inactive->id,
            'resolution_notes' => 'Tidak boleh.',
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $inactive->id,
            'resolution_notes' => '',
        ])
        ->assertSessionHasErrors(['resolved_by', 'resolution_notes']);

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->resolutions()->count())->toBe(0);
});

test('a ticket supports the full lifecycle and keeps earlier resolutions when reopened', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Open)->create();
    $personnel = ItPersonnel::factory()->create(['name' => 'Citra']);

    foreach ([
        TicketStatus::InProgress,
        TicketStatus::Pending,
        TicketStatus::InProgress,
    ] as $status) {
        $this->actingAs($admin)
            ->patch(route('admin.tickets.status', $ticket), ['status' => $status->value])
            ->assertRedirect();
    }

    $this->actingAs($admin)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $personnel->id,
            'resolution_notes' => 'Penyelesaian pertama.',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Closed->value,
        ])
        ->assertRedirect();

    expect($ticket->refresh()->status)->toBe(TicketStatus::Closed)
        ->and($ticket->closed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.tickets.status', $ticket), [
            'status' => TicketStatus::Reopened->value,
            'note' => 'Kendala muncul kembali.',
        ])
        ->assertRedirect();

    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::Reopened)
        ->and($ticket->resolved_at)->toBeNull()
        ->and($ticket->closed_at)->toBeNull()
        ->and($ticket->resolutions()->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.tickets.resolve', $ticket), [
            'resolved_by' => $personnel->id,
            'resolution_notes' => 'Penyelesaian kedua.',
        ])
        ->assertRedirect();

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->resolutions()->orderBy('id')->pluck('resolution_notes')->all())
        ->toBe(['Penyelesaian pertama.', 'Penyelesaian kedua.'])
        ->and($ticket->statusHistories()->count())->toBe(7);
});

test('an admin can delete a ticket and clean up its attachments', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create();
    $attachment = TicketAttachment::factory()->create(['ticket_id' => $ticket->id]);
    $pendingNotificationLog = NotificationLog::factory()->create(['ticket_id' => $ticket->id]);
    $sentNotificationLog = NotificationLog::factory()->create([
        'ticket_id' => $ticket->id,
        'status' => NotificationStatus::Sent,
    ]);

    Storage::disk('local')->put($attachment->path, 'attachment contents');

    $this->actingAs($admin)
        ->delete(route('admin.tickets.destroy', $ticket))
        ->assertRedirect(route('admin.tickets.index'));

    $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    $this->assertDatabaseMissing('ticket_attachments', ['id' => $attachment->id]);
    $this->assertDatabaseMissing('notification_logs', ['id' => $pendingNotificationLog->id]);
    $this->assertDatabaseHas('notification_logs', [
        'id' => $sentNotificationLog->id,
        'ticket_id' => null,
    ]);
    Storage::disk('local')->assertMissing($attachment->path);
});

test('a regular user cannot delete a ticket', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'creator')->create();

    $this->actingAs($user)
        ->delete(route('admin.tickets.destroy', $ticket))
        ->assertForbidden();

    $this->assertModelExists($ticket);
});

test('a guest is redirected when attempting to delete a ticket', function () {
    $ticket = Ticket::factory()->create();

    $this->delete(route('admin.tickets.destroy', $ticket))
        ->assertRedirect(route('login'));

    $this->assertModelExists($ticket);
});
