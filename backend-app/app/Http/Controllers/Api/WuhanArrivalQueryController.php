<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\WuhanArrivalRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class WuhanArrivalQueryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'query_type' => 'required|string|in:plan,actual',
            'warehouse_code' => 'nullable|string|in:wuhan,huanggang,tianmen',
            'snapshot_date' => 'nullable|string|max:20',
            'product_keyword' => 'nullable|string|max:120',
            'department_keyword' => 'nullable|string|max:120',
            'quantity_min' => 'nullable|numeric',
            'quantity_max' => 'nullable|numeric',
            'volume_min' => 'nullable|numeric',
            'volume_max' => 'nullable|numeric',
            'page' => 'nullable|integer|min:1',
            'page_size' => 'nullable|integer|min:1|max:100',
        ]);

        $queryType = (string) $payload['query_type'];
        $warehouseCode = (string) ($payload['warehouse_code'] ?? 'wuhan');
        $page = (int) ($payload['page'] ?? 1);
        $pageSize = (int) ($payload['page_size'] ?? 20);

        $warehouse = Warehouse::query()->where('code', $warehouseCode)->first();
        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => sprintf('Warehouse %s not found.', $warehouseCode),
            ], 404);
        }

        $availableDates = WuhanArrivalRecord::query()
            ->where('warehouse_id', $warehouse->id)
            ->selectRaw('DATE(snapshot_date) as snapshot_date')
            ->distinct()
            ->orderByDesc('snapshot_date')
            ->pluck('snapshot_date')
            ->map(fn ($value): string => Carbon::parse($value)->toDateString())
            ->values()
            ->all();

        $selectedDate = $this->normalizeDate($payload['snapshot_date'] ?? null);
        if (!$selectedDate && $queryType === 'actual') {
            $selectedDate = $availableDates[0] ?? null;
        }

        if ($queryType === 'actual' && !$selectedDate) {
            return response()->json([
                'success' => true,
                'data' => [
                    'queryType' => $queryType,
                    'availableDates' => [],
                    'selectedDate' => null,
                    'list' => [],
                    'pagination' => [
                        'total' => 0,
                        'page' => $page,
                        'pageSize' => $pageSize,
                    ],
                ],
            ]);
        }

        $quantityColumn = $queryType === 'actual' ? 'actual_quantity' : 'plan_quantity';
        $volumeColumn = $queryType === 'actual' ? 'actual_volume' : 'plan_volume';

        $query = WuhanArrivalRecord::query()->where('warehouse_id', $warehouse->id);
        if ($selectedDate) {
            $query->whereDate('snapshot_date', $selectedDate);
        }

        $productKeyword = trim((string) ($payload['product_keyword'] ?? ''));
        if ($productKeyword !== '') {
            $query->where('product_code', 'like', '%' . $productKeyword . '%');
        }

        $departmentKeyword = trim((string) ($payload['department_keyword'] ?? ''));
        if ($departmentKeyword !== '') {
            $query->where('department', 'like', '%' . $departmentKeyword . '%');
        }

        if ($queryType === 'actual') {
            $query->where(function ($builder): void {
                $builder->where('actual_quantity', '>', 0)
                    ->orWhere('actual_volume', '>', 0);
            });
        }

        if (array_key_exists('quantity_min', $payload) && $payload['quantity_min'] !== null && $payload['quantity_min'] !== '') {
            $query->where($quantityColumn, '>=', (float) $payload['quantity_min']);
        }
        if (array_key_exists('quantity_max', $payload) && $payload['quantity_max'] !== null && $payload['quantity_max'] !== '') {
            $query->where($quantityColumn, '<=', (float) $payload['quantity_max']);
        }
        if (array_key_exists('volume_min', $payload) && $payload['volume_min'] !== null && $payload['volume_min'] !== '') {
            $query->where($volumeColumn, '>=', (float) $payload['volume_min']);
        }
        if (array_key_exists('volume_max', $payload) && $payload['volume_max'] !== null && $payload['volume_max'] !== '') {
            $query->where($volumeColumn, '<=', (float) $payload['volume_max']);
        }

        $total = (clone $query)->count();
        $offset = ($page - 1) * $pageSize;

        $records = $query
            ->orderByDesc('snapshot_date')
            ->orderByDesc($quantityColumn)
            ->orderByDesc($volumeColumn)
            ->orderByDesc('id')
            ->offset($offset)
            ->limit($pageSize)
            ->get();

        $list = $records->map(function (WuhanArrivalRecord $record) use ($queryType): array {
            $quantity = $queryType === 'actual'
                ? (float) $record->actual_quantity
                : (float) $record->plan_quantity;
            $volume = $queryType === 'actual'
                ? (float) $record->actual_volume
                : (float) $record->plan_volume;

            return [
                'id' => $record->id,
                'sourceRecordId' => (string) $record->source_record_id,
                'snapshotDate' => optional($record->snapshot_date)->toDateString(),
                'productCode' => (string) $record->product_code,
                'department' => (string) $record->department,
                'planQuantity' => (float) $record->plan_quantity,
                'planVolume' => (float) $record->plan_volume,
                'actualQuantity' => (float) $record->actual_quantity,
                'actualVolume' => (float) $record->actual_volume,
                'quantity' => $quantity,
                'volume' => $volume,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'queryType' => $queryType,
                'warehouseCode' => $warehouseCode,
                'availableDates' => $availableDates,
                'selectedDate' => $selectedDate,
                'list' => $list,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'pageSize' => $pageSize,
                ],
            ],
        ]);
    }

    private function normalizeDate($value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
