<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArrivalFeishuConfig extends Model
{
    use HasFactory;

    protected $table = 'arrival_feishu_configs';

    protected $fillable = [
        'name',
        'warehouse_code',
        'business_type',
        'base_url',
        'app_id',
        'app_secret',
        'app_token',
        'table_id',
        'view_id',
        'is_active',
        'skip_ssl_verify',
        'last_sync_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'skip_ssl_verify' => 'boolean',
        'last_sync_at' => 'datetime',
    ];
}
