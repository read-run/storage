<?php

namespace Database\Seeders;

use App\Models\WmsConfig;
use Illuminate\Database\Seeder;

class WmsConfigSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'warehouse_code' => 'wuhan',
                'name' => '武汉仓-WMS',
                'base_url' => 'https://wms.example.com',
                'api_key' => 'placeholder_key_wuhan',
                'app_code' => 'wuhan_wms_app',
                'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                'manual_total_capacity' => null,
                'skip_ssl_verify' => false,
                'description' => '请填写真实连接参数',
                'is_active' => true,
            ],
            [
                'warehouse_code' => 'huanggang',
                'name' => '黄冈仓-WMS',
                'base_url' => 'https://wms.example.com',
                'api_key' => 'placeholder_key_huanggang',
                'app_code' => 'huanggang_wms_app',
                'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                'manual_total_capacity' => null,
                'skip_ssl_verify' => false,
                'description' => '请填写真实连接参数',
                'is_active' => true,
            ],
            [
                'warehouse_code' => 'tianmen',
                'name' => '天门仓-WMS',
                'base_url' => 'https://wms.example.com',
                'api_key' => 'placeholder_key_tianmen',
                'app_code' => 'tianmen_wms_app',
                'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                'manual_total_capacity' => null,
                'skip_ssl_verify' => false,
                'description' => '请填写真实连接参数',
                'is_active' => true,
            ],
            [
                'warehouse_code' => 'shenzhen',
                'name' => '深圳仓-WMS',
                'base_url' => 'https://wms.example.com',
                'api_key' => 'placeholder_key_shenzhen',
                'app_code' => 'shenzhen_wms_app',
                'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                'manual_total_capacity' => null,
                'skip_ssl_verify' => false,
                'description' => '请填写真实连接参数',
                'is_active' => true,
            ],
        ];

        foreach ($rows as $row) {
            WmsConfig::query()->updateOrCreate(
                ['warehouse_code' => $row['warehouse_code']],
                $row
            );
        }
    }
}
