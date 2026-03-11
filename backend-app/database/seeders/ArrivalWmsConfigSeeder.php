<?php

namespace Database\Seeders;

use App\Models\ArrivalWmsConfig;
use Illuminate\Database\Seeder;

class ArrivalWmsConfigSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = ['wuhan', 'huanggang', 'tianmen', 'shenzhen'];

        foreach ($warehouses as $warehouseCode) {
            ArrivalWmsConfig::query()->updateOrCreate(
                ['warehouse_code' => $warehouseCode],
                [
                    'name' => $this->buildName($warehouseCode),
                    'warehouse_code' => $warehouseCode,
                    'base_url' => 'https://wms.example.com',
                    'api_key' => "placeholder_arrival_key_{$warehouseCode}",
                    'app_code' => "{$warehouseCode}_arrival_wms_app",
                    'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                    'manual_total_capacity' => null,
                    'skip_ssl_verify' => false,
                    'description' => '请填写真实连接参数',
                    'is_active' => true,
                ]
            );
        }
    }

    private function buildName(string $warehouseCode): string
    {
        $label = match ($warehouseCode) {
            'wuhan' => '武汉仓',
            'huanggang' => '黄冈仓',
            'tianmen' => '天门仓',
            'shenzhen' => '深圳仓',
            default => $warehouseCode,
        };

        return $label . '到货情况-WMS';
    }
}
