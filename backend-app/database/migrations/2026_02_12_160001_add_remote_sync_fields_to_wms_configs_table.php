<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('wms_configs', function (Blueprint $table) {
            if (!Schema::hasColumn('wms_configs', 'app_code')) {
                $table->string('app_code', 100)->nullable()->after('api_key');
            }
            if (!Schema::hasColumn('wms_configs', 'inventory_summary_path')) {
                $table->string('inventory_summary_path', 255)
                    ->nullable()
                    ->after('app_code');
            }
            if (!Schema::hasColumn('wms_configs', 'manual_total_capacity')) {
                $table->decimal('manual_total_capacity', 12, 2)
                    ->nullable()
                    ->after('inventory_summary_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wms_configs', function (Blueprint $table) {
            if (Schema::hasColumn('wms_configs', 'manual_total_capacity')) {
                $table->dropColumn('manual_total_capacity');
            }
            if (Schema::hasColumn('wms_configs', 'inventory_summary_path')) {
                $table->dropColumn('inventory_summary_path');
            }
            if (Schema::hasColumn('wms_configs', 'app_code')) {
                $table->dropColumn('app_code');
            }
        });
    }
};
