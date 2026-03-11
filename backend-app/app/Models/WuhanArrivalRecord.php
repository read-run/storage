<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WuhanArrivalRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'source_record_id',
        'snapshot_date',
        'product_code',
        'department',
        'plan_quantity',
        'plan_volume',
        'actual_quantity',
        'actual_volume',
        'raw_fields',
        'synced_at',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'plan_quantity' => 'decimal:2',
        'plan_volume' => 'decimal:2',
        'actual_quantity' => 'decimal:2',
        'actual_volume' => 'decimal:2',
        'raw_fields' => 'array',
        'synced_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
