<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TianmenFeishuSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'source_record_id',
        'snapshot_date',
        'stored_volume',
        'remain_slot',
        'raw_fields',
        'synced_at',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'stored_volume' => 'decimal:2',
        'remain_slot' => 'decimal:2',
        'raw_fields' => 'array',
        'synced_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}

