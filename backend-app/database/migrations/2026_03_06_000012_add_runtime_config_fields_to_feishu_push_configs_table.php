<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feishu_push_configs', function (Blueprint $table): void {
            $table->string('base_url', 255)->nullable()->after('message_type');
            $table->string('app_id', 255)->nullable()->after('base_url');
            $table->text('app_secret')->nullable()->after('app_id');
            $table->string('owner_email', 255)->nullable()->after('app_secret');
            $table->string('owner_mobile', 64)->nullable()->after('owner_email');
            $table->boolean('skip_ssl_verify')->default(false)->after('owner_mobile');
        });
    }

    public function down(): void
    {
        Schema::table('feishu_push_configs', function (Blueprint $table): void {
            $table->dropColumn([
                'base_url',
                'app_id',
                'app_secret',
                'owner_email',
                'owner_mobile',
                'skip_ssl_verify',
            ]);
        });
    }
};
