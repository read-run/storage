<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('capacity_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('plan_quantity', 12, 2)->default(0);
            $table->decimal('actual_quantity', 12, 2)->default(0);
            $table->decimal('plan_volume', 12, 2)->default(0);
            $table->decimal('actual_volume', 12, 2)->default(0);
            $table->decimal('over_receive', 12, 2)->default(0);
            $table->string('sync_source', 30)->default('seed');
            $table->date('snapshot_date');
            $table->timestamps();

            $table->unique(['warehouse_id', 'product_id', 'snapshot_date'], 'uq_capacity_snapshot');
            $table->index(['warehouse_id', 'snapshot_date'], 'idx_capacity_warehouse_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacity_records');
    }
};
