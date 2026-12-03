<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the single shared admin account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => config('ticketing.admin.email')],
            [
                'name' => config('ticketing.admin.name'),
                'password' => config('ticketing.admin.password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ],
        );
    }
}
