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
            'ABDUR ROHMAN',
            'ARDI PERMANA PUTRA',
            'MUHAMMAD NANDAARJUNA FADHILLAH',
        ];

        foreach ($personnel as $name) {
            ItPersonnel::firstOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }
    }
}
