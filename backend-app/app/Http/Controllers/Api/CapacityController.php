<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CapacityRecord;
use App\Models\HuanggangFeishuSnapshot;
use App\Models\TianmenFeishuSnapshot;
use App\Models\WuhanFeishuSnapshot;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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

        if ($warehouse->code === 'tianmen') {
            return $this->buildTianmenResponse($warehouse, $request);
        }

        if ($warehouse->code === 'wuhan') {
            return $this->buildWuhanResponse($warehouse, $request);
        }

        if ($warehouse->code === 'huanggang') {
            return $this->buildHuanggangResponse($warehouse, $request);
        }

        return $this->buildDefaultResponse($warehouse, $request);
    }

    private function buildDefaultResponse(Warehouse $warehouse, Request $request): JsonResponse
    {
        $snapshotDate = $this->normalizeSnapshotDate($request->query('snapshot_date'));
        $targetSnapshotDate = $snapshotDate ?: CapacityRecord::query()
            ->where('warehouse_id', $warehouse->id)
            ->max('snapshot_date');

        $records = CapacityRecord::query()
            ->with('product:id,code,department,box_quantity,box_volume')
            ->where('warehouse_id', $warehouse->id)
            ->when($targetSnapshotDate, function ($query) use ($targetSnapshotDate): void {
                $query->whereDate('snapshot_date', $targetSnapshotDate);
            })
            ->orderByDesc('actual_volume')
            ->get();

        $items = $records->map(function (CapacityRecord $record): array {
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
                'snapshotDate' => $targetSnapshotDate,
            ],
        ]);
    }

    private function buildTianmenResponse(Warehouse $warehouse, Request $request): JsonResponse
    {
        $yesterday = now('Asia/Shanghai')->subDay()->toDateString();
        $selectedDate = $this->normalizeSnapshotDate($request->query('snapshot_date')) ?: $yesterday;

        $availableDates = TianmenFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->selectRaw('DATE(snapshot_date) as snapshot_date')
            ->distinct()
            ->orderByDesc('snapshot_date')
            ->pluck('snapshot_date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->values()
            ->all();

        $selectedRow = TianmenFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->whereDate('snapshot_date', $selectedDate)
            ->orderByRaw('(stored_volume + remain_slot) DESC')
            ->orderByDesc('updated_at')
            ->first();

        $snapshotRows = TianmenFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->whereDate('snapshot_date', $selectedDate)
            ->orderByDesc('updated_at')
            ->get();

        $tianmenRows = $snapshotRows->map(static function (TianmenFeishuSnapshot $row): array {
            return [
                'sourceRecordId' => (string) $row->source_record_id,
                'snapshotDate' => optional($row->snapshot_date)->toDateString(),
                'fields' => is_array($row->raw_fields) ? $row->raw_fields : [],
            ];
        })->values()->all();

        $tianmenColumns = $this->resolveTianmenColumns($tianmenRows);

        $tianmenMetrics = $selectedRow ? [
            'remainSlot' => (float) $selectedRow->remain_slot,
            'storedVolume' => (float) $selectedRow->stored_volume,
        ] : null;

        $emptyStateMessage = null;
        if (!$tianmenMetrics) {
            $emptyStateMessage = $selectedDate === $yesterday
                ? '昨天无数据，请手动选择日期'
                : '所选日期无数据，请重新选择';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                ],
                'items' => [],
                'summary' => [
                    'totalPlanVolume' => 0,
                    'totalActualVolume' => 0,
                    'totalOverReceive' => 0,
                    'productCount' => 0,
                ],
                'snapshotDate' => $selectedDate,
                'availableDates' => $availableDates,
                'selectedDate' => $selectedDate,
                'tianmenMetrics' => $tianmenMetrics,
                'tianmenColumns' => $tianmenColumns,
                'tianmenRows' => $tianmenRows,
                'emptyStateMessage' => $emptyStateMessage,
            ],
        ]);
    }

    private function buildWuhanResponse(Warehouse $warehouse, Request $request): JsonResponse
    {
        $defaultDate = now('Asia/Shanghai')->subDay()->toDateString();
        $selectedDate = $this->normalizeSnapshotDate($request->query('snapshot_date')) ?: $defaultDate;

        $availableDates = WuhanFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->selectRaw('DATE(snapshot_date) as snapshot_date')
            ->distinct()
            ->orderByDesc('snapshot_date')
            ->pluck('snapshot_date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->values()
            ->all();

        $snapshotRows = WuhanFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->whereDate('snapshot_date', $selectedDate)
            ->orderByDesc('updated_at')
            ->get();

        $wuhanRows = $snapshotRows->map(static function (WuhanFeishuSnapshot $row): array {
            return [
                'sourceRecordId' => (string) $row->source_record_id,
                'snapshotDate' => optional($row->snapshot_date)->toDateString(),
                'fields' => is_array($row->raw_fields) ? $row->raw_fields : [],
            ];
        })->values()->all();

        $wuhanColumns = $this->resolveWuhanColumns($wuhanRows);

        $emptyStateMessage = null;
        if ($wuhanRows === []) {
            $emptyStateMessage = $selectedDate === $defaultDate
                ? '昨天无数据，请手动选择日期'
                : '所选日期无数据，请重新选择';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                ],
                'items' => [],
                'summary' => [
                    'totalPlanVolume' => 0,
                    'totalActualVolume' => 0,
                    'totalOverReceive' => 0,
                    'productCount' => 0,
                ],
                'snapshotDate' => $selectedDate,
                'availableDates' => $availableDates,
                'selectedDate' => $selectedDate,
                'wuhanColumns' => $wuhanColumns,
                'wuhanRows' => $wuhanRows,
                'emptyStateMessage' => $emptyStateMessage,
            ],
        ]);
    }

    private function resolveWuhanColumns(array $rows): array
    {
        $columns = [];
        $seen = [];

        foreach ($rows as $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            foreach (array_keys($fields) as $key) {
                if (!is_string($key) || trim($key) === '') {
                    continue;
                }
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $columns[] = $key;
            }
        }

        return $columns;
    }

    private function buildHuanggangResponse(Warehouse $warehouse, Request $request): JsonResponse
    {
        $defaultDate = now('Asia/Shanghai')->subDay()->toDateString();
        $selectedDate = $this->normalizeSnapshotDate($request->query('snapshot_date')) ?: $defaultDate;

        $availableDates = HuanggangFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->selectRaw('DATE(snapshot_date) as snapshot_date')
            ->distinct()
            ->orderByDesc('snapshot_date')
            ->pluck('snapshot_date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->values()
            ->all();

        $snapshotRows = HuanggangFeishuSnapshot::query()
            ->where('warehouse_id', $warehouse->id)
            ->whereDate('snapshot_date', $selectedDate)
            ->orderByDesc('updated_at')
            ->get();

        $huanggangRows = $snapshotRows->map(static function (HuanggangFeishuSnapshot $row): array {
            return [
                'sourceRecordId' => (string) $row->source_record_id,
                'snapshotDate' => optional($row->snapshot_date)->toDateString(),
                'fields' => is_array($row->raw_fields) ? $row->raw_fields : [],
            ];
        })->values()->all();

        $huanggangColumns = $this->resolveHuanggangColumns($huanggangRows);

        $emptyStateMessage = null;
        if ($huanggangRows === []) {
            $emptyStateMessage = $selectedDate === $defaultDate
                ? '昨天无数据，请手动选择日期'
                : '所选日期无数据，请重新选择';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                ],
                'items' => [],
                'summary' => [
                    'totalPlanVolume' => 0,
                    'totalActualVolume' => 0,
                    'totalOverReceive' => 0,
                    'productCount' => 0,
                ],
                'snapshotDate' => $selectedDate,
                'availableDates' => $availableDates,
                'selectedDate' => $selectedDate,
                'huanggangColumns' => $huanggangColumns,
                'huanggangRows' => $huanggangRows,
                'emptyStateMessage' => $emptyStateMessage,
            ],
        ]);
    }

    private function resolveHuanggangColumns(array $rows): array
    {
        $columns = [];
        $seen = [];

        foreach ($rows as $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            foreach (array_keys($fields) as $key) {
                if (!is_string($key) || trim($key) === '') {
                    continue;
                }
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $columns[] = $key;
            }
        }

        return $columns;
    }

    private function resolveTianmenColumns(array $rows): array
    {
        $columns = [];
        $seen = [];

        foreach ($rows as $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            foreach (array_keys($fields) as $key) {
                if (!is_string($key) || trim($key) === '') {
                    continue;
                }
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $columns[] = $key;
            }
        }

        return $columns;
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

    private function normalizeSnapshotDate($value): ?string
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
