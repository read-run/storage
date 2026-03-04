<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use App\Models\WmsOverview;
use Illuminate\Database\Seeder;

class WmsOverviewSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = Warehouse::query()->get()->keyBy('code');

        $rows = [
            [
                'warehouse' => 'shenzhen',
                'total_capacity' => 56280.00,
                'inventory_volume' => 43120.00,
                'remain_capacity' => 13160.00,
                'usage_rate' => 76.62,
                'total_location_count' => 43800,
                'empty_location_count' => 6120,
                'replenish_task_count' => 57,
                'replenish_pieces' => 7920,
                'replenish_volume' => 9.40,
                'transfer_task_count' => 208,
                'used_volume' => 42230.00,
                'remain_volume' => 5270.00,
            ],
            [
                'warehouse' => 'wuhan',
                'total_capacity' => 65142.80,
                'inventory_volume' => 52677.36,
                'remain_capacity' => 12465.44,
                'usage_rate' => 80.86,
                'total_location_count' => 52288,
                'empty_location_count' => 5249,
                'replenish_task_count' => 79,
                'replenish_pieces' => 11590,
                'replenish_volume' => 11.00,
                'transfer_task_count' => 382,
                'used_volume' => 51936.00,
                'remain_volume' => 4947.00,
            ],
            [
                'warehouse' => 'tianmen',
                'total_capacity' => 28900.00,
                'inventory_volume' => 20680.00,
                'remain_capacity' => 8220.00,
                'usage_rate' => 71.56,
                'total_location_count' => 21200,
                'empty_location_count' => 3270,
                'replenish_task_count' => 36,
                'replenish_pieces' => 4830,
                'replenish_volume' => 7.80,
                'transfer_task_count' => 124,
                'used_volume' => 20130.00,
                'remain_volume' => 4470.00,
            ],
            [
                'warehouse' => 'huanggang',
                'total_capacity' => 24500.00,
                'inventory_volume' => 17150.00,
                'remain_capacity' => 7350.00,
                'usage_rate' => 70.00,
                'total_location_count' => 18500,
                'empty_location_count' => 2990,
                'replenish_task_count' => 22,
                'replenish_pieces' => 3010,
                'replenish_volume' => 5.10,
                'transfer_task_count' => 98,
                'used_volume' => 16680.00,
                'remain_volume' => 3820.00,
            ],
        ];

        foreach ($rows as $row) {
            $warehouse = $warehouses->get($row['warehouse']);
            if (!$warehouse) {
                continue;
            }

            WmsOverview::query()->updateOrCreate(
                ['warehouse_id' => $warehouse->id],
                [
                    'warehouse_id' => $warehouse->id,
                    'total_capacity' => $row['total_capacity'],
                    'inventory_volume' => $row['inventory_volume'],
                    'remain_capacity' => $row['remain_capacity'],
                    'usage_rate' => $row['usage_rate'],
                    'total_location_count' => $row['total_location_count'],
                    'empty_location_count' => $row['empty_location_count'],
                    'replenish_task_count' => $row['replenish_task_count'],
                    'replenish_pieces' => $row['replenish_pieces'],
                    'replenish_volume' => $row['replenish_volume'],
                    'transfer_task_count' => $row['transfer_task_count'],
                    'used_volume' => $row['used_volume'],
                    'remain_volume' => $row['remain_volume'],
                    'snapshot_at' => now(),
                ]
            );
        }
    }
}
