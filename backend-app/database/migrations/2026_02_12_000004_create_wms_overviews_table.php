<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wms_overviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->decimal('total_capacity', 12, 2)->default(0);
            $table->decimal('inventory_volume', 12, 2)->default(0);
            $table->decimal('remain_capacity', 12, 2)->default(0);
            $table->decimal('usage_rate', 8, 2)->default(0);
            $table->unsignedInteger('total_location_count')->default(0);
            $table->unsignedInteger('empty_location_count')->default(0);
            $table->unsignedInteger('replenish_task_count')->default(0);
            $table->unsignedInteger('replenish_pieces')->default(0);
            $table->decimal('replenish_volume', 12, 2)->default(0);
            $table->unsignedInteger('transfer_task_count')->default(0);
            $table->decimal('used_volume', 12, 2)->default(0);
            $table->decimal('remain_volume', 12, 2)->default(0);
            $table->timestamp('snapshot_at')->nullable();
            $table->timestamps();

            $table->unique('warehouse_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wms_overviews');
    }
};
