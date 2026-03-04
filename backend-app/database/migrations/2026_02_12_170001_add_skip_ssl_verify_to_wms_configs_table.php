<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('wms_configs', 'skip_ssl_verify')) {
            return;
        }

        Schema::table('wms_configs', function (Blueprint $table) {
            $table->boolean('skip_ssl_verify')->default(false)->after('manual_total_capacity');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('wms_configs', 'skip_ssl_verify')) {
            return;
        }

        Schema::table('wms_configs', function (Blueprint $table) {
            $table->dropColumn('skip_ssl_verify');
        });
    }
};
