<?php

namespace App\Services;

use App\Models\HuanggangFeishuSnapshot;
use App\Models\TianmenFeishuSnapshot;
use App\Models\Warehouse;
use App\Models\WuhanFeishuSnapshot;

class CapacitySummaryDigestService
{
    private const TARGET_WAREHOUSES = [
        'wuhan' => ['warehouseName' => '武汉仓', 'title' => '武汉仓库容数据'],
        'huanggang' => ['warehouseName' => '黄冈仓', 'title' => '黄冈仓库容数据'],
        'tianmen' => ['warehouseName' => '天门仓', 'title' => '天门仓库容数据'],
    ];

    public function buildDigest(): array
    {
        $now = now('Asia/Shanghai');
        $expectedBusinessDate = $now->copy()->subDay()->toDateString();

        $warehouseNames = Warehouse::query()
            ->whereIn('code', array_keys(self::TARGET_WAREHOUSES))
            ->pluck('name', 'code')
            ->all();

        $warehouses = [
            $this->buildWuhanDigest($warehouseNames['wuhan'] ?? self::TARGET_WAREHOUSES['wuhan']['warehouseName'], $expectedBusinessDate),
            $this->buildHuanggangDigest($warehouseNames['huanggang'] ?? self::TARGET_WAREHOUSES['huanggang']['warehouseName'], $expectedBusinessDate),
            $this->buildTianmenDigest($warehouseNames['tianmen'] ?? self::TARGET_WAREHOUSES['tianmen']['warehouseName'], $expectedBusinessDate),
        ];

        $cards = array_map(fn (array $warehouse): array => $this->toSummaryCard($warehouse), $warehouses);
        $withData = array_values(array_filter($warehouses, static fn (array $item): bool => $item['hasData']));

        usort($withData, static function (array $left, array $right): int {
            return ($right['usageRate'] <=> $left['usageRate'])
                ?: strcmp((string) $left['warehouseCode'], (string) $right['warehouseCode']);
        });

        $highRisk = array_values(array_filter($warehouses, static fn (array $item): bool => $item['hasData'] && $item['usageRate'] >= 85));
        $abnormal = array_values(array_filter($warehouses, static fn (array $item): bool => !$item['hasData']));

        return [
            'generatedAt' => $now->toDateTimeString(),
            'expectedBusinessDate' => $expectedBusinessDate,
            'cards' => $cards,
            'warehouses' => $warehouses,
            'overall' => [
                'highestUsageWarehouse' => $withData[0] ?? null,
                'highRiskWarehouses' => $highRisk,
                'abnormalWarehouses' => $abnormal,
                'hasAnyData' => !empty($withData),
            ],
        ];
    }

    private function buildWuhanDigest(string $warehouseName, string $expectedBusinessDate): array
    {
        $warehouseId = Warehouse::query()->where('code', 'wuhan')->value('id');
        if (!$warehouseId) {
            return $this->emptyDigest('wuhan', $warehouseName, $expectedBusinessDate);
        }

        $rows = WuhanFeishuSnapshot::query()
            ->where('warehouse_id', $warehouseId)
            ->whereDate('snapshot_date', $expectedBusinessDate)
            ->get(['raw_fields']);

        if ($rows->isEmpty()) {
            return $this->emptyDigest('wuhan', $warehouseName, $expectedBusinessDate);
        }

        $total = 0.0;
        $used = 0.0;
        $hasTotal = false;
        $hasUsed = false;

        foreach ($rows as $row) {
            $fields = is_array($row->raw_fields) ? $row->raw_fields : [];
            $type = trim((string) ($fields['库容类型'] ?? $fields['类型'] ?? $fields['capacityType'] ?? ''));
            $value = $this->toSafeNumber($fields['方数'] ?? $fields['体积'] ?? $fields['volume'] ?? null);

            if ($this->isTotalCapacityType($type)) {
                $total += $value;
                $hasTotal = true;
            }

            if ($this->isUsedCapacityType($type)) {
                $used += $value;
                $hasUsed = true;
            }
        }

        if (!$hasTotal && !$hasUsed) {
            return $this->emptyDigest('wuhan', $warehouseName, $expectedBusinessDate);
        }

        return $this->buildDigestRow('wuhan', $warehouseName, $expectedBusinessDate, $total, $used);
    }

