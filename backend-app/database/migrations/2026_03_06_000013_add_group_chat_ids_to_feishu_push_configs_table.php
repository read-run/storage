<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feishu_push_configs', function (Blueprint $table): void {
            $table->json('group_chat_ids')->nullable()->after('skip_ssl_verify');
        });
    }

    public function down(): void
    {
        Schema::table('feishu_push_configs', function (Blueprint $table): void {
            $table->dropColumn('group_chat_ids');
        });
    }
};
