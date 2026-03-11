<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wuhan_arrival_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->string('source_record_id', 120);
            $table->date('snapshot_date');
            $table->string('product_code', 120)->default('');
            $table->string('department', 120)->default('');
            $table->decimal('plan_quantity', 16, 2)->default(0);
            $table->decimal('plan_volume', 16, 2)->default(0);
            $table->decimal('actual_quantity', 16, 2)->default(0);
            $table->decimal('actual_volume', 16, 2)->default(0);
            $table->json('raw_fields')->nullable();
            $table->dateTime('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'source_record_id'], 'uniq_wuhan_arrival_source');
            $table->index(['warehouse_id', 'snapshot_date'], 'idx_wuhan_arrival_snapshot');
            $table->index('product_code', 'idx_wuhan_arrival_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wuhan_arrival_records');
    }
};
