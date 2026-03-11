<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('arrival_feishu_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('warehouse_code', 50)->unique();
            $table->string('base_url', 255)->default('https://open.feishu.cn');
            $table->string('app_id', 100);
            $table->string('app_secret', 255);
            $table->string('app_token', 100)->nullable();
            $table->string('table_id', 100)->nullable();
            $table->string('view_id', 100)->nullable();
            $table->boolean('skip_ssl_verify')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_sync_at')->nullable();
            $table->timestamps();

            $table->index('warehouse_code', 'idx_arrival_feishu_warehouse_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrival_feishu_configs');
    }
};
