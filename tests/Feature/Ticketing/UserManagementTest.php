<?php

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('an admin sees managed user accounts without the admin account', function () {
    $admin = User::factory()->admin()->create(['name' => 'Shared Admin']);
    $finance = Department::factory()->create(['name' => 'Finance']);
    $activeUser = User::factory()->for($finance)->create(['name' => 'Dewi', 'is_active' => true]);
    $inactiveUser = User::factory()->inactive()->create(['name' => 'Eko']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 2)
            ->where('users.data.0.name', 'Dewi')
            ->where('users.data.0.account_status', 'active')
            ->where('users.data.1.name', 'Eko')
            ->where('users.data.1.account_status', 'inactive'),
        );

    $this->actingAs($admin)
        ->get(route('admin.users.index', [
            'search' => 'Dewi',
            'status' => 'active',
            'department_id' => $finance->id,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $activeUser->id),
        );

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $inactiveUser->id),
        );
});

test('an admin can create a pending account and the invitation email is sent', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create(['name' => 'Operasional']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Rina Sari',
            'email' => 'rina@company.test',
            'department_id' => $department->id,
        ])
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'rina@company.test')->sole();

    expect($created->role)->toBe(UserRole::User)
        ->and($created->department_id)->toBe($department->id)
        ->and($created->is_active)->toBeTrue()
        ->and($created->hasActivatedAccount())->toBeFalse()
        ->and($created->invitation_token)->not->toBeNull()
        ->and($created->invited_at)->not->toBeNull();

    Notification::assertSentTo($created, UserInvitation::class);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $created), [
            'name' => 'Rina Wijaya',
            'email' => 'rina@company.test',
            'department_id' => $department->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($created->refresh()->name)->toBe('Rina Wijaya');
});

test('an admin can deactivate and reactivate user accounts', function () {
    $admin = User::factory()->admin()->create();
    $created = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $created))
        ->assertRedirect(route('admin.users.index'));

    expect($created->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $created))
        ->assertRedirect(route('admin.users.index'));

    expect($created->refresh()->is_active)->toBeTrue();
});

test('managed user accounts require a valid department', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Tanpa Departemen',
            'email' => 'tanpa-departemen@company.test',
        ])
        ->assertSessionHasErrors('department_id');

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'department_id' => null,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('department_id');

    expect(User::query()->where('email', 'tanpa-departemen@company.test')->exists())->toBeFalse()
        ->and($user->refresh()->department_id)->toBeNull();
});

test('admin accounts cannot be modified through user management and non-admins are forbidden', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $admin), [
            'name' => 'Hacked Admin',
            'email' => $admin->email,
            'is_active' => false,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $admin))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.users.resend-invitation', $admin))
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.users.store'), [])->assertForbidden();
    $this->actingAs($user)->patch(route('admin.users.update', $user), [])->assertForbidden();
    $this->actingAs($user)->patch(route('admin.users.toggle-active', $user))->assertForbidden();
});

test('the managed user list can be filtered by pending activation', function () {
    $admin = User::factory()->admin()->create();
    $pending = User::factory()->pendingActivation()->create(['name' => 'Budi']);
    $active = User::factory()->create(['name' => 'Citra']);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['status' => 'pending']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $pending->id)
            ->where('users.data.0.account_status', 'pending'),
        );

    expect($pending->accountStatus()->label())->toBe('Menunggu aktivasi')
        ->and($active->accountStatus()->label())->toBe('Aktif')
        ->and(Hash::check('password', $active->password))->toBeTrue();
});
