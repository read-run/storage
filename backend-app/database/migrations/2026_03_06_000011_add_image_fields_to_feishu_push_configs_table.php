<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feishu_push_configs', function (Blueprint $table): void {
            $table->string('message_type', 20)->default('image')->after('message_scope');
            $table->string('last_image_path', 500)->nullable()->after('last_pushed_business_date');
            $table->timestamp('last_image_rendered_at')->nullable()->after('last_image_path');
            $table->string('last_image_upload_status', 20)->nullable()->after('last_image_rendered_at');
            $table->text('last_image_upload_message')->nullable()->after('last_image_upload_status');
        });
    }

    public function down(): void
    {
        Schema::table('feishu_push_configs', function (Blueprint $table): void {
            $table->dropColumn([
                'message_type',
                'last_image_path',
                'last_image_rendered_at',
                'last_image_upload_status',
                'last_image_upload_message',
            ]);
        });
    }
};
