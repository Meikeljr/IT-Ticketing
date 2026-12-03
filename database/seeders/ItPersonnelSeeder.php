<?php

namespace Database\Seeders;

use App\Models\ItPersonnel;
use Illuminate\Database\Seeder;

class ItPersonnelSeeder extends Seeder
{
    /**
     * Seed the three IT personnel records.
     *
     * These are personnel records, not login accounts.
     */
    public function run(): void
    {
        $personnel = [
            'Budi Santoso',
            'Siti Rahmawati',
            'Agus Pratama',
        ];

        foreach ($personnel as $name) {
            ItPersonnel::updateOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }
    }
}
