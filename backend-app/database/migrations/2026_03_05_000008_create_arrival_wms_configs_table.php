<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('arrival_wms_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('warehouse_code', 50)->unique();
            $table->string('base_url', 255);
            $table->text('api_key')->nullable();
            $table->string('app_code', 100)->nullable();
            $table->string('inventory_summary_path', 255)->nullable();
            $table->decimal('manual_total_capacity', 12, 2)->nullable();
            $table->boolean('skip_ssl_verify')->default(false);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_sync_at')->nullable();
            $table->timestamps();

            $table->index('warehouse_code', 'idx_arrival_wms_warehouse_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrival_wms_configs');
    }
};
