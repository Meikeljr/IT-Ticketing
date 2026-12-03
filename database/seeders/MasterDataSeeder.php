<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed the initial master data.
     */
    public function run(): void
    {
        $departments = [
            'Keuangan',
            'Sumber Daya Manusia',
            'Operasional',
            'Pemasaran',
            'Umum',
        ];

        foreach ($departments as $name) {
            Department::updateOrCreate(['name' => $name]);
        }

        $locations = [
            'Kantor Pusat - Lantai 1',
            'Kantor Pusat - Lantai 2',
            'Gudang',
            'Cabang',
        ];

        foreach ($locations as $name) {
            Location::updateOrCreate(['name' => $name]);
        }

        $categories = [
            'Jaringan dan Internet',
            'Perangkat Komputer',
            'Aplikasi dan Software',
            'Email dan Akun',
            'Printer dan Periferal',
        ];

        foreach ($categories as $name) {
            Category::updateOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }
    }
}
