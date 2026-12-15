<?php

use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

function pendingInvitationUser(string $token = 'plain-invitation-token'): User
{
    $user = User::factory()->pendingActivation()->create();

    $user->forceFill([
        'invitation_token' => hash('sha256', $token),
        'invited_at' => now(),
    ])->save();

    return $user;
}

test('the invitation link renders the set password page', function () {
    $user = pendingInvitationUser();

    $this->get(route('invitation.show', [
        'user' => $user->id,
        'token' => 'plain-invitation-token',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/accept-invitation')
            ->where('email', $user->email)
            ->where('token', 'plain-invitation-token'),
        );
});

test('an invited user can choose a password and then log in', function () {
    $user = pendingInvitationUser();

    $this->post(route('invitation.accept', [
        'user' => $user->id,
        'token' => 'plain-invitation-token',
    ]), [
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertRedirect(route('login'));

    $user->refresh();

    expect($user->hasActivatedAccount())->toBeTrue()
        ->and($user->invitation_token)->toBeNull()
        ->and(Hash::check('password-baru-123', $user->password))->toBeTrue();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password-baru-123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('the invitation password must meet the minimum policy', function () {
    $user = pendingInvitationUser();

    $this->post(route('invitation.accept', [
        'user' => $user->id,
        'token' => 'plain-invitation-token',
    ]), [
        'password' => 'pendek',
        'password_confirmation' => 'pendek',
    ])->assertSessionHasErrors('password');

    expect($user->refresh()->hasActivatedAccount())->toBeFalse();
});

test('expired, reused, and unknown invitation links are rejected', function () {
    $expired = pendingInvitationUser();
    $expired->forceFill(['invited_at' => now()->subDays(8)])->save();

    $this->get(route('invitation.show', [
        'user' => $expired->id,
        'token' => 'plain-invitation-token',
    ]))->assertForbidden();

    $used = pendingInvitationUser();
    $used->forceFill(['password_set_at' => now()])->save();

    $this->get(route('invitation.show', [
        'user' => $used->id,
        'token' => 'plain-invitation-token',
    ]))->assertForbidden();

    $valid = pendingInvitationUser();

    $this->get(route('invitation.show', [
        'user' => $valid->id,
        'token' => 'token-yang-salah',
    ]))->assertForbidden();
});

test('pending activation and inactive accounts cannot log in', function () {
    $pending = User::factory()->pendingActivation()->create();
    $inactive = User::factory()->inactive()->create();

    $this->post(route('login.store'), [
        'email' => $pending->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => $inactive->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an admin can resend the invitation and the old token is replaced', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $user = pendingInvitationUser('token-lama');

    $this->actingAs($admin)
        ->post(route('admin.users.resend-invitation', $user))
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect(hash('sha256', 'token-lama'))->not->toBe($user->invitation_token)
        ->and($user->invited_at)->not->toBeNull();

    Notification::assertSentTo($user, UserInvitation::class);
});

test('resending an invitation is rate limited to three requests per hour', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $user = pendingInvitationUser();

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->actingAs($admin)
            ->post(route('admin.users.resend-invitation', $user))
            ->assertRedirect(route('admin.users.index'));
    }

    $this->actingAs($admin)
        ->post(route('admin.users.resend-invitation', $user))
        ->assertStatus(429);

    RateLimiter::clear($user->id.'|'.request()->ip());
});

test('an active account cannot receive an invitation but can receive a reset link', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.resend-invitation', $user))
        ->assertRedirect(route('admin.users.index'));

    Notification::assertNotSentTo($user, UserInvitation::class);

    $this->actingAs($admin)
        ->post(route('admin.users.send-password-reset', $user))
        ->assertRedirect(route('admin.users.index'));

    Notification::assertSentTo($user, ResetPassword::class);
});

test('a pending account cannot receive a password reset link', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $user = pendingInvitationUser();

    $this->actingAs($admin)
        ->post(route('admin.users.send-password-reset', $user))
        ->assertRedirect(route('admin.users.index'));

    Notification::assertNotSentTo($user, ResetPassword::class);
});

test('completing a password reset activates a pending account', function () {
    Notification::fake();

    $user = User::factory()->pendingActivation()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $notification = Notification::sent($user, ResetPassword::class)->first();

    $this->post(route('password.update'), [
        'token' => $notification->token,
        'email' => $user->email,
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->hasActivatedAccount())->toBeTrue();
});
