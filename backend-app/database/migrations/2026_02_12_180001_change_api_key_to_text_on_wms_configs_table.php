<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('wms_configs', 'api_key')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `wms_configs` MODIFY `api_key` TEXT NULL');
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE wms_configs ALTER COLUMN api_key TYPE TEXT');
            return;
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('wms_configs', 'api_key')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `wms_configs` MODIFY `api_key` VARCHAR(255) NULL');
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE wms_configs ALTER COLUMN api_key TYPE VARCHAR(255)');
            return;
        }
    }
};
