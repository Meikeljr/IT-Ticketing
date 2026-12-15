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
        $admin = User::query()->firstOrCreate(
            ['email' => config('ticketing.admin.email')],
            [
                'name' => config('ticketing.admin.name'),
                'password' => config('ticketing.admin.password'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'password_set_at' => now(),
            ],
        );

        if (! $admin->isAdmin()) {
            $admin->update(['role' => UserRole::Admin]);
        }

        if ($admin->password_set_at === null) {
            $admin->forceFill(['password_set_at' => now()])->save();
        }
    }
}
