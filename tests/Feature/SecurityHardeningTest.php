<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

test('web responses include the baseline security headers', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('hsts is added for secure requests', function () {
    $this->get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('http requests are redirected to https when forced', function () {
    config(['app.force_https' => true]);

    $this->get('/')
        ->assertStatus(301)
        ->assertRedirectContains('https://');
});

test('password reset requests are limited to three per hour', function () {
    Notification::fake();

    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect();
    }

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertStatus(429);
});

test('failed logins are logged without the password', function () {
    Log::spy();

    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password-rahasia',
    ])->assertSessionHasErrors('email');

    Log::shouldHaveReceived('warning')
        ->withArgs(function (string $message, array $context) use ($user): bool {
            return $message === 'Percobaan login gagal.'
                && ($context['email'] ?? null) === $user->email
                && ! array_key_exists('password', $context);
        })
        ->once();
});

test('the admin password command enforces fourteen characters', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin@ticketing.test']);

    $this->artisan('admin:password', ['--email' => $admin->email])
        ->expectsQuestion('Password baru (minimal 14 karakter)', 'pendek')
        ->expectsQuestion('Ulangi password baru', 'pendek')
        ->assertFailed();

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

test('the admin password command updates the shared admin account', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin@ticketing.test']);

    $this->artisan('admin:password', ['--email' => $admin->email])
        ->expectsQuestion('Password baru (minimal 14 karakter)', 'password-admin-baru')
        ->expectsQuestion('Ulangi password baru', 'password-admin-baru')
        ->assertSuccessful();

    $admin->refresh();

    expect(Hash::check('password-admin-baru', $admin->password))->toBeTrue()
        ->and($admin->hasActivatedAccount())->toBeTrue();
});

test('an account with an inactive status is rejected even with a valid session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();

    $user->update(['is_active' => false]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('a pending account is rejected even with a valid session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['password_set_at' => null])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});
