<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArrivalWmsConfig extends Model
{
    use HasFactory;

    protected $table = 'arrival_wms_configs';

    protected $fillable = [
        'name',
        'warehouse_code',
        'base_url',
        'api_key',
        'app_code',
        'inventory_summary_path',
        'manual_total_capacity',
        'skip_ssl_verify',
        'description',
        'is_active',
        'last_sync_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'skip_ssl_verify' => 'boolean',
        'manual_total_capacity' => 'decimal:2',
        'last_sync_at' => 'datetime',
    ];
}