    private function buildHuanggangDigest(string $warehouseName, string $expectedBusinessDate): array
    {
        $warehouseId = Warehouse::query()->where('code', 'huanggang')->value('id');
        if (!$warehouseId) {
            return $this->emptyDigest('huanggang', $warehouseName, $expectedBusinessDate);
        }

        $row = HuanggangFeishuSnapshot::query()
            ->where('warehouse_id', $warehouseId)
            ->whereDate('snapshot_date', $expectedBusinessDate)
            ->orderByDesc('updated_at')
            ->first(['raw_fields']);

        if (!$row) {
            return $this->emptyDigest('huanggang', $warehouseName, $expectedBusinessDate);
        }

        $fields = is_array($row->raw_fields) ? $row->raw_fields : [];
        $flatRemain = $this->toSafeNumber($fields['昨日平库剩余库容'] ?? null);
        $highRemain = $this->toSafeNumber($fields['昨日立库剩余库容'] ?? null);
        $flatUsed = $this->toSafeNumber($fields['昨日平库已存货库容'] ?? null);
        $highUsed = $this->toSafeNumber($fields['昨日立库已存货库容'] ?? null);

        $used = $flatUsed + $highUsed;
        $total = $used + $flatRemain + $highRemain;

        return $this->buildDigestRow('huanggang', $warehouseName, $expectedBusinessDate, $total, $used);
    }

    private function buildTianmenDigest(string $warehouseName, string $expectedBusinessDate): array
    {
        $warehouseId = Warehouse::query()->where('code', 'tianmen')->value('id');
        if (!$warehouseId) {
            return $this->emptyDigest('tianmen', $warehouseName, $expectedBusinessDate);
        }

        $row = TianmenFeishuSnapshot::query()
            ->where('warehouse_id', $warehouseId)
            ->whereDate('snapshot_date', $expectedBusinessDate)
            ->orderByRaw('(stored_volume + remain_slot) DESC')
            ->orderByDesc('updated_at')
            ->first(['stored_volume', 'remain_slot']);

        if (!$row) {
            return $this->emptyDigest('tianmen', $warehouseName, $expectedBusinessDate);
        }

        $used = $this->toSafeNumber($row->stored_volume);
        $remain = $this->toSafeNumber($row->remain_slot);
        $total = $used + $remain;

        return $this->buildDigestRow('tianmen', $warehouseName, $expectedBusinessDate, $total, $used);
    }

    private function buildDigestRow(
        string $warehouseCode,
        string $warehouseName,
        string $sourceDate,
        float $total,
        float $used
    ): array {
        $total = max($total, $used, 0);
        $unused = max($total - $used, 0);
        $usageRate = $total > 0 ? round(($used / $total) * 100, 2) : 0.0;

        return [
            'warehouseCode' => $warehouseCode,
            'warehouseName' => $warehouseName,
            'title' => self::TARGET_WAREHOUSES[$warehouseCode]['title'] ?? $warehouseName,
            'totalCapacity' => round($total, 2),
            'usedCapacity' => round($used, 2),
            'unusedCapacity' => round($unused, 2),
            'usageRate' => $usageRate,
            'sourceDate' => $sourceDate,
            'hasData' => true,
            'isStale' => false,
            'empty' => false,
            'emptyMessage' => null,
            'attentionMessage' => null,
            'statusTags' => $this->buildStatusTags(true, $usageRate >= 85),
        ];
    }

    private function emptyDigest(string $warehouseCode, string $warehouseName, string $expectedBusinessDate): array
    {
        return [
            'warehouseCode' => $warehouseCode,
            'warehouseName' => $warehouseName,
            'title' => self::TARGET_WAREHOUSES[$warehouseCode]['title'] ?? $warehouseName,
            'totalCapacity' => 0.0,
            'usedCapacity' => 0.0,
            'unusedCapacity' => 0.0,
            'usageRate' => 0.0,
            'sourceDate' => null,
            'hasData' => false,
            'isStale' => false,
            'empty' => true,
            'emptyMessage' => '所选日期无有效数据，当前按 0 展示',
            'attentionMessage' => null,
            'statusTags' => $this->buildStatusTags(false, false),
            'expectedBusinessDate' => $expectedBusinessDate,
        ];
    }

    private function toSummaryCard(array $warehouse): array
    {
        return [
            'key' => $warehouse['warehouseCode'],
            'title' => $warehouse['title'],
            'sourceDate' => $warehouse['sourceDate'],
            'unusedCapacity' => $warehouse['unusedCapacity'],
            'usageRate' => $warehouse['usageRate'],
            'totalCapacity' => $warehouse['totalCapacity'],
            'usedCapacity' => $warehouse['usedCapacity'],
            'empty' => (bool) ($warehouse['empty'] ?? false),
            'emptyMessage' => $warehouse['emptyMessage'] ?? null,
            'attentionMessage' => $warehouse['attentionMessage'] ?? null,
        ];
    }

    private function buildStatusTags(bool $hasData, bool $isHighRisk): array
    {
        $tags = [];
        $tags[] = $hasData ? '正常' : '暂无数据';

        if ($hasData && $isHighRisk) {
            $tags[] = '高负载';
        }

        return $tags;
    }

    private function isTotalCapacityType(string $type): bool
    {
        $value = trim($type);

        return $value === '总库容' || strtolower($value) === 'total_capacity';
    }

    private function isUsedCapacityType(string $type): bool
    {
        $value = trim($type);

        return $value === '已使用库容' || strtolower($value) === 'used_capacity';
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

        $normalized = str_replace(',', '', trim((string) $value));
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
}
