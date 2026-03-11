<?php

namespace Database\Seeders;

use App\Models\ArrivalFeishuConfig;
use Illuminate\Database\Seeder;

class ArrivalFeishuConfigSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = ['wuhan', 'huanggang', 'tianmen', 'shenzhen'];
        $businessTypes = ['return_plan', 'arrival_status'];

        foreach ($warehouses as $warehouseCode) {
            foreach ($businessTypes as $businessType) {
                ArrivalFeishuConfig::query()->updateOrCreate(
                    [
                        'warehouse_code' => $warehouseCode,
                        'business_type' => $businessType,
                    ],
                    [
                        'name' => $this->buildName($warehouseCode, $businessType),
                        'warehouse_code' => $warehouseCode,
                        'business_type' => $businessType,
                        'base_url' => 'https://open.feishu.cn',
                        'app_id' => "placeholder_{$businessType}_{$warehouseCode}",
                        'app_secret' => "placeholder_{$businessType}_secret_{$warehouseCode}",
                        'app_token' => "placeholder_{$businessType}_token_{$warehouseCode}",
                        'table_id' => "placeholder_{$businessType}_table_{$warehouseCode}",
                        'view_id' => null,
                        'skip_ssl_verify' => false,
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    private function buildName(string $warehouseCode, string $businessType): string
    {
        $label = match ($warehouseCode) {
            'wuhan' => '武汉仓',
            'huanggang' => '黄冈仓',
            'tianmen' => '天门仓',
            'shenzhen' => '深圳仓',
            default => $warehouseCode,
        };
        $suffix = $businessType === 'arrival_status' ? '到货情况-飞书' : '回货计划-飞书';

        return $label . $suffix;
    }
}
