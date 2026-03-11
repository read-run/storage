<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
    ];

    public function capacityRecords(): HasMany
    {
        return $this->hasMany(CapacityRecord::class);
    }

    public function wmsOverview(): HasOne
    {
        return $this->hasOne(WmsOverview::class);
    }

    public function tianmenFeishuSnapshots(): HasMany
    {
        return $this->hasMany(TianmenFeishuSnapshot::class);
    }

    public function wuhanFeishuSnapshots(): HasMany
    {
        return $this->hasMany(WuhanFeishuSnapshot::class);
    }

    public function huanggangFeishuSnapshots(): HasMany
    {
        return $this->hasMany(HuanggangFeishuSnapshot::class);
    }

    public function wuhanArrivalRecords(): HasMany
    {
        return $this->hasMany(WuhanArrivalRecord::class);
    }
}
