<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HuanggangFeishuSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'source_record_id',
        'snapshot_date',
        'raw_fields',
        'synced_at',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'raw_fields' => 'array',
        'synced_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
