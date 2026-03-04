<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wms_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('base_url', 255);
            $table->string('api_key', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wms_configs');
    }
};
