<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('wms_configs', 'warehouse_code')) {
            return;
        }

        Schema::table('wms_configs', function (Blueprint $table) {
            $table->string('warehouse_code', 50)->nullable()->after('name');
            $table->index('warehouse_code');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('wms_configs', 'warehouse_code')) {
            return;
        }

        Schema::table('wms_configs', function (Blueprint $table) {
            $table->dropIndex(['warehouse_code']);
            $table->dropColumn('warehouse_code');
        });
    }
};
