<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'SKU-1001', 'department' => 'Food', 'box_quantity' => 24, 'box_volume' => 0.021300],
            ['code' => 'SKU-1002', 'department' => 'Food', 'box_quantity' => 12, 'box_volume' => 0.033000],
            ['code' => 'SKU-2001', 'department' => 'Beverage', 'box_quantity' => 6, 'box_volume' => 0.045500],
            ['code' => 'SKU-3001', 'department' => 'Household', 'box_quantity' => 20, 'box_volume' => 0.026800],
            ['code' => 'SKU-4001', 'department' => 'PersonalCare', 'box_quantity' => 30, 'box_volume' => 0.017600],
            ['code' => 'SKU-5001', 'department' => 'Frozen', 'box_quantity' => 16, 'box_volume' => 0.029200],
        ];

        foreach ($rows as $row) {
            Product::query()->updateOrCreate(
                ['code' => $row['code']],
                $row
            );
        }
    }
}
