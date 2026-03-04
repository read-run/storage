<?php

namespace Database\Seeders;

use App\Models\CapacityRecord;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class CapacityRecordSeeder extends Seeder
{
    public function run(): void
    {
        $snapshotDate = now()->toDateString();
        $warehouses = Warehouse::query()->get()->keyBy('code');
        $products = Product::query()->get()->keyBy('code');

        $rows = [
            ['warehouse' => 'shenzhen', 'product' => 'SKU-1001', 'planQuantity' => 2380, 'actualQuantity' => 2460, 'planVolume' => 50.69, 'actualVolume' => 52.39],
            ['warehouse' => 'shenzhen', 'product' => 'SKU-2001', 'planQuantity' => 1120, 'actualQuantity' => 1080, 'planVolume' => 50.96, 'actualVolume' => 49.14],
            ['warehouse' => 'shenzhen', 'product' => 'SKU-4001', 'planQuantity' => 1980, 'actualQuantity' => 2050, 'planVolume' => 34.85, 'actualVolume' => 36.08],
            ['warehouse' => 'wuhan', 'product' => 'SKU-1001', 'planQuantity' => 2600, 'actualQuantity' => 2710, 'planVolume' => 55.38, 'actualVolume' => 57.72],
            ['warehouse' => 'wuhan', 'product' => 'SKU-1002', 'planQuantity' => 1800, 'actualQuantity' => 1730, 'planVolume' => 59.40, 'actualVolume' => 57.09],
            ['warehouse' => 'wuhan', 'product' => 'SKU-2001', 'planQuantity' => 950, 'actualQuantity' => 980, 'planVolume' => 43.23, 'actualVolume' => 44.59],
            ['warehouse' => 'wuhan', 'product' => 'SKU-3001', 'planQuantity' => 1460, 'actualQuantity' => 1510, 'planVolume' => 39.13, 'actualVolume' => 40.47],
            ['warehouse' => 'tianmen', 'product' => 'SKU-1001', 'planQuantity' => 1420, 'actualQuantity' => 1360, 'planVolume' => 30.25, 'actualVolume' => 28.97],
            ['warehouse' => 'tianmen', 'product' => 'SKU-4001', 'planQuantity' => 2120, 'actualQuantity' => 2240, 'planVolume' => 37.31, 'actualVolume' => 39.42],
            ['warehouse' => 'tianmen', 'product' => 'SKU-5001', 'planQuantity' => 1260, 'actualQuantity' => 1240, 'planVolume' => 36.79, 'actualVolume' => 36.21],
            ['warehouse' => 'huanggang', 'product' => 'SKU-2001', 'planQuantity' => 910, 'actualQuantity' => 925, 'planVolume' => 41.41, 'actualVolume' => 42.09],
            ['warehouse' => 'huanggang', 'product' => 'SKU-3001', 'planQuantity' => 1380, 'actualQuantity' => 1310, 'planVolume' => 36.98, 'actualVolume' => 35.11],
            ['warehouse' => 'huanggang', 'product' => 'SKU-5001', 'planQuantity' => 860, 'actualQuantity' => 900, 'planVolume' => 25.11, 'actualVolume' => 26.28],
        ];

        foreach ($rows as $row) {
            $warehouse = $warehouses->get($row['warehouse']);
            $product = $products->get($row['product']);

            if (!$warehouse || !$product) {
                continue;
            }

            $overReceive = round($row['actualVolume'] - $row['planVolume'], 2);

            CapacityRecord::query()->updateOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'snapshot_date' => $snapshotDate,
                ],
                [
                    'plan_quantity' => $row['planQuantity'],
                    'actual_quantity' => $row['actualQuantity'],
                    'plan_volume' => $row['planVolume'],
                    'actual_volume' => $row['actualVolume'],
                    'over_receive' => $overReceive,
                    'sync_source' => 'seed',
                ]
            );
        }
    }
}
