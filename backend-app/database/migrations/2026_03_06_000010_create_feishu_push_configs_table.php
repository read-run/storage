<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feishu_push_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('scene', 100)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->string('push_time', 5)->default('08:30');
            $table->string('timezone', 64)->default('Asia/Shanghai');
            $table->string('message_format', 50)->default('interactive_card');
            $table->string('message_scope', 50)->default('warehouse_summary');
            $table->string('resolved_open_id', 255)->nullable();
            $table->string('resolved_from', 20)->nullable();
            $table->timestamp('last_resolved_at')->nullable();
            $table->string('last_resolve_status', 20)->nullable();
            $table->text('last_resolve_message')->nullable();
            $table->timestamp('last_push_at')->nullable();
            $table->string('last_push_status', 20)->nullable();
            $table->string('last_push_trigger', 20)->nullable();
            $table->text('last_push_message')->nullable();
            $table->date('last_pushed_business_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feishu_push_configs');
    }
};
