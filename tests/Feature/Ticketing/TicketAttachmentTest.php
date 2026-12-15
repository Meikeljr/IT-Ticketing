<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Queue::fake();
    Storage::fake('local');
});

test('a user can upload attachments when creating a ticket', function () {
    $user = User::factory()->for(Department::factory())->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => $user->department_id,
        'category_id' => $category->id,
        'description' => 'Layar laptop berkedip dan menampilkan garis.',
        'attachments' => [
            UploadedFile::fake()->create('foto-layar.jpg', 120, 'image/jpeg'),
            UploadedFile::fake()->create('laporan.pdf', 80, 'application/pdf'),
        ],
    ])->assertRedirect();

    $ticket = Ticket::query()->sole();
    $attachments = $ticket->attachments()->orderBy('id')->get();

    expect($attachments)->toHaveCount(2)
        ->and($attachments[0]->original_name)->toBe('foto-layar.jpg')
        ->and($attachments[0]->mime_type)->toBe('image/jpeg')
        ->and($attachments[0]->user_id)->toBe($user->id)
        ->and($attachments[1]->original_name)->toBe('laporan.pdf');

    Storage::disk('local')->assertExists($attachments[0]->path);
    Storage::disk('local')->assertExists($attachments[1]->path);
});

test('attachments appear on the ticket detail page', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->create(['created_by' => $user->id]);
    $attachment = TicketAttachment::factory()->create([
        'ticket_id' => $ticket->id,
        'user_id' => $user->id,
        'original_name' => 'bukti.pdf',
    ]);

    $this->actingAs($user)
        ->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('attachments', 1)
            ->where('attachments.0.id', $attachment->id)
            ->where('attachments.0.original_name', 'bukti.pdf'),
        );
});

test('an owner can download their attachment', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->create(['created_by' => $owner->id]);
    $attachment = TicketAttachment::factory()->create(['ticket_id' => $ticket->id]);

    Storage::disk('local')->put($attachment->path, 'file contents');

    $this->actingAs($owner)
        ->get(route('tickets.attachments.download', [$ticket, $attachment]))
        ->assertOk()
        ->assertDownload($attachment->original_name);
});

test('an admin can download any attachment', function () {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->create();
    $attachment = TicketAttachment::factory()->create(['ticket_id' => $ticket->id]);

    Storage::disk('local')->put($attachment->path, 'file contents');

    $this->actingAs($admin)
        ->get(route('tickets.attachments.download', [$ticket, $attachment]))
        ->assertOk()
        ->assertDownload($attachment->original_name);
});

test('another user cannot download an attachment they do not own', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $ticket = Ticket::factory()->create(['created_by' => $owner->id]);
    $attachment = TicketAttachment::factory()->create(['ticket_id' => $ticket->id]);

    Storage::disk('local')->put($attachment->path, 'file contents');

    $this->actingAs($other)
        ->get(route('tickets.attachments.download', [$ticket, $attachment]))
        ->assertForbidden();
});

test('an attachment cannot be downloaded through a different ticket', function () {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->create(['created_by' => $owner->id]);
    $otherTicket = Ticket::factory()->create(['created_by' => $owner->id]);
    $attachment = TicketAttachment::factory()->create(['ticket_id' => $ticket->id]);

    Storage::disk('local')->put($attachment->path, 'file contents');

    $this->actingAs($owner)
        ->get(route('tickets.attachments.download', [$otherTicket, $attachment]))
        ->assertNotFound();
});

test('unsupported attachment types are rejected', function () {
    $user = User::factory()->for(Department::factory())->create();
    $category = Category::factory()->create();

    $this->actingAs($user)->post(route('tickets.store'), [
        'department_id' => $user->department_id,
        'category_id' => $category->id,
        'description' => 'Lampiran berbahaya.',
        'attachments' => [
            UploadedFile::fake()->create('program.exe', 10, 'application/x-msdownload'),
        ],
    ])->assertSessionHasErrors('attachments.0');

    expect(Ticket::count())->toBe(0)
        ->and(TicketAttachment::count())->toBe(0);
});

test('at most five attachments may be uploaded', function () {
    $user = User::factory()->for(Department::factory())->create();
    $category = Category::factory()->create();

    $attachments = collect(range(1, 6))
        ->map(fn (int $index): UploadedFile => UploadedFile::fake()->create(
            "berkas-{$index}.pdf",
            10,
            'application/pdf',
        ))
        ->all();

    $this->actingAs($user)->post(route('tickets.store'), [
        'category_id' => $category->id,
        'description' => 'Terlalu banyak lampiran.',
        'attachments' => $attachments,
    ])->assertSessionHasErrors('attachments');

    expect(Ticket::count())->toBe(0);
});
