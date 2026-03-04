<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmsOverview extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'total_capacity',
        'inventory_volume',
        'remain_capacity',
        'usage_rate',
        'total_location_count',
        'empty_location_count',
        'replenish_task_count',
        'replenish_pieces',
        'replenish_volume',
        'transfer_task_count',
        'used_volume',
        'remain_volume',
        'snapshot_at',
    ];

    protected $casts = [
        'total_capacity' => 'decimal:2',
        'inventory_volume' => 'decimal:2',
        'remain_capacity' => 'decimal:2',
        'usage_rate' => 'decimal:2',
        'replenish_volume' => 'decimal:2',
        'used_volume' => 'decimal:2',
        'remain_volume' => 'decimal:2',
        'snapshot_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
