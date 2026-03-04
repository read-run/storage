<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CapacityRecord;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CapacityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $warehouse = $this->resolveWarehouse($request);

        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => 'Warehouse not found.',
            ], 404);
        }

        $records = CapacityRecord::query()
            ->with('product:id,code,department,box_quantity,box_volume')
            ->where('warehouse_id', $warehouse->id)
            ->orderByDesc('actual_volume')
            ->get();

        $items = $records->map(function (CapacityRecord $record) {
            return [
                'id' => $record->id,
                'productCode' => $record->product?->code ?? '',
                'department' => $record->product?->department ?? '',
                'planQuantity' => (float) $record->plan_quantity,
                'actualQuantity' => (float) $record->actual_quantity,
                'planVolume' => (float) $record->plan_volume,
                'actualVolume' => (float) $record->actual_volume,
                'overReceive' => (float) $record->over_receive,
                'boxQuantity' => (float) ($record->product?->box_quantity ?? 0),
                'boxVolume' => (float) ($record->product?->box_volume ?? 0),
                'snapshotDate' => optional($record->snapshot_date)->toDateString(),
                'syncSource' => $record->sync_source,
            ];
        });

        $summary = [
            'totalPlanVolume' => round($records->sum('plan_volume'), 2),
            'totalActualVolume' => round($records->sum('actual_volume'), 2),
            'totalOverReceive' => round($records->sum('over_receive'), 2),
            'productCount' => $records->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                ],
                'items' => $items,
                'summary' => $summary,
            ],
        ]);
    }

    private function resolveWarehouse(Request $request): ?Warehouse
    {
        $warehouseId = $request->query('warehouse_id');
        $warehouseCode = $request->query('warehouse_code');

        if ($warehouseId) {
            return Warehouse::query()->find($warehouseId);
        }

        if ($warehouseCode) {
            return Warehouse::query()->where('code', $warehouseCode)->first();
        }

        return Warehouse::query()->orderBy('id')->first();
    }
}
