<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapacityRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'product_id',
        'plan_quantity',
        'actual_quantity',
        'plan_volume',
        'actual_volume',
        'over_receive',
        'sync_source',
        'snapshot_date',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'plan_quantity' => 'decimal:2',
        'actual_quantity' => 'decimal:2',
        'plan_volume' => 'decimal:2',
        'actual_volume' => 'decimal:2',
        'over_receive' => 'decimal:2',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
