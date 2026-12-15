<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItPersonnel;
use App\Models\Location;
use App\Models\User;

test('the database seeder creates one shared admin and three it personnel', function () {
    $this->seed();

    $admin = User::where('role', UserRole::Admin)->sole();

    expect(User::where('role', UserRole::Admin)->count())->toBe(1)
        ->and(User::where('role', UserRole::User)->count())->toBe(0)
        ->and($admin->hasActivatedAccount())->toBeTrue()
        ->and($admin->canLogin())->toBeTrue()
        ->and(ItPersonnel::count())->toBe(3)
        ->and(ItPersonnel::where('is_active', true)->count())->toBe(3);
});

test('the database seeder creates initial master data', function () {
    $this->seed();

    expect(Department::count())->toBeGreaterThan(0)
        ->and(Location::count())->toBe(0)
        ->and(Category::count())->toBeGreaterThan(0)
        ->and(Category::where('is_active', true)->count())->toBe(Category::count());
});

test('the database seeder creates the final master data lists', function () {
    $this->seed();

    expect(Department::orderBy('name')->pluck('name')->all())->toBe([
        'Business Support',
        'Finance & Accounting',
        'HSE',
        'Logistik',
        'Production',
        'Technical',
    ])->and(Category::orderBy('name')->pluck('name')->all())->toBe([
        'Aplikasi',
        'Email',
        'Hardware',
        'Network',
        'Software',
        'User Error',
    ])->and(Category::where('sla_resolution_hours', 2)->count())->toBe(6)
        ->and(ItPersonnel::orderBy('name')->pluck('name')->all())->toBe([
            'ABDUR ROHMAN',
            'ARDI PERMANA PUTRA',
            'MUHAMMAD NANDAARJUNA FADHILLAH',
        ]);
});

test('it personnel records are not login accounts', function () {
    $this->seed();

    $personnelNames = ItPersonnel::pluck('name');

    expect(User::whereIn('name', $personnelNames)->count())->toBe(0);
});

test('reseeding does not overwrite customized category sla or active flags', function () {
    $this->seed();

    $category = Category::query()->where('name', 'Network')->sole();
    $category->update([
        'sla_resolution_hours' => 5,
        'is_active' => false,
    ]);

    $personnel = ItPersonnel::query()->where('name', 'ABDUR ROHMAN')->sole();
    $personnel->update(['is_active' => false]);

    $this->seed();

    expect($category->refresh()->sla_resolution_hours)->toBe(5)
        ->and($category->refresh()->is_active)->toBeFalse()
        ->and($personnel->refresh()->is_active)->toBeFalse();
});
