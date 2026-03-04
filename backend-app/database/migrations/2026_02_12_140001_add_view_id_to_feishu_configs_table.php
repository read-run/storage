<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('feishu_configs', function (Blueprint $table) {
            $table->string('view_id', 100)->nullable()->after('table_id');
        });
    }

    public function down(): void
    {
        Schema::table('feishu_configs', function (Blueprint $table) {
            $table->dropColumn('view_id');
        });
    }
};
