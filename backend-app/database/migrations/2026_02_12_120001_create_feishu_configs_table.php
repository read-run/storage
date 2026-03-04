<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('feishu_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('base_url', 255)->default('https://open.feishu.cn');
            $table->string('app_id', 100);
            $table->string('app_secret', 255);
            $table->string('app_token', 100);
            $table->string('table_id', 100);
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feishu_configs');
    }
};
