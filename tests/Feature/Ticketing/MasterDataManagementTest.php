<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\ItPersonnel;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an admin can view and manage departments and locations', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.master-data.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/master-data/index'));

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), ['name' => 'Keuangan'])
        ->assertRedirect(route('admin.master-data.index'));

    $department = Department::query()->where('name', 'Keuangan')->sole();

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), ['name' => 'Keuangan'])
        ->assertSessionHasErrors('name');

    $this->actingAs($admin)
        ->patch(route('admin.departments.update', $department), ['name' => 'Keuangan & Pajak'])
        ->assertRedirect(route('admin.master-data.index'));

    expect($department->refresh()->name)->toBe('Keuangan & Pajak');

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $department))
        ->assertRedirect(route('admin.master-data.index'));

    expect(Department::query()->find($department->id))->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.locations.store'), [
            'name' => 'Gudang Timur',
            'description' => 'Area logistik',
        ])
        ->assertRedirect(route('admin.master-data.index'));

    $location = Location::query()->where('name', 'Gudang Timur')->sole();

    $this->actingAs($admin)
        ->patch(route('admin.locations.update', $location), [
            'name' => 'Gudang Utama',
            'description' => 'Area logistik lantai 1',
        ])
        ->assertRedirect(route('admin.master-data.index'));

    expect($location->refresh()->name)->toBe('Gudang Utama');

    $this->actingAs($admin)
        ->delete(route('admin.locations.destroy', $location))
        ->assertRedirect(route('admin.master-data.index'));

    expect(Location::query()->find($location->id))->toBeNull();
});

test('an admin can manage categories and deactivate used categories instead of deleting', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Perangkat Keras',
            'description' => 'PC, monitor, printer',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.master-data.index'));

    $category = Category::query()->where('name', 'Perangkat Keras')->sole();

    $ticket = Ticket::factory()->for($user, 'creator')->for($category)->create();
    expect($ticket->category_id)->toBe($category->id);

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect(route('admin.master-data.index'));

    expect(Category::query()->find($category->id))->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.categories.update', $category), [
            'name' => 'Perangkat Keras',
            'description' => 'Diarsipkan',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.master-data.index'));

    expect($category->refresh()->is_active)->toBeFalse();

    $this->actingAs($user)
        ->post(route('tickets.store'), [
            'category_id' => $category->id,
            'description' => 'Monitor tidak menyala.',
        ])
        ->assertSessionHasErrors('category_id');

    $unused = Category::factory()->create(['name' => 'Sementara']);

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $unused))
        ->assertRedirect(route('admin.master-data.index'));

    expect(Category::query()->find($unused->id))->toBeNull();
});

test('an admin can manage IT personnel without creating login accounts', function () {
    $admin = User::factory()->admin()->create();
    $initialUserCount = User::query()->count();

    $this->actingAs($admin)
        ->post(route('admin.it-personnel.store'), [
            'name' => 'Fajar Pratama',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.master-data.index'));

    $personnel = ItPersonnel::query()->where('name', 'Fajar Pratama')->sole();

    expect(User::query()->count())->toBe($initialUserCount);

    TicketAssignment::factory()->for($personnel, 'personnel')->create();

    $this->actingAs($admin)
        ->delete(route('admin.it-personnel.destroy', $personnel))
        ->assertRedirect(route('admin.master-data.index'));

    expect(ItPersonnel::query()->find($personnel->id))->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.it-personnel.update', $personnel), [
            'name' => 'Fajar P.',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.master-data.index'));

    expect($personnel->refresh()->name)->toBe('Fajar P.')
        ->and($personnel->is_active)->toBeFalse();

    $unused = ItPersonnel::factory()->create(['name' => 'Cadangan']);

    $this->actingAs($admin)
        ->delete(route('admin.it-personnel.destroy', $unused))
        ->assertRedirect(route('admin.master-data.index'));

    expect(ItPersonnel::query()->find($unused->id))->toBeNull();
});

test('non-admin users cannot access master data endpoints', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.master-data.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.departments.store'), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->post(route('admin.locations.store'), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->post(route('admin.categories.store'), ['name' => 'X'])->assertForbidden();
    $this->actingAs($user)->post(route('admin.it-personnel.store'), ['name' => 'X'])->assertForbidden();
});
