<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('feishu_configs')) {
            DB::table('feishu_configs')->delete();
            $this->rebuildUniqueWarehouseIndex('feishu_configs');
        }

        if (Schema::hasTable('wms_configs')) {
            DB::table('wms_configs')->delete();
            $this->rebuildUniqueWarehouseIndex('wms_configs');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('feishu_configs')) {
            $this->rebuildNormalWarehouseIndex('feishu_configs');
        }

        if (Schema::hasTable('wms_configs')) {
            $this->rebuildNormalWarehouseIndex('wms_configs');
        }
    }

    private function rebuildUniqueWarehouseIndex(string $table): void
    {
        if (!Schema::hasColumn($table, 'warehouse_code')) {
            return;
        }

        $uniqueName = "{$table}_warehouse_code_unique";
        $normalName = "{$table}_warehouse_code_index";
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement("DROP INDEX IF EXISTS {$uniqueName}");
            DB::statement("DROP INDEX IF EXISTS {$normalName}");
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS {$uniqueName} ON {$table} (warehouse_code)");
            return;
        }

        try {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$uniqueName}`");
        } catch (\Throwable) {
        }

        try {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$normalName}`");
        } catch (\Throwable) {
        }

        DB::statement("ALTER TABLE `{$table}` ADD UNIQUE INDEX `{$uniqueName}` (`warehouse_code`)");
    }

    private function rebuildNormalWarehouseIndex(string $table): void
    {
        if (!Schema::hasColumn($table, 'warehouse_code')) {
            return;
        }

        $uniqueName = "{$table}_warehouse_code_unique";
        $normalName = "{$table}_warehouse_code_index";
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement("DROP INDEX IF EXISTS {$uniqueName}");
            DB::statement("CREATE INDEX IF NOT EXISTS {$normalName} ON {$table} (warehouse_code)");
            return;
        }

        try {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$uniqueName}`");
        } catch (\Throwable) {
        }

        try {
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$normalName}` (`warehouse_code`)");
        } catch (\Throwable) {
        }
    }
};
