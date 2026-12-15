<?php

use App\Enums\NotificationStatus;
use App\Jobs\SendTelegramTicketNotification;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('a regular user cannot access the notification monitor', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.notifications.index'))
        ->assertForbidden();
});

test('an admin sees notification logs with status counts', function () {
    $admin = User::factory()->admin()->create();
    $failed = NotificationLog::factory()->create([
        'status' => NotificationStatus::Failed,
        'response' => 'Pengiriman Telegram gagal.',
    ]);
    $sent = NotificationLog::factory()->create([
        'status' => NotificationStatus::Sent,
        'sent_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/notifications/index')
            ->has('logs.data', 2)
            ->where('logs.data.0.id', $sent->id)
            ->where('logs.data.1.id', $failed->id)
            ->where('logs.data.1.status', NotificationStatus::Failed->value)
            ->where('logs.data.1.status_label', 'Gagal')
            ->where('logs.data.1.message', $failed->message)
            ->where('logs.data.1.response', 'Pengiriman Telegram gagal.')
            ->where('counts.failed', 1)
            ->where('counts.sent', 1)
            ->where('counts.pending', 0)
            ->has('statuses', 3)
            ->has('eventTypes', 1),
        );
});

test('notification logs can be filtered by status', function () {
    $admin = User::factory()->admin()->create();
    NotificationLog::factory()->create(['status' => NotificationStatus::Failed]);
    NotificationLog::factory()->create(['status' => NotificationStatus::Sent]);

    $this->actingAs($admin)
        ->get(route('admin.notifications.index', ['status' => 'failed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.status', NotificationStatus::Failed->value),
        );
});

test('an admin can re-queue a failed notification', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $log = NotificationLog::factory()->create([
        'status' => NotificationStatus::Failed,
        'response' => 'Pengiriman Telegram gagal.',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.notifications.retry', $log))
        ->assertRedirect();

    expect($log->refresh()->status)->toBe(NotificationStatus::Pending)
        ->and($log->response)->toBeNull();

    Queue::assertPushed(
        SendTelegramTicketNotification::class,
        fn (SendTelegramTicketNotification $job): bool => $job->notificationLogId === $log->id,
    );
});

test('a sent notification cannot be re-queued', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $log = NotificationLog::factory()->create([
        'status' => NotificationStatus::Sent,
        'sent_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.notifications.retry', $log))
        ->assertRedirect();

    expect($log->refresh()->status)->toBe(NotificationStatus::Sent);

    Queue::assertNothingPushed();
});

test('an admin can clear all notification logs', function () {
    $admin = User::factory()->admin()->create();
    NotificationLog::factory()->count(3)->create();

    $this->actingAs($admin)
        ->delete(route('admin.notifications.clear'))
        ->assertRedirect();

    expect(NotificationLog::query()->count())->toBe(0);
});

test('a regular user cannot clear notification logs', function () {
    $user = User::factory()->create();
    NotificationLog::factory()->count(2)->create();

    $this->actingAs($user)
        ->delete(route('admin.notifications.clear'))
        ->assertForbidden();

    expect(NotificationLog::query()->count())->toBe(2);
});
