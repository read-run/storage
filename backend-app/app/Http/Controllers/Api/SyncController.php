<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArrivalFeishuConfig;
use App\Models\CapacityRecord;
use App\Models\FeishuConfig;
use App\Models\HuanggangFeishuSnapshot;
use App\Models\Product;
use App\Models\TianmenFeishuSnapshot;
use App\Models\WuhanArrivalRecord;
use App\Models\WuhanFeishuSnapshot;
use App\Models\Warehouse;
use App\Models\WmsConfig;
use App\Models\WmsOverview;
use App\Services\FeishuSyncService;
use App\Services\WuhanArrivalSyncService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class SyncController extends Controller
{
    public function __construct(
        private readonly FeishuSyncService $feishuSyncService,
        private readonly WuhanArrivalSyncService $wuhanArrivalSyncService
    ) {
    }

    public function syncFeishu(Request $request): JsonResponse
    {
        return $this->syncFeishuV2($request);
    }

    public function syncFeishuArrival(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'arrival_feishu_config_id' => 'nullable|integer|min:1',
            'warehouse_code' => 'nullable|string|in:wuhan,huanggang,tianmen',
            'sync_scope' => 'nullable|string|in:current,all',
        ]);

        $scope = (string) ($payload['sync_scope'] ?? 'current');
        $targetWarehouseCodes = $scope === 'all'
            ? ['wuhan', 'huanggang', 'tianmen']
            : [trim((string) ($payload['warehouse_code'] ?? 'wuhan')) ?: 'wuhan'];

        $perWarehouse = [];
        $failedWarehouses = [];

        foreach ($targetWarehouseCodes as $warehouseCode) {
            $warehouse = Warehouse::query()->where('code', $warehouseCode)->first();
            if (!$warehouse) {
                $failedWarehouses[] = [
                    'warehouseCode' => $warehouseCode,
                    'reasonCode' => 'WAREHOUSE_NOT_FOUND',
                    'reason' => sprintf('Warehouse %s not found.', $warehouseCode),
                ];
                continue;
            }

            $explicitConfigId = $scope === 'current' && isset($payload['arrival_feishu_config_id'])
                ? (int) $payload['arrival_feishu_config_id']
                : null;
            $resolvedConfig = $this->resolveArrivalFeishuSyncConfig($request, $warehouseCode, $explicitConfigId);
            $arrivalConfig = $resolvedConfig['config'];
            if (!$arrivalConfig) {
                $failedWarehouses[] = [
                    'warehouseCode' => $warehouseCode,
                    'reasonCode' => $resolvedConfig['reasonCode'] ?? 'CONFIG_NOT_FOUND',
                    'reason' => $resolvedConfig['reason']
                        ?? sprintf('No active return-plan Feishu config found for %s.', $warehouseCode),
                ];
                continue;
            }
            $configSourceWarehouse = (string) ($resolvedConfig['sourceWarehouseCode'] ?? $warehouseCode);

            $missingFields = $this->getArrivalSyncMissingFields($arrivalConfig);
            if ($missingFields !== []) {
                $failedWarehouses[] = [
                    'warehouseCode' => $warehouseCode,
                    'reasonCode' => $configSourceWarehouse === SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE
                        && $warehouseCode !== SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE
                        ? 'CONFIG_INHERITED_BUT_MASTER_INVALID'
                        : 'CONFIG_INCOMPLETE',
                    'reason' => 'Arrival Feishu config is incomplete.',
                    'missingFields' => $missingFields,
                ];
                continue;
            }

            if ($this->looksLikePlaceholderArrivalConfig($arrivalConfig)) {
                $failedWarehouses[] = [
                    'warehouseCode' => $warehouseCode,
                    'reasonCode' => $configSourceWarehouse === SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE
                        && $warehouseCode !== SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE
                        ? 'CONFIG_INHERITED_BUT_MASTER_INVALID'
                        : 'CONFIG_PLACEHOLDER',
                    'reason' => 'Arrival Feishu config still uses placeholder values.',
                ];
                continue;
            }

            try {
                $syncPayload = $this->wuhanArrivalSyncService->sync($arrivalConfig, $warehouseCode);
                $persistMeta = $this->persistWuhanArrivalRecords($warehouse, $syncPayload['rows'] ?? []);
                $arrivalConfig->update(['last_sync_at' => now()]);
            } catch (Throwable $e) {
                $failedWarehouses[] = [
                    'warehouseCode' => $warehouseCode,
                    'reasonCode' => 'FEISHU_FETCH_FAILED',
                    'reason' => 'Arrival Feishu sync failed: ' . $e->getMessage(),
                ];
                continue;
            }

            $perWarehouse[$warehouseCode] = [
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                ],
                'configUsed' => [
                    'id' => $arrivalConfig->id,
                    'name' => $arrivalConfig->name,
                    'sourceWarehouseCode' => $configSourceWarehouse,
                ],
                'configSourceWarehouse' => $configSourceWarehouse,
                'totalRecords' => (int) ($syncPayload['totalRecords'] ?? 0),
                'acceptedRecords' => (int) ($syncPayload['acceptedRecords'] ?? 0),
                'skippedRecords' => (int) ($syncPayload['skippedRecords'] ?? 0),
                'ingestedRowCount' => (int) ($persistMeta['ingestedRowCount'] ?? 0),
                'ingestedDateCount' => (int) ($persistMeta['ingestedDateCount'] ?? 0),
                'defaultDate' => (string) ($persistMeta['defaultDate'] ?? now('Asia/Shanghai')->subDay()->toDateString()),
                'hasDefaultDateData' => (bool) ($persistMeta['hasDefaultDateData'] ?? false),
            ];
        }

        if ($perWarehouse === []) {
            return response()->json([
                'success' => false,
                'message' => 'Arrival Feishu sync failed for all target warehouses.',
                'meta' => [
                    'perWarehouse' => [],
                    'failedWarehouses' => $failedWarehouses,
                ],
                'syncTime' => now()->toDateTimeString(),
            ], 422);
        }

        $firstWarehouse = array_key_first($perWarehouse);
        $firstResult = $firstWarehouse ? $perWarehouse[$firstWarehouse] : null;

        return response()->json([
            'success' => true,
            'message' => $failedWarehouses === []
                ? 'Arrival Feishu sync success.'
                : 'Arrival Feishu sync partially succeeded.',
            'data' => [
                'warehouse' => $firstResult['warehouse'] ?? null,
            ],
            'meta' => [
                // Backward compatibility for existing single-warehouse callers.
                'arrivalFeishuConfig' => $firstResult['configUsed'] ?? null,
                'totalRecords' => $firstResult['totalRecords'] ?? 0,
                'acceptedRecords' => $firstResult['acceptedRecords'] ?? 0,
                'skippedRecords' => $firstResult['skippedRecords'] ?? 0,
                'ingestedRowCount' => $firstResult['ingestedRowCount'] ?? 0,
                'ingestedDateCount' => $firstResult['ingestedDateCount'] ?? 0,
                'defaultDate' => $firstResult['defaultDate'] ?? now('Asia/Shanghai')->subDay()->toDateString(),
                'hasDefaultDateData' => $firstResult['hasDefaultDateData'] ?? false,

                'perWarehouse' => $perWarehouse,
                'failedWarehouses' => $failedWarehouses,
            ],
            'syncTime' => now()->toDateTimeString(),
        ]);
    }

    public function syncWms(Request $request): JsonResponse
    {
        $wmsConfig = $this->resolveWmsConfig($request);
        if (!$wmsConfig) {
            return response()->json([
                'success' => false,
                'message' => 'No active WMS config found. Please configure one first.',
            ], 422);
        }

        $missingFields = $this->getWmsSyncMissingFields($wmsConfig);
        if ($missingFields !== []) {
            return response()->json([
                'success' => false,
                'message' => 'WMS config is incomplete. Missing fields: ' . implode(', ', $missingFields),
            ], 422);
        }

        try {
            $this->syncRemoteInventorySummary($wmsConfig);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'WMS sync failed: ' . $e->getMessage(),
            ], 422);
        }

        $wmsConfig->update(['last_sync_at' => now()]);

        $wmsController = app(WmsController::class);
        $response = $wmsController->index(new Request());
        $payload = $response->getData(true);

        if (!($payload['success'] ?? false)) {
            return response()->json($payload, 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'WMS sync success.',
            'data' => $payload['data'],
            'meta' => [
                'wmsConfig' => [
                    'id' => $wmsConfig->id,
                    'name' => $wmsConfig->name,
                ],
            ],
            'syncTime' => now()->toDateTimeString(),
        ]);
    }

    private function syncFeishuV2(Request $request): JsonResponse
    {
        $feishuConfig = $this->resolveFeishuConfig($request);
        if (!$feishuConfig) {
            return response()->json([
                'success' => false,
                'message' => 'No active Feishu config found. Please configure one first.',
            ], 422);
        }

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

        $payload = [
            'items' => [],
            'summary' => [],
            'totalRecords' => 0,
            'mappingMode' => 'sku_detail',
            'mappingMeta' => [
                'selectedDate' => null,
                'targetDate' => null,
                'dateRule' => null,
                'fieldHits' => [],
                'dateFallback' => false,
                'tMinusOneMissing' => false,
            ],
        ];
        $persisted = [
            'items' => [],
            'summary' => [],
            'recordCount' => 0,
            'skippedCount' => 0,
        ];
        $snapshotMeta = [
            'ingestedRowCount' => 0,
            'ingestedDateCount' => 0,
            'defaultDate' => now('Asia/Shanghai')->subDay()->toDateString(),
            'hasDefaultDateData' => false,
        ];

        try {
            $payload = $this->feishuSyncService->sync($feishuConfig, $warehouse->code);

            if ($warehouse->code === 'tianmen') {
                $snapshotMeta = $this->persistTianmenFeishuSnapshots(
                    $warehouse,
                    $payload['tianmenRows'] ?? []
                );
            } elseif ($warehouse->code === 'wuhan') {
                $snapshotMeta = $this->persistWuhanFeishuSnapshots(
                    $warehouse,
                    $payload['wuhanRows'] ?? []
                );
            } elseif ($warehouse->code === 'huanggang') {
                $snapshotMeta = $this->persistHuanggangFeishuSnapshots(
                    $warehouse,
                    $payload['huanggangRows'] ?? []
                );
            }

            $snapshotDateOverride = $this->resolveFeishuSnapshotDateOverride($warehouse, $payload);
            $persisted = $this->persistFeishuCapacitySnapshot($warehouse, $payload['items'] ?? [], $snapshotDateOverride);

            $allowSnapshotOnly = in_array($warehouse->code, ['tianmen', 'wuhan', 'huanggang'], true)
                && ($snapshotMeta['ingestedRowCount'] ?? 0) > 0;

            if (($persisted['recordCount'] ?? 0) <= 0 && !$allowSnapshotOnly) {
                return response()->json([
                    'success' => false,
                    'message' => '飞书同步失败：当前表缺少可落库字段，请检查飞书表结构后重试。',
                ], 422);
            }

            $feishuConfig->update(['last_sync_at' => now()]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Feishu sync failed: ' . $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Feishu sync success.',
            'data' => [
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                ],
                'items' => $persisted['items'],
                'summary' => $persisted['summary'],
            ],
            'meta' => [
                'feishuConfig' => [
                    'id' => $feishuConfig->id,
                    'name' => $feishuConfig->name,
                ],
                'totalRecords' => $payload['totalRecords'] ?? count($payload['items'] ?? []),
                'acceptedRecords' => $persisted['recordCount'] ?? 0,
                'skippedRecords' => $persisted['skippedCount'] ?? 0,
                'mappingMode' => $payload['mappingMode'] ?? 'sku_detail',
                'mappingMeta' => $payload['mappingMeta'] ?? [
                    'selectedDate' => null,
                    'targetDate' => null,
                    'dateRule' => null,
                    'fieldHits' => [],
                    'dateFallback' => false,
                    'tMinusOneMissing' => false,
                ],
                'ingestedRowCount' => $snapshotMeta['ingestedRowCount'] ?? 0,
                'ingestedDateCount' => $snapshotMeta['ingestedDateCount'] ?? 0,
                'defaultDate' => $snapshotMeta['defaultDate'] ?? now('Asia/Shanghai')->subDay()->toDateString(),
                'hasDefaultDateData' => (bool) ($snapshotMeta['hasDefaultDateData'] ?? false),
            ],
            'syncTime' => now()->toDateTimeString(),
        ]);
    }

    private function resolveFeishuConfig(Request $request): ?FeishuConfig
    {
        $configId = $request->input('feishu_config_id');
        if ($configId) {
            return FeishuConfig::query()->find($configId);
        }

        $warehouseCode = $request->input('warehouse_code');
        if ($warehouseCode) {
            return FeishuConfig::query()
                ->where('warehouse_code', $warehouseCode)
                ->where('is_active', true)
                ->first()
                ?? FeishuConfig::query()
                    ->where('warehouse_code', $warehouseCode)
                    ->orderBy('id')
                    ->first();
        }

        return FeishuConfig::query()->where('is_active', true)->orderBy('id')->first()
            ?? FeishuConfig::query()->orderBy('id')->first();
    }

    private function resolveArrivalFeishuSyncConfig(Request $request, string $warehouseCode = 'wuhan', ?int $explicitConfigId = null): array
    {
        $configId = $explicitConfigId ?: $request->input('arrival_feishu_config_id');
        if ($configId && $warehouseCode === SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE) {
            $matched = ArrivalFeishuConfig::query()->find($configId);
            if (
                $matched
                && $matched->warehouse_code === $warehouseCode
                && ($matched->business_type ?? SyncConfigController::ARRIVAL_TYPE_RETURN_PLAN) === SyncConfigController::ARRIVAL_TYPE_RETURN_PLAN
            ) {
                return [
                    'config' => $matched,
                    'sourceWarehouseCode' => $warehouseCode,
                    'reasonCode' => null,
                    'reason' => null,
                ];
            }
        }

        if (
            in_array($warehouseCode, SyncConfigController::RETURN_PLAN_INHERITED_WAREHOUSES, true)
        ) {
            $masterConfig = $this->findReturnPlanConfigByWarehouse(SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE);
            if (!$masterConfig) {
                return [
                    'config' => null,
                    'sourceWarehouseCode' => SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE,
                    'reasonCode' => 'CONFIG_INHERITED_BUT_MASTER_MISSING',
                    'reason' => 'Master return-plan Feishu config for wuhan is missing.',
                ];
            }

            return [
                'config' => $masterConfig,
                'sourceWarehouseCode' => SyncConfigController::RETURN_PLAN_MASTER_WAREHOUSE,
                'reasonCode' => null,
                'reason' => null,
            ];
        }

        $localConfig = $this->findReturnPlanConfigByWarehouse($warehouseCode);

        if (!$localConfig) {
            return [
                'config' => null,
                'sourceWarehouseCode' => $warehouseCode,
                'reasonCode' => 'CONFIG_NOT_FOUND',
                'reason' => sprintf('No active return-plan Feishu config found for %s.', $warehouseCode),
            ];
        }

        return [
            'config' => $localConfig,
            'sourceWarehouseCode' => $warehouseCode,
            'reasonCode' => null,
            'reason' => null,
        ];
    }

    private function findReturnPlanConfigByWarehouse(string $warehouseCode): ?ArrivalFeishuConfig
    {
        return ArrivalFeishuConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('business_type', SyncConfigController::ARRIVAL_TYPE_RETURN_PLAN)
            ->where('is_active', true)
            ->first()
            ?? ArrivalFeishuConfig::query()
                ->where('warehouse_code', $warehouseCode)
                ->where('business_type', SyncConfigController::ARRIVAL_TYPE_RETURN_PLAN)
                ->orderBy('id')
                ->first();
    }

    private function looksLikePlaceholderArrivalConfig(ArrivalFeishuConfig $config): bool
    {
        $candidates = [
            (string) $config->app_id,
            (string) $config->app_secret,
            (string) $config->app_token,
            (string) $config->table_id,
        ];

        foreach ($candidates as $value) {
            if (stripos($value, 'placeholder') !== false) {
                return true;
            }
        }

        return false;
    }

    private function resolveWmsConfig(Request $request): ?WmsConfig
    {
        $configId = $request->input('wms_config_id');
        if ($configId) {
            return WmsConfig::query()->find($configId);
        }

        $warehouseCode = $request->input('warehouse_code');
        if ($warehouseCode) {
            return WmsConfig::query()
                ->where('warehouse_code', $warehouseCode)
                ->where('is_active', true)
                ->first()
                ?? WmsConfig::query()
                    ->where('warehouse_code', $warehouseCode)
                    ->orderBy('id')
                    ->first();
        }

        return WmsConfig::query()->where('is_active', true)->orderBy('id')->first()
            ?? WmsConfig::query()->orderBy('id')->first();
    }

    private function getWmsSyncMissingFields(WmsConfig $config): array
    {
        $missing = [];

        if (empty($config->warehouse_code)) {
            $missing[] = 'warehouse_code';
        }
        if (empty($config->base_url)) {
            $missing[] = 'base_url';
        }
        if (empty($config->app_code)) {
            $missing[] = 'app_code';
        }

        return $missing;
    }

    private function getArrivalSyncMissingFields(ArrivalFeishuConfig $config): array
    {
        $missing = [];

        if (empty($config->warehouse_code)) {
            $missing[] = 'warehouse_code';
        }
        if (empty($config->base_url)) {
            $missing[] = 'base_url';
        }
        if (empty($config->app_id)) {
            $missing[] = 'app_id';
        }
        if (empty($config->app_secret)) {
            $missing[] = 'app_secret';
        }
        if (empty($config->app_token)) {
            $missing[] = 'app_token';
        }
        if (empty($config->table_id)) {
            $missing[] = 'table_id';
        }

        return $missing;
    }

    private function resolveFeishuSnapshotDateOverride(Warehouse $warehouse, array $payload): ?string
    {
        if ($warehouse->code !== 'tianmen') {
            return null;
        }

        if (($payload['mappingMode'] ?? null) !== 'summary_fallback') {
            return null;
        }

        $mappingMeta = is_array($payload['mappingMeta'] ?? null) ? $payload['mappingMeta'] : [];
        if (($mappingMeta['dateRule'] ?? null) !== 't_minus_one_strict') {
            return null;
        }

        $targetDate = is_string($mappingMeta['targetDate'] ?? null)
            ? trim((string) $mappingMeta['targetDate'])
            : '';

        return $this->normalizeSnapshotDate($targetDate);
    }

    private function normalizeSnapshotDate(?string $snapshotDate): ?string
    {
        $raw = trim((string) $snapshotDate);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function persistTianmenFeishuSnapshots(Warehouse $warehouse, array $rows): array
    {
        $defaultDate = now('Asia/Shanghai')->subDay()->toDateString();
        if ($warehouse->code !== 'tianmen') {
            return [
                'ingestedRowCount' => 0,
                'ingestedDateCount' => 0,
                'defaultDate' => $defaultDate,
                'hasDefaultDateData' => false,
            ];
        }

        $upsertRows = [];
        $sourceRecordIds = [];
        $dateSet = [];

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $snapshotDate = $this->normalizeSnapshotDate((string) ($row['snapshotDate'] ?? ''));
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['sourceRecordId'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($row));
            }

            $rawFields = is_array($row['rawFields'] ?? null) ? $row['rawFields'] : [];
            $upsertRows[] = [
                'warehouse_id' => $warehouse->id,
                'source_record_id' => $sourceRecordId,
                'snapshot_date' => $snapshotDate,
                'stored_volume' => round($this->toFloatValue($row['storedVolume'] ?? 0), 2),
                'remain_slot' => round($this->toFloatValue($row['remainSlot'] ?? 0), 2),
                'raw_fields' => json_encode($rawFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'synced_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $sourceRecordIds[] = $sourceRecordId;
            $dateSet[$snapshotDate] = true;
        }

        DB::transaction(function () use ($warehouse, $upsertRows, $sourceRecordIds): void {
            if ($upsertRows !== []) {
                TianmenFeishuSnapshot::query()->upsert(
                    $upsertRows,
                    ['warehouse_id', 'source_record_id'],
                    ['snapshot_date', 'stored_volume', 'remain_slot', 'raw_fields', 'synced_at', 'updated_at']
                );
            }

            $cleanupQuery = TianmenFeishuSnapshot::query()->where('warehouse_id', $warehouse->id);
            if ($sourceRecordIds !== []) {
                $cleanupQuery->whereNotIn('source_record_id', $sourceRecordIds);
            }
            $cleanupQuery->delete();
        });

        return [
            'ingestedRowCount' => count($upsertRows),
            'ingestedDateCount' => count($dateSet),
            'defaultDate' => $defaultDate,
            'hasDefaultDateData' => isset($dateSet[$defaultDate]),
        ];
    }

    private function persistWuhanFeishuSnapshots(Warehouse $warehouse, array $rows): array
    {
        $defaultDate = now('Asia/Shanghai')->subDay()->toDateString();
        if ($warehouse->code !== 'wuhan') {
            return [
                'ingestedRowCount' => 0,
                'ingestedDateCount' => 0,
                'defaultDate' => $defaultDate,
                'hasDefaultDateData' => false,
            ];
        }

        $upsertRows = [];
        $sourceRecordIds = [];
        $dateSet = [];

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $snapshotDate = $this->normalizeSnapshotDate((string) ($row['snapshotDate'] ?? ''));
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['sourceRecordId'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($row));
            }

            $rawFields = is_array($row['rawFields'] ?? null) ? $row['rawFields'] : [];
            $upsertRows[] = [
                'warehouse_id' => $warehouse->id,
                'source_record_id' => $sourceRecordId,
                'snapshot_date' => $snapshotDate,
                'raw_fields' => json_encode($rawFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'synced_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $sourceRecordIds[] = $sourceRecordId;
            $dateSet[$snapshotDate] = true;
        }

        DB::transaction(function () use ($warehouse, $upsertRows, $sourceRecordIds): void {
            if ($upsertRows !== []) {
                WuhanFeishuSnapshot::query()->upsert(
                    $upsertRows,
                    ['warehouse_id', 'source_record_id'],
                    ['snapshot_date', 'raw_fields', 'synced_at', 'updated_at']
                );
            }

            $cleanupQuery = WuhanFeishuSnapshot::query()->where('warehouse_id', $warehouse->id);
            if ($sourceRecordIds !== []) {
                $cleanupQuery->whereNotIn('source_record_id', $sourceRecordIds);
            }
            $cleanupQuery->delete();
        });

        return [
            'ingestedRowCount' => count($upsertRows),
            'ingestedDateCount' => count($dateSet),
            'defaultDate' => $defaultDate,
            'hasDefaultDateData' => isset($dateSet[$defaultDate]),
        ];
    }

    private function persistWuhanArrivalRecords(Warehouse $warehouse, array $rows): array
    {
        $defaultDate = now('Asia/Shanghai')->subDay()->toDateString();
        if (!in_array($warehouse->code, ['wuhan', 'huanggang', 'tianmen'], true)) {
            return [
                'ingestedRowCount' => 0,
                'ingestedDateCount' => 0,
                'defaultDate' => $defaultDate,
                'hasDefaultDateData' => false,
            ];
        }

        $upsertRows = [];
        $sourceRecordIds = [];
        $dateSet = [];

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $snapshotDate = $this->normalizeSnapshotDate((string) ($row['snapshotDate'] ?? ''));
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['sourceRecordId'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'arrival-row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($row));
            }

            $rawFields = is_array($row['rawFields'] ?? null) ? $row['rawFields'] : [];
            $upsertRows[] = [
                'warehouse_id' => $warehouse->id,
                'source_record_id' => $sourceRecordId,
                'snapshot_date' => $snapshotDate,
                'product_code' => trim((string) ($row['productCode'] ?? '')),
                'department' => trim((string) ($row['department'] ?? '')),
                'plan_quantity' => round($this->toFloatValue($row['planQuantity'] ?? 0), 2),
                'plan_volume' => round($this->toFloatValue($row['planVolume'] ?? 0), 2),
                'actual_quantity' => round($this->toFloatValue($row['actualQuantity'] ?? 0), 2),
                'actual_volume' => round($this->toFloatValue($row['actualVolume'] ?? 0), 2),
                'raw_fields' => json_encode($rawFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'synced_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $sourceRecordIds[] = $sourceRecordId;
            $dateSet[$snapshotDate] = true;
        }

        DB::transaction(function () use ($warehouse, $upsertRows, $sourceRecordIds): void {
            if ($upsertRows !== []) {
                WuhanArrivalRecord::query()->upsert(
                    $upsertRows,
                    ['warehouse_id', 'source_record_id'],
                    [
                        'snapshot_date',
                        'product_code',
                        'department',
                        'plan_quantity',
                        'plan_volume',
                        'actual_quantity',
                        'actual_volume',
                        'raw_fields',
                        'synced_at',
                        'updated_at',
                    ]
                );
            }

            $cleanupQuery = WuhanArrivalRecord::query()->where('warehouse_id', $warehouse->id);
            if ($sourceRecordIds !== []) {
                $cleanupQuery->whereNotIn('source_record_id', $sourceRecordIds);
            }
            $cleanupQuery->delete();
        });

        return [
            'ingestedRowCount' => count($upsertRows),
            'ingestedDateCount' => count($dateSet),
            'defaultDate' => $defaultDate,
            'hasDefaultDateData' => isset($dateSet[$defaultDate]),
        ];
    }

    private function persistHuanggangFeishuSnapshots(Warehouse $warehouse, array $rows): array
    {
        $defaultDate = now('Asia/Shanghai')->subDay()->toDateString();
        if ($warehouse->code !== 'huanggang') {
            return [
                'ingestedRowCount' => 0,
                'ingestedDateCount' => 0,
                'defaultDate' => $defaultDate,
                'hasDefaultDateData' => false,
            ];
        }

        $upsertRows = [];
        $sourceRecordIds = [];
        $dateSet = [];

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $snapshotDate = $this->normalizeSnapshotDate((string) ($row['snapshotDate'] ?? ''));
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['sourceRecordId'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($row));
            }

            $rawFields = is_array($row['rawFields'] ?? null) ? $row['rawFields'] : [];
            $upsertRows[] = [
                'warehouse_id' => $warehouse->id,
                'source_record_id' => $sourceRecordId,
                'snapshot_date' => $snapshotDate,
                'raw_fields' => json_encode($rawFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'synced_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $sourceRecordIds[] = $sourceRecordId;
            $dateSet[$snapshotDate] = true;
        }

        DB::transaction(function () use ($warehouse, $upsertRows, $sourceRecordIds): void {
            if ($upsertRows !== []) {
                HuanggangFeishuSnapshot::query()->upsert(
                    $upsertRows,
                    ['warehouse_id', 'source_record_id'],
                    ['snapshot_date', 'raw_fields', 'synced_at', 'updated_at']
                );
            }

            $cleanupQuery = HuanggangFeishuSnapshot::query()->where('warehouse_id', $warehouse->id);
            if ($sourceRecordIds !== []) {
                $cleanupQuery->whereNotIn('source_record_id', $sourceRecordIds);
            }
            $cleanupQuery->delete();
        });

        return [
            'ingestedRowCount' => count($upsertRows),
            'ingestedDateCount' => count($dateSet),
            'defaultDate' => $defaultDate,
            'hasDefaultDateData' => isset($dateSet[$defaultDate]),
        ];
    }

    private function persistFeishuCapacitySnapshot(
        Warehouse $warehouse,
        array $items,
        ?string $snapshotDateOverride = null
    ): array
    {
        $snapshotDate = $this->normalizeSnapshotDate($snapshotDateOverride) ?? now()->toDateString();
        $skippedCount = 0;
        $mergedByProduct = [];

        foreach ($items as $row) {
            if (!is_array($row)) {
                $skippedCount++;
                continue;
            }

            $productCode = trim((string) ($row['productCode'] ?? ''));
            if ($productCode === '') {
                $skippedCount++;
                continue;
            }

            if (!isset($mergedByProduct[$productCode])) {
                $mergedByProduct[$productCode] = [
                    'productCode' => $productCode,
                    'department' => trim((string) ($row['department'] ?? '')),
                    'planQuantity' => 0.0,
                    'actualQuantity' => 0.0,
                    'planVolume' => 0.0,
                    'actualVolume' => 0.0,
                    'overReceive' => 0.0,
                    'boxQuantity' => 0.0,
                    'boxVolume' => 0.0,
                    'syncSource' => trim((string) ($row['syncSource'] ?? '')) ?: 'feishu',
                ];
            }

            $mergedByProduct[$productCode]['planQuantity'] += $this->toFloatValue($row['planQuantity'] ?? 0);
            $mergedByProduct[$productCode]['actualQuantity'] += $this->toFloatValue($row['actualQuantity'] ?? 0);
            $mergedByProduct[$productCode]['planVolume'] += $this->toFloatValue($row['planVolume'] ?? 0);
            $mergedByProduct[$productCode]['actualVolume'] += $this->toFloatValue($row['actualVolume'] ?? 0);
            $mergedByProduct[$productCode]['overReceive'] += $this->toFloatValue($row['overReceive'] ?? 0);

            $boxQuantity = $this->toNullableFloat($row['boxQuantity'] ?? null);
            $boxVolume = $this->toNullableFloat($row['boxVolume'] ?? null);
            if ($boxQuantity !== null && $boxQuantity > 0) {
                $mergedByProduct[$productCode]['boxQuantity'] = $boxQuantity;
            }
            if ($boxVolume !== null && $boxVolume > 0) {
                $mergedByProduct[$productCode]['boxVolume'] = $boxVolume;
            }
            if ($mergedByProduct[$productCode]['department'] === '' && !empty($row['department'])) {
                $mergedByProduct[$productCode]['department'] = trim((string) $row['department']);
            }
        }

        $insertRows = [];

        DB::transaction(function () use (
            $warehouse,
            $snapshotDate,
            $snapshotDateOverride,
            $mergedByProduct,
            &$insertRows
        ): void {
            $deleteQuery = CapacityRecord::query()->where('warehouse_id', $warehouse->id);
            if ($snapshotDateOverride !== null) {
                $deleteQuery
                    ->where('sync_source', 'feishu')
                    ->whereDate('snapshot_date', '>=', $snapshotDate);
            } else {
                $deleteQuery->whereDate('snapshot_date', $snapshotDate);
            }
            $deleteQuery->delete();

            foreach ($mergedByProduct as $item) {
                $product = Product::query()->firstOrCreate(
                    ['code' => $item['productCode']],
                    [
                        'department' => $item['department'] !== '' ? $item['department'] : null,
                        'box_quantity' => $item['boxQuantity'],
                        'box_volume' => $item['boxVolume'],
                    ]
                );

                $updates = [];
                if ($item['department'] !== '' && $item['department'] !== (string) $product->department) {
                    $updates['department'] = $item['department'];
                }
                if ($item['boxQuantity'] > 0) {
                    $updates['box_quantity'] = $item['boxQuantity'];
                }
                if ($item['boxVolume'] > 0) {
                    $updates['box_volume'] = $item['boxVolume'];
                }
                if ($updates !== []) {
                    $product->update($updates);
                }

                $insertRows[] = [
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'plan_quantity' => round($item['planQuantity'], 2),
                    'actual_quantity' => round($item['actualQuantity'], 2),
                    'plan_volume' => round($item['planVolume'], 2),
                    'actual_volume' => round($item['actualVolume'], 2),
                    'over_receive' => round($item['overReceive'], 2),
                    'sync_source' => $item['syncSource'],
                    'snapshot_date' => $snapshotDate,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($insertRows !== []) {
                CapacityRecord::query()->insert($insertRows);
            }
        });

        $records = CapacityRecord::query()
            ->with('product:id,code,department,box_quantity,box_volume')
            ->where('warehouse_id', $warehouse->id)
            ->whereDate('snapshot_date', $snapshotDate)
            ->orderByDesc('actual_volume')
            ->get();

        $responseItems = $records->map(static function (CapacityRecord $record): array {
            return [
                'id' => $record->id,
                'productCode' => (string) ($record->product?->code ?? ''),
                'department' => (string) ($record->product?->department ?? ''),
                'planQuantity' => (float) $record->plan_quantity,
                'actualQuantity' => (float) $record->actual_quantity,
                'planVolume' => (float) $record->plan_volume,
                'actualVolume' => (float) $record->actual_volume,
                'overReceive' => (float) $record->over_receive,
                'boxQuantity' => (float) ($record->product?->box_quantity ?? 0),
                'boxVolume' => (float) ($record->product?->box_volume ?? 0),
                'snapshotDate' => optional($record->snapshot_date)->toDateString(),
                'syncSource' => (string) $record->sync_source,
            ];
        })->values()->all();

        return [
            'items' => $responseItems,
            'summary' => [
                'totalPlanVolume' => round((float) $records->sum('plan_volume'), 2),
                'totalActualVolume' => round((float) $records->sum('actual_volume'), 2),
                'totalOverReceive' => round((float) $records->sum('over_receive'), 2),
                'productCount' => $records->count(),
            ],
            'recordCount' => $records->count(),
            'skippedCount' => $skippedCount,
        ];
    }

    private function syncRemoteInventorySummary(WmsConfig $config): void
    {
        $warehouse = Warehouse::query()->where('code', $config->warehouse_code)->first();
        if (!$warehouse) {
            throw new \RuntimeException('WMS config warehouse does not exist.');
        }

        $inventorySummaryPath = trim((string) ($config->inventory_summary_path ?: '/api/wms/report/location/inventory/get_inventory_summary'));
        $rawBaseUrl = trim((string) $config->base_url);
        $baseUrl = $this->normalizeWmsBaseUrl($rawBaseUrl);
        $url = rtrim($baseUrl, '/') . '/' . ltrim($inventorySummaryPath, '/');
        $url = $this->appendWmsContextQuery($url, $rawBaseUrl);

        $headers = $this->buildWmsBaseHeaders($config, $rawBaseUrl);
        $response = $this->requestWmsInventorySummary($url, $headers, $config);

        if ($response->status() === 401) {
            throw new \RuntimeException('Inventory summary auth failed: HTTP 401. Please verify appCode and access token/cookie.');
        }

        if (!$response->successful()) {
            $bodySnippet = mb_substr(trim((string) $response->body()), 0, 300);
            throw new \RuntimeException(
                'Inventory summary request failed: HTTP ' . $response->status()
                . ($bodySnippet !== '' ? ('; body: ' . $bodySnippet) : '')
            );
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw new \RuntimeException('Inventory summary response is not valid JSON.');
        }

        $businessError = $this->extractBusinessError($json);
        if ($businessError !== null) {
            throw new \RuntimeException('Inventory summary business error: ' . $businessError);
        }

        $existingOverview = WmsOverview::query()
            ->where('warehouse_id', $warehouse->id)
            ->first();

        $metrics = $this->extractWmsMetrics($json, $config, $warehouse, $existingOverview);
        $snapshotAt = $metrics['snapshot_at'] ?? now();
        if (!$snapshotAt instanceof Carbon) {
            $snapshotAt = now();
        }

        WmsOverview::query()->updateOrCreate(
            ['warehouse_id' => $warehouse->id],
            [
                'total_capacity' => round((float) $metrics['total_capacity'], 2),
                'inventory_volume' => round((float) $metrics['inventory_volume'], 2),
                'remain_capacity' => round((float) $metrics['remain_capacity'], 2),
                'usage_rate' => round((float) $metrics['usage_rate'], 2),
                'total_location_count' => max(0, (int) $metrics['total_location_count']),
                'empty_location_count' => max(0, (int) $metrics['empty_location_count']),
                'replenish_task_count' => max(0, (int) $metrics['replenish_task_count']),
                'replenish_pieces' => max(0, (int) $metrics['replenish_pieces']),
                'replenish_volume' => round((float) $metrics['replenish_volume'], 2),
                'transfer_task_count' => max(0, (int) $metrics['transfer_task_count']),
                'used_volume' => round((float) $metrics['used_volume'], 2),
                'remain_volume' => round((float) $metrics['remain_volume'], 2),
                'snapshot_at' => $snapshotAt,
            ]
        );
    }

    private function requestWmsInventorySummary(string $url, array $baseHeaders, WmsConfig $config)
    {
        $authVariants = $this->buildWmsAuthHeaderVariants((string) ($config->api_key ?? ''));
        $lastResponse = null;

        foreach ($authVariants as $authHeaders) {
            try {
                $lastResponse = $this->wmsHttpClient((bool) $config->skip_ssl_verify)
                    ->timeout(30)
                    ->withHeaders(array_merge($baseHeaders, $authHeaders))
                    ->post($url, (object) []);
            } catch (Throwable $e) {
                $message = strtolower($e->getMessage());
                if (str_contains($message, 'ssl certificate')) {
                    throw new \RuntimeException('SSL certificate verification failed. Enable "skip SSL verify" for internal self-signed certs.');
                }

                throw new \RuntimeException('Inventory summary request failed: ' . $e->getMessage());
            }

            if ($lastResponse->status() !== 401) {
                break;
            }
        }

        if (!$lastResponse) {
            throw new \RuntimeException('Inventory summary request failed: no response.');
        }

        return $lastResponse;
    }

    private function wmsHttpClient(bool $skipSslVerify): PendingRequest
    {
        return $skipSslVerify
            ? Http::withoutVerifying()
            : Http::withOptions([]);
    }

    private function buildWmsBaseHeaders(WmsConfig $config, string $rawBaseUrl): array
    {
        $headers = [
            'Accept' => 'application/json, text/plain, */*',
            'Content-Type' => 'application/json;charset=UTF-8',
            'page-app-code' => (string) $config->app_code,
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
        ];

        $raw = trim($rawBaseUrl);
        if ($raw !== '') {
            if (!preg_match('#^https?://#i', $raw)) {
                $raw = 'https://' . $raw;
            }

            $parts = parse_url($raw);
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            $host = (string) ($parts['host'] ?? '');
            if ($host !== '') {
                $origin = $scheme . '://' . $host;
                if (!empty($parts['port'])) {
                    $origin .= ':' . (int) $parts['port'];
                }
                $headers['Origin'] = $origin;
                $headers['Referer'] = $raw;
            }
        }

        return $headers;
    }

    private function buildWmsAuthHeaderVariants(string $apiKey): array
    {
        $raw = trim($apiKey);
        if ($raw === '') {
            return [[]];
        }

        $cookieHeader = null;
        $token = null;

        if (preg_match('/^cookie\s*:\s*(.+)$/i', $raw, $matches)) {
            $cookieHeader = trim($matches[1]);
        } elseif (str_contains($raw, '=') && str_contains($raw, ';')) {
            $cookieHeader = $raw;
        } elseif (str_starts_with(strtolower($raw), 'wis_access_token=')) {
            $cookieHeader = $raw;
        }

        if ($cookieHeader) {
            $tokenFromCookie = $this->extractCookieValue($cookieHeader, 'wis_access_token');
            if ($tokenFromCookie !== null && $tokenFromCookie !== '') {
                $token = $tokenFromCookie;
            }
        }

        if ($token === null) {
            if (preg_match('/^bearer\s+(.+)$/i', $raw, $matches)) {
                $token = trim($matches[1]);
            } elseif ($cookieHeader === null) {
                $token = $raw;
            }
        }

        $variants = [];
        $push = static function (array $headers) use (&$variants): void {
            ksort($headers);
            $key = json_encode($headers);
            if ($key === false) {
                return;
            }
            if (!isset($variants[$key])) {
                $variants[$key] = $headers;
            }
        };

        if ($token) {
            $authHeaders = [
                'Authorization' => 'Bearer ' . $token,
                'access-token' => $token,
                'wis-access-token' => $token,
                'token' => $token,
            ];
            if ($cookieHeader) {
                $authHeaders['Cookie'] = $cookieHeader;
            } else {
                $authHeaders['Cookie'] = 'wis_access_token=' . $token;
            }
            $push($authHeaders);
        }

        if ($cookieHeader) {
            $push(['Cookie' => $cookieHeader]);
        }

        if ($token) {
            $push([
                'Authorization' => 'Bearer ' . $token,
                'access-token' => $token,
                'wis-access-token' => $token,
                'token' => $token,
            ]);
            $push(['Authorization' => $token]);
        }

        if ($variants === []) {
            $push(['Authorization' => $raw]);
        }

        return array_values($variants);
    }

    private function extractCookieValue(string $cookieHeader, string $key): ?string
    {
        $pattern = '/(?:^|;\s*)' . preg_quote($key, '/') . '=([^;]+)/i';
        if (!preg_match($pattern, $cookieHeader, $matches)) {
            return null;
        }
        return trim((string) $matches[1]);
    }

    private function normalizeWmsBaseUrl(string $baseUrl): string
    {
        $raw = trim($baseUrl);
        if ($raw === '') {
            throw new \RuntimeException('WMS base URL is empty.');
        }

        if (!preg_match('#^https?://#i', $raw)) {
            $raw = 'https://' . $raw;
        }

        $parts = parse_url($raw);
        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? (int) $parts['port'] : null;

        if ($host === '') {
            throw new \RuntimeException('WMS base URL is invalid.');
        }

        return $scheme . '://' . $host . ($port ? ':' . $port : '');
    }

    private function appendWmsContextQuery(string $url, string $rawBaseUrl): string
    {
        $query = parse_url($rawBaseUrl, PHP_URL_QUERY);
        if (!is_string($query) || $query === '') {
            return $url;
        }

        parse_str($query, $contextParams);
        $allowedKeys = ['_pf_s_code_', 'pageId'];
        $appendParams = [];
        foreach ($allowedKeys as $key) {
            $value = $contextParams[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $appendParams[$key] = trim($value);
            }
        }

        if ($appendParams === []) {
            return $url;
        }

        $parts = parse_url($url);
        $existing = [];
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $existing);
        }

        foreach ($appendParams as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                $existing[$key] = $value;
            }
        }

        $scheme = (string) ($parts['scheme'] ?? 'https');
        $host = (string) ($parts['host'] ?? '');
        $path = (string) ($parts['path'] ?? '');
        $port = isset($parts['port']) ? (':' . (int) $parts['port']) : '';
        $rebuilt = $scheme . '://' . $host . $port . $path;

        if ($existing !== []) {
            $rebuilt .= '?' . http_build_query($existing);
        }

        return $rebuilt;
    }

    private function extractBusinessError(array $payload): ?string
    {
        if (array_key_exists('success', $payload) && $payload['success'] === false) {
            return (string) ($payload['message'] ?? $payload['msg'] ?? 'unknown error');
        }

        if (array_key_exists('code', $payload)) {
            $code = $payload['code'];
            if (is_numeric($code)) {
                $numericCode = (int) $code;
                if (!in_array($numericCode, [0, 200], true)) {
                    return (string) ($payload['message'] ?? $payload['msg'] ?? ('code=' . $numericCode));
                }
            }
        }

        return null;
    }

    private function extractWmsMetrics(
        array $payload,
        WmsConfig $config,
        Warehouse $warehouse,
        ?WmsOverview $existingOverview = null
    ): array
    {
        $warehouseNodes = $this->findWarehouseSpecificNodes($payload, $warehouse);
        $searchTargets = $warehouseNodes !== [] ? $warehouseNodes : [$payload];
        $summaryListInventory = $this->extractInventoryVolumeFromSummaryPayload($payload);

        $existingTotalCapacity = $existingOverview ? (float) $existingOverview->total_capacity : 0.0;
        $existingInventoryVolume = $existingOverview ? (float) $existingOverview->inventory_volume : 0.0;
        $existingRemainCapacity = $existingOverview ? (float) $existingOverview->remain_capacity : 0.0;
        $existingUsageRate = $existingOverview ? (float) $existingOverview->usage_rate : 0.0;
        $existingTotalLocationCount = $existingOverview ? (int) $existingOverview->total_location_count : 0;
        $existingEmptyLocationCount = $existingOverview ? (int) $existingOverview->empty_location_count : 0;
        $existingReplenishTaskCount = $existingOverview ? (int) $existingOverview->replenish_task_count : 0;
        $existingReplenishPieces = $existingOverview ? (int) $existingOverview->replenish_pieces : 0;
        $existingReplenishVolume = $existingOverview ? (float) $existingOverview->replenish_volume : 0.0;
        $existingTransferTaskCount = $existingOverview ? (int) $existingOverview->transfer_task_count : 0;
        $existingUsedVolume = $existingOverview ? (float) $existingOverview->used_volume : 0.0;
        $existingRemainVolume = $existingOverview ? (float) $existingOverview->remain_volume : 0.0;

        $manualCapacity = $config->manual_total_capacity !== null
            ? (float) $config->manual_total_capacity
            : null;

        $totalCapacity = $manualCapacity !== null && $manualCapacity > 0
            ? $manualCapacity
            : $this->pickNumericFromTargets($searchTargets, [
                'totalCapacity',
                'total_capacity',
                'capacityTotal',
                'allCapacity',
                'locationCapacity',
                'locVolume',
                'totalVolume',
                'warehouseCapacity',
                'sumCapacity',
                'sumTotalCapacity',
                'zongkurong',
            ]);
        if ($totalCapacity === null || $totalCapacity <= 0) {
            $totalCapacity = $existingTotalCapacity;
        }
        if ($totalCapacity <= 0) {
            $totalCapacity = 0.0;
        }

        $inventoryVolume = $summaryListInventory ?? $this->pickNumericFromTargets($searchTargets, [
            'inventoryVolume',
            'inventory_volume',
            'usedCapacity',
            'usedVolume',
            'actualVolume',
            'storageVolume',
            'stockVolume',
            'sumInventoryVolume',
            'kucuntiji',
        ]);
        if ($inventoryVolume === null) {
            $inventoryVolume = $existingInventoryVolume;
        }
        if ($inventoryVolume < 0) {
            $inventoryVolume = 0.0;
        }

        $remainCapacity = $this->pickNumericFromTargets($searchTargets, [
            'remainCapacity',
            'remain_capacity',
            'remainingCapacity',
            'availableCapacity',
            'freeCapacity',
            'sumRemainCapacity',
            'shengyukurong',
        ]);

        if ($remainCapacity === null) {
            if ($totalCapacity > 0) {
                $remainCapacity = max($totalCapacity - $inventoryVolume, 0.0);
            } else {
                $remainCapacity = $existingRemainCapacity;
            }
        }
        if ($remainCapacity < 0) {
            $remainCapacity = 0.0;
        }

        // Some WMS endpoints only return used volume (inventory summary) and do not return total capacity.
        // In that case, fall back to a self-consistent display baseline instead of writing impossible 0/used pairs.
        if ($totalCapacity <= 0 && $inventoryVolume > 0) {
            $candidateTotal = $inventoryVolume + max($remainCapacity, 0.0);
            $totalCapacity = $candidateTotal > 0 ? $candidateTotal : $inventoryVolume;
        }
        if (($manualCapacity === null || $manualCapacity <= 0) && $inventoryVolume > $totalCapacity) {
            $totalCapacity = $inventoryVolume + max($remainCapacity, 0.0);
        }

        $usedVolume = $this->pickNumericFromTargets($searchTargets, [
            'usedVolume',
            'used_volume',
            'inventoryVolume',
            'inventory_volume',
        ]);
        if ($usedVolume === null) {
            $usedVolume = $summaryListInventory ?? $inventoryVolume;
        }
        if ($usedVolume === null || $usedVolume <= 0) {
            $usedVolume = $existingUsedVolume > 0 ? $existingUsedVolume : $inventoryVolume;
        }

        $remainVolume = $this->pickNumericFromTargets($searchTargets, [
            'remainVolume',
            'remain_volume',
            'remainingVolume',
            'availableVolume',
        ]);
        if ($remainVolume === null) {
            $remainVolume = $remainCapacity > 0 ? $remainCapacity : $existingRemainVolume;
        }

        $totalLocationCount = $this->pickNumericFromTargets($searchTargets, [
            'totalLocationCount',
            'total_location_count',
            'locationTotalCount',
            'totalBinCount',
        ]);
        if ($totalLocationCount === null) {
            $totalLocationCount = $existingTotalLocationCount;
        }

        $emptyLocationCount = $this->pickNumericFromTargets($searchTargets, [
            'emptyLocationCount',
            'empty_location_count',
            'emptyBinCount',
            'availableLocationCount',
        ]);
        if ($emptyLocationCount === null) {
            $emptyLocationCount = $existingEmptyLocationCount;
        }

        $replenishTaskCount = $this->pickNumericFromTargets($searchTargets, [
            'replenishTaskCount',
            'replenish_task_count',
            'replenishmentTaskCount',
        ]);
        if ($replenishTaskCount === null) {
            $replenishTaskCount = $existingReplenishTaskCount;
        }

        $replenishPieces = $this->pickNumericFromTargets($searchTargets, [
            'replenishPieces',
            'replenish_pieces',
            'replenishmentPieces',
        ]);
        if ($replenishPieces === null) {
            $replenishPieces = $existingReplenishPieces;
        }

        $replenishVolume = $this->pickNumericFromTargets($searchTargets, [
            'replenishVolume',
            'replenish_volume',
            'replenishmentVolume',
        ]);
        if ($replenishVolume === null) {
            $replenishVolume = $existingReplenishVolume;
        }

        $transferTaskCount = $this->pickNumericFromTargets($searchTargets, [
            'transferTaskCount',
            'transfer_task_count',
            'moveTaskCount',
        ]);
        if ($transferTaskCount === null) {
            $transferTaskCount = $existingTransferTaskCount;
        }

        $snapshotAt = $this->pickDatetimeFromTargets($searchTargets, [
            'snapshotAt',
            'snapshot_at',
            'updateTime',
            'update_time',
            'reportTime',
            'report_time',
            'dataTime',
            'data_time',
        ]) ?? now();

        $usageRate = $totalCapacity > 0
            ? round(($inventoryVolume / $totalCapacity) * 100, 2)
            : $existingUsageRate;

        return [
            'total_capacity' => max($totalCapacity, 0.0),
            'inventory_volume' => max($inventoryVolume, 0.0),
            'remain_capacity' => max($remainCapacity, 0.0),
            'usage_rate' => max($usageRate, 0.0),
            'total_location_count' => max($totalLocationCount, 0),
            'empty_location_count' => max($emptyLocationCount, 0),
            'replenish_task_count' => max($replenishTaskCount, 0),
            'replenish_pieces' => max($replenishPieces, 0),
            'replenish_volume' => max($replenishVolume, 0.0),
            'transfer_task_count' => max($transferTaskCount, 0),
            'used_volume' => max($usedVolume, 0.0),
            'remain_volume' => max($remainVolume, 0.0),
            'snapshot_at' => $snapshotAt,
        ];
    }

    private function extractInventoryVolumeFromSummaryPayload(array $payload): ?float
    {
        $data = $payload['data'] ?? null;
        if (!is_array($data) || $data === []) {
            return null;
        }

        $maxVolume = null;
        foreach ($data as $row) {
            if (!is_array($row)) {
                continue;
            }

            $volume = $this->toNullableFloat(
                $row['volume']
                ?? $row['inventoryVolume']
                ?? $row['inventory_volume']
                ?? null
            );
            if ($volume === null) {
                continue;
            }

            $label = strtolower(trim((string) ($row['commodityType'] ?? $row['showCommodityType'] ?? $row['type'] ?? $row['name'] ?? '')));
            if ($label === 'total' || $label === 'all' || $label === 'sum') {
                return $volume;
            }

            if ($maxVolume === null || $volume > $maxVolume) {
                $maxVolume = $volume;
            }
        }

        return $maxVolume;
    }

    private function findWarehouseSpecificNodes(array $payload, Warehouse $warehouse): array
    {
        $nodes = [];
        $this->collectWarehouseNodes($payload, $warehouse, $nodes);

        return $nodes;
    }

    private function collectWarehouseNodes($node, Warehouse $warehouse, array &$nodes): void
    {
        if (!is_array($node)) {
            return;
        }

        if ($this->nodeMatchesWarehouse($node, $warehouse)) {
            $nodes[] = $node;
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                $this->collectWarehouseNodes($child, $warehouse, $nodes);
            }
        }
    }

    private function nodeMatchesWarehouse(array $node, Warehouse $warehouse): bool
    {
        $markers = [
            strtolower((string) $warehouse->code),
            strtolower((string) $warehouse->name),
            strtolower((string) ($warehouse->code ?? '')),
        ];

        foreach ($node as $key => $value) {
            if (!is_string($key)) {
                continue;
            }

            $keyNorm = $this->normalizeMetricKey($key);
            if (!in_array($keyNorm, [
                'warehouse',
                'warehousecode',
                'warehouseid',
                'warehousename',
                'whcode',
                'whname',
                'code',
                'name',
            ], true)) {
                continue;
            }

            $text = strtolower((string) $value);
            foreach ($markers as $marker) {
                if ($marker !== '' && str_contains($text, $marker)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function pickNumericFromTargets(array $targets, array $aliases): ?float
    {
        foreach ($targets as $target) {
            $value = $this->pickNumericByAliases($target, $aliases);
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private function pickNumericByAliases($node, array $aliases): ?float
    {
        if (!is_array($node)) {
            return null;
        }

        $aliasNorms = array_map(fn (string $alias): string => $this->normalizeMetricKey($alias), $aliases);

        foreach ($node as $key => $value) {
            if (is_string($key)) {
                $keyNorm = $this->normalizeMetricKey($key);
                if ($this->matchesAlias($keyNorm, $aliasNorms)) {
                    $parsed = $this->toNullableFloat($value);
                    if ($parsed !== null) {
                        return $parsed;
                    }
                }
            }

            if (is_array($value)) {
                $nested = $this->pickNumericByAliases($value, $aliases);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    private function pickDatetimeFromTargets(array $targets, array $aliases): ?Carbon
    {
        foreach ($targets as $target) {
            $value = $this->pickDatetimeByAliases($target, $aliases);
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private function pickDatetimeByAliases($node, array $aliases): ?Carbon
    {
        if (!is_array($node)) {
            return null;
        }

        $aliasNorms = array_map(fn (string $alias): string => $this->normalizeMetricKey($alias), $aliases);

        foreach ($node as $key => $value) {
            if (is_string($key)) {
                $keyNorm = $this->normalizeMetricKey($key);
                if ($this->matchesAlias($keyNorm, $aliasNorms)) {
                    $parsed = $this->toNullableDateTime($value);
                    if ($parsed !== null) {
                        return $parsed;
                    }
                }
            }

            if (is_array($value)) {
                $nested = $this->pickDatetimeByAliases($value, $aliases);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    private function matchesAlias(string $keyNorm, array $aliasNorms): bool
    {
        foreach ($aliasNorms as $aliasNorm) {
            if ($keyNorm === $aliasNorm) {
                return true;
            }
            if (strlen($aliasNorm) >= 4 && str_contains($keyNorm, $aliasNorm)) {
                return true;
            }
        }

        return false;
    }

    private function toNullableDateTime($value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if (is_numeric($value)) {
            $int = (int) $value;
            if ($int > 1000000000000) {
                return Carbon::createFromTimestampMs($int);
            }
            if ($int > 1000000000) {
                return Carbon::createFromTimestamp($int);
            }
        }

        if (is_string($value)) {
            $raw = trim($value);
            if ($raw === '') {
                return null;
            }
            try {
                return Carbon::parse($raw);
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    private function normalizeMetricKey(string $key): string
    {
        $value = trim(mb_strtolower($key));
        $value = str_replace([' ', '_', '-', '.', ':', '(', ')', '[', ']', '{', '}'], '', $value);
        return $value;
    }

    private function toNullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $parsed = $this->toNullableFloat($item);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
            return null;
        }

        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        $text = str_replace(',', '', (string) $value);
        if (preg_match('/[-+]?\d+(?:\.\d+)?/', $text, $matches)) {
            return (float) $matches[0];
        }

        return null;
    }

    private function toFloatValue($value): float
    {
        return $this->toNullableFloat($value) ?? 0.0;
    }
}


