<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('huanggang_feishu_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->string('source_record_id', 120);
            $table->date('snapshot_date');
            $table->json('raw_fields')->nullable();
            $table->dateTime('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'source_record_id'], 'uniq_huanggang_snapshot_source');
            $table->index(['warehouse_id', 'snapshot_date'], 'idx_huanggang_snapshot_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('huanggang_feishu_snapshots');
    }
};
