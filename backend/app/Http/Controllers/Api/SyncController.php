<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function syncFeishu(Request $request): JsonResponse
    {
        $warehouseCode = $request->input('warehouse_code');
        $warehouse = $warehouseCode
            ? Warehouse::query()->where('code', $warehouseCode)->first()
            : Warehouse::query()->orderBy('id')->first();

        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => 'Warehouse not found.',
            ], 404);
        }

        $capacityController = app(CapacityController::class);
        $response = $capacityController->index(
            Request::create('/api/capacity-records', 'GET', [
                'warehouse_code' => $warehouse->code,
            ])
        );

        $payload = $response->getData(true);
        if (!($payload['success'] ?? false)) {
            return response()->json($payload, 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Feishu sync placeholder completed.',
            'data' => $payload['data'],
            'syncTime' => now()->toDateTimeString(),
        ]);
    }

    public function syncWms(): JsonResponse
    {
        $wmsController = app(WmsController::class);
        $response = $wmsController->index(new Request());
        $payload = $response->getData(true);

        if (!($payload['success'] ?? false)) {
            return response()->json($payload, 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'WMS sync placeholder completed.',
            'data' => $payload['data'],
            'syncTime' => now()->toDateTimeString(),
        ]);
    }
}
