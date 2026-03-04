<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'wuhan', 'name' => 'Wuhan Warehouse'],
            ['code' => 'tianmen', 'name' => 'Tianmen Warehouse'],
            ['code' => 'huanggang', 'name' => 'Huanggang Warehouse'],
        ];

        foreach ($rows as $row) {
            Warehouse::query()->updateOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name']]
            );
        }
    }
}
