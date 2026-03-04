<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HuanggangFeishuSnapshot;
use App\Models\TianmenFeishuSnapshot;
use App\Models\Warehouse;
use App\Models\WuhanFeishuSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CapacityForecastController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $metric = (string) ($request->query('metric') ?: 'used_capacity');
        if ($metric !== 'used_capacity') {
            return response()->json([
                'success' => false,
                'message' => 'Only metric=used_capacity is supported.',
            ], 422);
        }

        $today = now('Asia/Shanghai')->toDateString();
        $defaultFrom = now('Asia/Shanghai')->subDays(30)->toDateString();
        $defaultTo = now('Asia/Shanghai')->addDays(60)->toDateString();

        $from = $this->normalizeDate($request->query('from')) ?: $defaultFrom;
        $to = $this->normalizeDate($request->query('to')) ?: $defaultTo;

        if ($from > $to) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid date range: from must be <= to.',
            ], 422);
        }

        $dates = $this->buildDateRange($from, $to);
        $futureStartDate = Carbon::parse($today)->addDay()->toDateString();
        $historyTo = min($to, $today);

        $warehouseIds = Warehouse::query()
            ->whereIn('code', ['wuhan', 'huanggang', 'tianmen'])
            ->pluck('id', 'code')
            ->all();

        $wuhanDaily = isset($warehouseIds['wuhan'])
            ? $this->queryWuhanUsedCapacityByDate((int) $warehouseIds['wuhan'], $from, $historyTo)
            : [];
        $huanggangDaily = isset($warehouseIds['huanggang'])
            ? $this->queryHuanggangUsedCapacityByDate((int) $warehouseIds['huanggang'], $from, $historyTo)
            : [];
        $tianmenDaily = isset($warehouseIds['tianmen'])
            ? $this->queryTianmenUsedCapacityByDate((int) $warehouseIds['tianmen'], $from, $historyTo)
            : [];

        $warehouses = [
            'wuhan' => [
                'name' => '武汉仓',
                'values' => $this->buildSeriesValues($dates, $today, $wuhanDaily),
            ],
            'huanggang' => [
                'name' => '黄冈仓',
                'values' => $this->buildSeriesValues($dates, $today, $huanggangDaily),
            ],
            'tianmen' => [
                'name' => '天门仓',
                'values' => $this->buildSeriesValues($dates, $today, $tianmenDaily),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'metric' => $metric,
                'from' => $from,
                'to' => $to,
                'today' => $today,
                'futureStartDate' => $futureStartDate,
                'dates' => $dates,
                'warehouses' => $warehouses,
            ],
        ]);
    }

    private function queryWuhanUsedCapacityByDate(int $warehouseId, string $from, string $to): array
    {
        if ($from > $to) {
            return [];
        }

        $rows = WuhanFeishuSnapshot::query()
            ->where('warehouse_id', $warehouseId)
            ->whereDate('snapshot_date', '>=', $from)
            ->whereDate('snapshot_date', '<=', $to)
            ->get(['snapshot_date', 'raw_fields']);

        $daily = [];
        foreach ($rows as $row) {
            $date = optional($row->snapshot_date)->toDateString();
            if (!$date) {
                continue;
            }

            $fields = is_array($row->raw_fields) ? $row->raw_fields : [];
            $type = trim((string) ($fields['库容类型'] ?? ''));
            if ($type !== '已使用库容') {
                continue;
            }

            $value = $this->toSafeNumber($fields['方数'] ?? null);
            $daily[$date] = ($daily[$date] ?? 0.0) + $value;
        }

        return $daily;
    }

    private function queryHuanggangUsedCapacityByDate(int $warehouseId, string $from, string $to): array
    {
        if ($from > $to) {
            return [];
        }

        $rows = HuanggangFeishuSnapshot::query()
            ->where('warehouse_id', $warehouseId)
            ->whereDate('snapshot_date', '>=', $from)
            ->whereDate('snapshot_date', '<=', $to)
            ->orderByDesc('snapshot_date')
            ->orderByDesc('updated_at')
            ->get(['snapshot_date', 'raw_fields', 'updated_at']);

        $daily = [];
        foreach ($rows as $row) {
            $date = optional($row->snapshot_date)->toDateString();
            if (!$date || array_key_exists($date, $daily)) {
                continue;
            }

            $fields = is_array($row->raw_fields) ? $row->raw_fields : [];
            $flatUsed = $this->toSafeNumber($fields['昨日平库已存货库容'] ?? null);
            $highUsed = $this->toSafeNumber($fields['昨日立库已存货库容'] ?? null);
            $daily[$date] = $flatUsed + $highUsed;
        }

        return $daily;
    }

    private function queryTianmenUsedCapacityByDate(int $warehouseId, string $from, string $to): array
    {
        if ($from > $to) {
            return [];
        }

        $rows = TianmenFeishuSnapshot::query()
            ->where('warehouse_id', $warehouseId)
            ->whereDate('snapshot_date', '>=', $from)
            ->whereDate('snapshot_date', '<=', $to)
            ->orderByDesc('snapshot_date')
            ->orderByDesc('updated_at')
            ->get(['snapshot_date', 'stored_volume', 'updated_at']);

        $daily = [];
        foreach ($rows as $row) {
            $date = optional($row->snapshot_date)->toDateString();
            if (!$date || array_key_exists($date, $daily)) {
                continue;
            }

            $daily[$date] = $this->toSafeNumber($row->stored_volume);
        }

        return $daily;
    }

    private function buildSeriesValues(array $dates, string $today, array $daily): array
    {
        $values = [];
        foreach ($dates as $date) {
            if ($date > $today) {
                $values[] = null;
                continue;
            }

            $value = array_key_exists($date, $daily) ? (float) $daily[$date] : null;
            $values[] = $value === null ? null : round($value, 2);
        }

        return $values;
    }

    private function buildDateRange(string $from, string $to): array
    {
        $dates = [];
        $cursor = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();

        while ($cursor->lte($end)) {
            $dates[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $dates;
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

    private function toSafeNumber($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_array($value)) {
            if ($value === []) {
                return 0.0;
            }
            return $this->toSafeNumber($value[0]);
        }

        if (is_object($value)) {
            if (isset($value->value)) {
                return $this->toSafeNumber($value->value);
            }
            if (isset($value->text)) {
                return $this->toSafeNumber($value->text);
            }
            return 0.0;
        }

        if (is_string($value)) {
            $normalized = str_replace(',', '', trim($value));
            if ($normalized === '') {
                return 0.0;
            }
            if (is_numeric($normalized)) {
                return (float) $normalized;
            }
            $cleaned = preg_replace('/[^\d\.\-]/', '', $normalized);
            if ($cleaned === '' || $cleaned === '-' || $cleaned === '.' || $cleaned === '-.') {
                return 0.0;
            }
            return is_numeric($cleaned) ? (float) $cleaned : 0.0;
        }

        return is_numeric($value) ? (float) $value : 0.0;
    }
}

