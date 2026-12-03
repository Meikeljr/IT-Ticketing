<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItPersonnel;
use App\Models\Location;
use App\Models\User;

test('the database seeder creates one shared admin and three it personnel', function () {
    $this->seed();

    expect(User::where('role', UserRole::Admin)->count())->toBe(1)
        ->and(User::where('role', UserRole::User)->count())->toBe(0)
        ->and(ItPersonnel::count())->toBe(3)
        ->and(ItPersonnel::where('is_active', true)->count())->toBe(3);
});

test('the database seeder creates initial master data', function () {
    $this->seed();

    expect(Department::count())->toBeGreaterThan(0)
        ->and(Location::count())->toBeGreaterThan(0)
        ->and(Category::count())->toBeGreaterThan(0)
        ->and(Category::where('is_active', true)->count())->toBe(Category::count());
});

test('it personnel records are not login accounts', function () {
    $this->seed();

    $personnelNames = ItPersonnel::pluck('name');

    expect(User::whereIn('name', $personnelNames)->count())->toBe(0);
});
