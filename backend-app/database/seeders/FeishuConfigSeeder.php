<?php

namespace Database\Seeders;

use App\Models\FeishuConfig;
use Illuminate\Database\Seeder;

class FeishuConfigSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'warehouse_code' => 'wuhan',
                'name' => '武汉仓-飞书',
                'base_url' => 'https://open.feishu.cn',
                'app_id' => 'placeholder_wuhan',
                'app_secret' => 'placeholder_secret_wuhan',
                'app_token' => 'placeholder_token_wuhan',
                'table_id' => 'placeholder_table_wuhan',
                'view_id' => null,
                'skip_ssl_verify' => false,
                'is_active' => true,
            ],
            [
                'warehouse_code' => 'huanggang',
                'name' => '黄冈仓-飞书',
                'base_url' => 'https://open.feishu.cn',
                'app_id' => 'placeholder_huanggang',
                'app_secret' => 'placeholder_secret_huanggang',
                'app_token' => 'placeholder_token_huanggang',
                'table_id' => 'placeholder_table_huanggang',
                'view_id' => null,
                'skip_ssl_verify' => false,
                'is_active' => true,
            ],
            [
                'warehouse_code' => 'tianmen',
                'name' => '天门仓-飞书',
                'base_url' => 'https://open.feishu.cn',
                'app_id' => 'placeholder_tianmen',
                'app_secret' => 'placeholder_secret_tianmen',
                'app_token' => 'placeholder_token_tianmen',
                'table_id' => 'placeholder_table_tianmen',
                'view_id' => null,
                'skip_ssl_verify' => false,
                'is_active' => true,
            ],
            [
                'warehouse_code' => 'shenzhen',
                'name' => '深圳仓-飞书',
                'base_url' => 'https://open.feishu.cn',
                'app_id' => 'placeholder_shenzhen',
                'app_secret' => 'placeholder_secret_shenzhen',
                'app_token' => 'placeholder_token_shenzhen',
                'table_id' => 'placeholder_table_shenzhen',
                'view_id' => null,
                'skip_ssl_verify' => false,
                'is_active' => true,
            ],
        ];

        foreach ($rows as $row) {
            FeishuConfig::query()->updateOrCreate(
                ['warehouse_code' => $row['warehouse_code']],
                $row
            );
        }
    }
}
