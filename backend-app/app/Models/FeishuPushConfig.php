<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeishuPushConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'scene',
        'is_enabled',
        'push_time',
        'timezone',
        'message_format',
        'message_scope',
        'message_type',
        'base_url',
        'app_id',
        'app_secret',
        'owner_email',
        'owner_mobile',
        'skip_ssl_verify',
        'group_chat_ids',
        'resolved_open_id',
        'resolved_from',
        'last_resolved_at',
        'last_resolve_status',
        'last_resolve_message',
        'last_push_at',
        'last_push_status',
        'last_push_trigger',
        'last_push_message',
        'last_pushed_business_date',
        'last_image_path',
        'last_image_rendered_at',
        'last_image_upload_status',
        'last_image_upload_message',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'skip_ssl_verify' => 'boolean',
        'group_chat_ids' => 'array',
        'last_resolved_at' => 'datetime',
        'last_push_at' => 'datetime',
        'last_pushed_business_date' => 'date',
        'last_image_rendered_at' => 'datetime',
    ];
}
