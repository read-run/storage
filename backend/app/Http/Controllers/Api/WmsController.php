<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\WmsOverview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WmsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $warehouseCode = $request->query('warehouse_code');

        $query = WmsOverview::query()
            ->with('warehouse:id,code,name');

        if ($warehouseCode) {
            $warehouse = Warehouse::query()->where('code', $warehouseCode)->first();
            if (!$warehouse) {
                return response()->json([
                    'success' => false,
                    'message' => 'Warehouse not found.',
                ], 404);
            }
            $query->where('warehouse_id', $warehouse->id);
        }

        $rows = $query->get();

        $overviewByWarehouse = [];
        foreach ($rows as $row) {
            $code = $row->warehouse?->code;
            if (!$code) {
                continue;
            }

            $overviewByWarehouse[$code] = [
                'warehouseName' => $row->warehouse?->name ?? $code,
                'totalCapacity' => (float) $row->total_capacity,
                'inventoryVolume' => (float) $row->inventory_volume,
                'remainCapacity' => (float) $row->remain_capacity,
                'usageRate' => (float) $row->usage_rate,
                'totalLocationCount' => (int) $row->total_location_count,
                'emptyLocationCount' => (int) $row->empty_location_count,
                'replenishTaskCount' => (int) $row->replenish_task_count,
                'replenishPieces' => (int) $row->replenish_pieces,
                'replenishVolume' => (float) $row->replenish_volume,
                'transferTaskCount' => (int) $row->transfer_task_count,
                'usedVolume' => (float) $row->used_volume,
                'remainVolume' => (float) $row->remain_volume,
                'snapshotAt' => optional($row->snapshot_at)->toDateTimeString(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'overviewByWarehouse' => $overviewByWarehouse,
            ],
        ]);
    }
}
