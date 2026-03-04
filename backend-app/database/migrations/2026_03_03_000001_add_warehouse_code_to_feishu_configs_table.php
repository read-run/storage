<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('feishu_configs', 'warehouse_code')) {
            Schema::table('feishu_configs', function (Blueprint $table) {
                $table->string('warehouse_code', 50)->nullable()->after('name');
                $table->index('warehouse_code');
            });
        }

        if (Schema::hasColumn('feishu_configs', 'warehouse_code')) {
            DB::table('feishu_configs')
                ->whereNull('warehouse_code')
                ->orWhere('warehouse_code', '')
                ->update(['warehouse_code' => 'wuhan']);
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('feishu_configs', 'warehouse_code')) {
            return;
        }

        Schema::table('feishu_configs', function (Blueprint $table) {
            $table->dropIndex(['warehouse_code']);
            $table->dropColumn('warehouse_code');
        });
    }
};
