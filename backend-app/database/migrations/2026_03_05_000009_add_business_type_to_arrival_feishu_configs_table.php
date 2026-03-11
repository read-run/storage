<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('arrival_feishu_configs')) {
            return;
        }

        if (!Schema::hasColumn('arrival_feishu_configs', 'business_type')) {
            Schema::table('arrival_feishu_configs', function (Blueprint $table): void {
                $table->string('business_type', 30)->default('return_plan')->after('warehouse_code');
                $table->index(['warehouse_code', 'business_type'], 'idx_arrival_feishu_warehouse_business');
            });
        }

        DB::table('arrival_feishu_configs')
            ->whereNull('business_type')
            ->update(['business_type' => 'return_plan']);

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS arrival_feishu_configs_warehouse_code_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS arrival_feishu_configs_warehouse_business_unique ON arrival_feishu_configs (warehouse_code, business_type)');
            return;
        }

        try {
            DB::statement('ALTER TABLE `arrival_feishu_configs` DROP INDEX `arrival_feishu_configs_warehouse_code_unique`');
        } catch (\Throwable) {
        }

        try {
            DB::statement('ALTER TABLE `arrival_feishu_configs` ADD UNIQUE INDEX `arrival_feishu_configs_warehouse_business_unique` (`warehouse_code`, `business_type`)');
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('arrival_feishu_configs')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS arrival_feishu_configs_warehouse_business_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS arrival_feishu_configs_warehouse_code_unique ON arrival_feishu_configs (warehouse_code)');
        } else {
            try {
                DB::statement('ALTER TABLE `arrival_feishu_configs` DROP INDEX `arrival_feishu_configs_warehouse_business_unique`');
            } catch (\Throwable) {
            }

            try {
                DB::statement('ALTER TABLE `arrival_feishu_configs` ADD UNIQUE INDEX `arrival_feishu_configs_warehouse_code_unique` (`warehouse_code`)');
            } catch (\Throwable) {
            }
        }

        if (Schema::hasColumn('arrival_feishu_configs', 'business_type')) {
            Schema::table('arrival_feishu_configs', function (Blueprint $table): void {
                $table->dropColumn('business_type');
            });
        }
    }
};
