<?php

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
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
            ->where('users.data.1.name', 'Eko'),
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

test('an admin can create, update, deactivate, and reactivate user accounts', function () {
    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create(['name' => 'Operasional']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Rina Sari',
            'email' => 'rina@company.test',
            'password' => 'secret-password-123',
            'department_id' => $department->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'rina@company.test')->sole();

    expect($created->role)->toBe(UserRole::User)
        ->and($created->department_id)->toBe($department->id)
        ->and($created->is_active)->toBeTrue()
        ->and(Hash::check('secret-password-123', $created->password))->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $created), [
            'name' => 'Rina Wijaya',
            'email' => 'rina@company.test',
            'password' => '',
            'department_id' => $department->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users.index'));

    $created->refresh();

    expect($created->name)->toBe('Rina Wijaya')
        ->and($created->department_id)->toBe($department->id)
        ->and(Hash::check('secret-password-123', $created->password))->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $created))
        ->assertRedirect(route('admin.users.index'));

    expect($created->refresh()->is_active)->toBeFalse();

    $this->actingAs($created)
        ->get(route('dashboard'))
        ->assertForbidden();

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
            'password' => 'secret-password-123',
            'is_active' => true,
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

    expect($admin->refresh()->is_active)->toBeTrue();

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.users.store'), [])->assertForbidden();
    $this->actingAs($user)->patch(route('admin.users.update', $user), [])->assertForbidden();
    $this->actingAs($user)->patch(route('admin.users.toggle-active', $user))->assertForbidden();
});
