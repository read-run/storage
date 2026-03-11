<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            WarehouseSeeder::class,
            ProductSeeder::class,
            CapacityRecordSeeder::class,
            WmsOverviewSeeder::class,
            FeishuConfigSeeder::class,
            ArrivalFeishuConfigSeeder::class,
            WmsConfigSeeder::class,
            ArrivalWmsConfigSeeder::class,
        ]);
    }
}
