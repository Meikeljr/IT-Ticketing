<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed the initial master data.
     */
    public function run(): void
    {
        $departments = [
            'Production',
            'Finance & Accounting',
            'Technical',
            'HSE',
            'Business Support',
            'Logistik',
        ];

        foreach ($departments as $name) {
            Department::firstOrCreate(['name' => $name]);
        }

        $categories = [
            'Network',
            'Hardware',
            'Software',
            'Aplikasi',
            'Email',
            'User Error',
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate(
                ['name' => $name],
                [
                    'is_active' => true,
                    'sla_resolution_hours' => 2,
                ],
            );
        }
    }
}
