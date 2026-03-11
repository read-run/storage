<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArrivalFeishuConfig;
use App\Models\ArrivalWmsConfig;
use App\Models\FeishuConfig;
use App\Models\WmsConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SyncConfigController extends Controller
{
    public const ARRIVAL_TYPE_RETURN_PLAN = 'return_plan';
    public const ARRIVAL_TYPE_STATUS = 'arrival_status';
    public const RETURN_PLAN_MASTER_WAREHOUSE = 'wuhan';
    public const RETURN_PLAN_INHERITED_WAREHOUSES = ['huanggang', 'tianmen'];

    private const WAREHOUSE_LABELS = [
        'wuhan' => '武汉仓',
        'huanggang' => '黄冈仓',
        'tianmen' => '天门仓',
        'shenzhen' => '深圳仓',
    ];

    public function index(): JsonResponse
    {
        $this->ensureFeishuConfigColumnsReady();
        $this->ensureArrivalFeishuConfigColumnsReady();
        $this->ensureWmsConfigColumnsReady();
        $this->ensureArrivalWmsConfigColumnsReady();
        $this->ensureFixedConfigsExist();

        $capacityFeishuConfigs = FeishuConfig::query()->orderBy('id')->get();
        $capacityWmsConfigs = WmsConfig::query()->orderBy('id')->get();
        $arrivalFeishuConfigs = ArrivalFeishuConfig::query()->orderBy('id')->get();
        $arrivalStatusWmsConfigs = ArrivalWmsConfig::query()->orderBy('id')->get();
        $returnPlanFeishuConfigs = $arrivalFeishuConfigs
            ->where('business_type', self::ARRIVAL_TYPE_RETURN_PLAN)
            ->values();
        $arrivalStatusFeishuConfigs = $arrivalFeishuConfigs
            ->where('business_type', self::ARRIVAL_TYPE_STATUS)
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'capacityFeishuConfigs' => $capacityFeishuConfigs->map(fn (FeishuConfig $item) => $this->transformFeishu($item)),
                'capacityWmsConfigs' => $capacityWmsConfigs->map(fn (WmsConfig $item) => $this->transformWmsLike($item)),
                'returnPlanFeishuConfigs' => $returnPlanFeishuConfigs->map(
                    fn (ArrivalFeishuConfig $item) => $this->transformArrivalFeishu($item)
                ),
                'arrivalStatusFeishuConfigs' => $arrivalStatusFeishuConfigs->map(
                    fn (ArrivalFeishuConfig $item) => $this->transformArrivalFeishu($item)
                ),
                'arrivalStatusWmsConfigs' => $arrivalStatusWmsConfigs->map(
                    fn (ArrivalWmsConfig $item) => $this->transformWmsLike($item)
                ),
                'activeConfigIds' => [
                    'capacity-feishu' => $this->buildActiveConfigMapByWarehouse($capacityFeishuConfigs),
                    'capacity-wms' => $this->buildActiveConfigMapByWarehouse($capacityWmsConfigs),
                    'return-plan-feishu' => $this->buildActiveConfigMapByWarehouse($returnPlanFeishuConfigs),
                    'arrival-status-feishu' => $this->buildActiveConfigMapByWarehouse($arrivalStatusFeishuConfigs),
                    'arrival-status-wms' => $this->buildActiveConfigMapByWarehouse($arrivalStatusWmsConfigs),
                ],

                // Backward-compatible keys for existing callers.
                'feishuConfigs' => $capacityFeishuConfigs->map(fn (FeishuConfig $item) => $this->transformFeishu($item)),
                'wmsConfigs' => $capacityWmsConfigs->map(fn (WmsConfig $item) => $this->transformWmsLike($item)),
                'arrivalFeishuConfigs' => $returnPlanFeishuConfigs->map(
                    fn (ArrivalFeishuConfig $item) => $this->transformArrivalFeishu($item)
                ),
                'activeFeishuConfigIds' => $this->buildActiveConfigMapByWarehouse($capacityFeishuConfigs),
                'activeWmsConfigIds' => $this->buildActiveConfigMapByWarehouse($capacityWmsConfigs),
                'activeArrivalFeishuConfigIds' => $this->buildActiveConfigMapByWarehouse($returnPlanFeishuConfigs),
            ],
        ]);
    }

    public function storeFeishu(Request $request): JsonResponse
    {
        $this->ensureFeishuConfigColumnsReady();

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'base_url' => 'required|url|max:255',
            'app_id' => 'required|string|max:100',
            'app_secret' => 'required|string|max:255',
            'app_token' => 'nullable|string|max:100',
            'table_id' => 'nullable|string|max:100',
            'view_id' => 'nullable|string|max:100',
            'skip_ssl_verify' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);
        $data = $this->normalizeFeishuPayload($data);

        $warehouseCode = $data['warehouse_code'];
        $config = FeishuConfig::query()->where('warehouse_code', $warehouseCode)->first();
        $payload = [
            'name' => $this->buildCapacityFeishuName($warehouseCode),
            'warehouse_code' => $warehouseCode,
            'base_url' => trim((string) $data['base_url']),
            'app_id' => trim((string) $data['app_id']),
            'app_secret' => trim((string) $data['app_secret']),
            'app_token' => $data['app_token'],
            'table_id' => $data['table_id'],
            'view_id' => $data['view_id'] ?? null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'is_active' => true,
        ];

        if ($config) {
            $config->update($payload);
        } else {
            $config = FeishuConfig::query()->create($payload);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformFeishu($config->fresh()),
        ]);
    }

    public function updateFeishu(Request $request, int $id): JsonResponse
    {
        $this->ensureFeishuConfigColumnsReady();

        $config = FeishuConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => '飞书配置不存在。'], 404);
        }

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'base_url' => 'required|url|max:255',
            'app_id' => 'required|string|max:100',
            'app_secret' => 'required|string|max:255',
            'app_token' => 'nullable|string|max:100',
            'table_id' => 'nullable|string|max:100',
            'view_id' => 'nullable|string|max:100',
            'skip_ssl_verify' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);
        $data = $this->normalizeFeishuPayload($data);

        $warehouseCode = $data['warehouse_code'];
        if ($warehouseCode !== $config->warehouse_code) {
            return response()->json([
                'success' => false,
                'message' => '固定配置不允许修改所属仓库。',
            ], 422);
        }

        $config->update([
            'name' => $this->buildCapacityFeishuName($warehouseCode),
            'base_url' => trim((string) $data['base_url']),
            'app_id' => trim((string) $data['app_id']),
            'app_secret' => trim((string) $data['app_secret']),
            'app_token' => $data['app_token'],
            'table_id' => $data['table_id'],
            'view_id' => $data['view_id'] ?? null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->transformFeishu($config->fresh()),
        ]);
    }

    public function destroyFeishu(int $id): JsonResponse
    {
        $config = FeishuConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => '飞书配置不存在。'], 404);
        }

        return response()->json([
            'success' => false,
            'message' => '固定配置不可删除。',
        ], 409);
    }

    public function activateFeishu(Request $request, int $id): JsonResponse
    {
        $this->ensureFeishuConfigColumnsReady();

        $config = FeishuConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => '飞书配置不存在。'], 404);
        }

        $payload = $request->validate([
            'warehouse_code' => ['nullable', 'string', 'max:50', Rule::in($this->warehouseCodes())],
        ]);

        $targetWarehouseCode = $payload['warehouse_code'] ?? $config->warehouse_code;
        if ($targetWarehouseCode && $targetWarehouseCode !== $config->warehouse_code) {
            return response()->json([
                'success' => false,
                'message' => '配置与仓库不匹配。',
            ], 422);
        }

        $config->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'data' => $this->transformFeishu($config->fresh()),
        ]);
    }

    public function storeArrivalFeishu(Request $request): JsonResponse
    {
        $this->ensureArrivalFeishuConfigColumnsReady();

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'business_type' => ['required', 'string', Rule::in($this->arrivalBusinessTypes())],
            'base_url' => 'required|url|max:255',
            'app_id' => 'required|string|max:100',
            'app_secret' => 'required|string|max:255',
            'app_token' => 'nullable|string|max:100',
            'table_id' => 'nullable|string|max:100',
            'view_id' => 'nullable|string|max:100',
            'skip_ssl_verify' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);
        $data = $this->normalizeFeishuPayload($data);

        $warehouseCode = $data['warehouse_code'];
        $businessType = $data['business_type'];
        $writeGuardResponse = $this->guardReturnPlanInheritedWrite($warehouseCode, $businessType);
        if ($writeGuardResponse) {
            return $writeGuardResponse;
        }
        $config = ArrivalFeishuConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('business_type', $businessType)
            ->first();
        $payload = [
            'name' => $this->buildArrivalFeishuName($warehouseCode, $businessType),
            'warehouse_code' => $warehouseCode,
            'business_type' => $businessType,
            'base_url' => trim((string) $data['base_url']),
            'app_id' => trim((string) $data['app_id']),
            'app_secret' => trim((string) $data['app_secret']),
            'app_token' => $data['app_token'],
            'table_id' => $data['table_id'],
            'view_id' => $data['view_id'] ?? null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'is_active' => true,
        ];

        if ($config) {
            $config->update($payload);
        } else {
            $config = ArrivalFeishuConfig::query()->create($payload);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformArrivalFeishu($config->fresh()),
        ]);
    }

    public function updateArrivalFeishu(Request $request, int $id): JsonResponse
    {
        $this->ensureArrivalFeishuConfigColumnsReady();

        $config = ArrivalFeishuConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'Arrival Feishu config not found.'], 404);
        }

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'business_type' => ['required', 'string', Rule::in($this->arrivalBusinessTypes())],
            'base_url' => 'required|url|max:255',
            'app_id' => 'required|string|max:100',
            'app_secret' => 'required|string|max:255',
            'app_token' => 'nullable|string|max:100',
            'table_id' => 'nullable|string|max:100',
            'view_id' => 'nullable|string|max:100',
            'skip_ssl_verify' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);
        $data = $this->normalizeFeishuPayload($data);

        $warehouseCode = $data['warehouse_code'];
        $businessType = $data['business_type'];
        $writeGuardResponse = $this->guardReturnPlanInheritedWrite($warehouseCode, $businessType);
        if ($writeGuardResponse) {
            return $writeGuardResponse;
        }
        if ($warehouseCode !== $config->warehouse_code || $businessType !== $config->business_type) {
            return response()->json([
                'success' => false,
                'message' => 'Config warehouse or business type is locked and cannot be changed.',
            ], 422);
        }

        $config->update([
            'name' => $this->buildArrivalFeishuName($warehouseCode, $businessType),
            'base_url' => trim((string) $data['base_url']),
            'app_id' => trim((string) $data['app_id']),
            'app_secret' => trim((string) $data['app_secret']),
            'app_token' => $data['app_token'],
            'table_id' => $data['table_id'],
            'view_id' => $data['view_id'] ?? null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->transformArrivalFeishu($config->fresh()),
        ]);
    }

    public function activateArrivalFeishu(Request $request, int $id): JsonResponse
    {
        $this->ensureArrivalFeishuConfigColumnsReady();

        $config = ArrivalFeishuConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'Arrival Feishu config not found.'], 404);
        }

        $payload = $request->validate([
            'warehouse_code' => ['nullable', 'string', 'max:50', Rule::in($this->warehouseCodes())],
            'business_type' => ['required', 'string', Rule::in($this->arrivalBusinessTypes())],
        ]);

        $targetWarehouseCode = $payload['warehouse_code'] ?? $config->warehouse_code;
        $writeGuardResponse = $this->guardReturnPlanInheritedWrite($targetWarehouseCode, $payload['business_type']);
        if ($writeGuardResponse) {
            return $writeGuardResponse;
        }
        if ($targetWarehouseCode !== $config->warehouse_code || $payload['business_type'] !== $config->business_type) {
            return response()->json([
                'success' => false,
                'message' => 'Config warehouse or business type mismatch.',
            ], 422);
        }

        $config->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'data' => $this->transformArrivalFeishu($config->fresh()),
        ]);
    }

    public function storeWms(Request $request): JsonResponse
    {
        $this->ensureWmsConfigColumnsReady();

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'app_code' => 'nullable|string|max:100',
            'inventory_summary_path' => 'nullable|string|max:255',
            'manual_total_capacity' => 'nullable|numeric|min:0',
            'skip_ssl_verify' => 'sometimes|boolean',
            'description' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouseCode = $data['warehouse_code'];
        $config = WmsConfig::query()->where('warehouse_code', $warehouseCode)->first();
        $payload = [
            'name' => $this->buildCapacityWmsName($warehouseCode),
            'warehouse_code' => $warehouseCode,
            'base_url' => trim((string) $data['base_url']),
            'api_key' => isset($data['api_key']) && $data['api_key'] !== null ? trim((string) $data['api_key']) : null,
            'app_code' => isset($data['app_code']) && $data['app_code'] !== null ? trim((string) $data['app_code']) : null,
            'inventory_summary_path' => isset($data['inventory_summary_path']) && $data['inventory_summary_path'] !== null
                ? trim((string) $data['inventory_summary_path'])
                : null,
            'manual_total_capacity' => array_key_exists('manual_total_capacity', $data)
                ? ($data['manual_total_capacity'] !== null ? (float) $data['manual_total_capacity'] : null)
                : null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'description' => isset($data['description']) && $data['description'] !== null ? trim((string) $data['description']) : null,
            'is_active' => true,
        ];

        if ($config) {
            $config->update($payload);
        } else {
            $config = WmsConfig::query()->create($payload);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformWmsLike($config->fresh()),
        ]);
    }

    public function updateWms(Request $request, int $id): JsonResponse
    {
        $this->ensureWmsConfigColumnsReady();

        $config = WmsConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'WMS 配置不存在。'], 404);
        }

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'app_code' => 'nullable|string|max:100',
            'inventory_summary_path' => 'nullable|string|max:255',
            'manual_total_capacity' => 'nullable|numeric|min:0',
            'skip_ssl_verify' => 'sometimes|boolean',
            'description' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouseCode = $data['warehouse_code'];
        if ($warehouseCode !== $config->warehouse_code) {
            return response()->json([
                'success' => false,
                'message' => '固定配置不允许修改所属仓库。',
            ], 422);
        }

        $config->update([
            'name' => $this->buildCapacityWmsName($warehouseCode),
            'base_url' => trim((string) $data['base_url']),
            'api_key' => isset($data['api_key']) && $data['api_key'] !== null ? trim((string) $data['api_key']) : null,
            'app_code' => isset($data['app_code']) && $data['app_code'] !== null ? trim((string) $data['app_code']) : null,
            'inventory_summary_path' => isset($data['inventory_summary_path']) && $data['inventory_summary_path'] !== null
                ? trim((string) $data['inventory_summary_path'])
                : null,
            'manual_total_capacity' => array_key_exists('manual_total_capacity', $data)
                ? ($data['manual_total_capacity'] !== null ? (float) $data['manual_total_capacity'] : null)
                : null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'description' => isset($data['description']) && $data['description'] !== null ? trim((string) $data['description']) : null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->transformWmsLike($config->fresh()),
        ]);
    }

    public function destroyWms(int $id): JsonResponse
    {
        $config = WmsConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'WMS 配置不存在。'], 404);
        }

        return response()->json([
            'success' => false,
            'message' => '固定配置不可删除。',
        ], 409);
    }

    public function activateWms(Request $request, int $id): JsonResponse
    {
        $config = WmsConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'WMS 配置不存在。'], 404);
        }

        $payload = $request->validate([
            'warehouse_code' => ['nullable', 'string', 'max:50', Rule::in($this->warehouseCodes())],
        ]);

        $targetWarehouseCode = $payload['warehouse_code'] ?? $config->warehouse_code;
        if ($targetWarehouseCode && $targetWarehouseCode !== $config->warehouse_code) {
            return response()->json([
                'success' => false,
                'message' => '配置与仓库不匹配。',
            ], 422);
        }

        $config->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'data' => $this->transformWmsLike($config->fresh()),
        ]);
    }

    public function storeArrivalWms(Request $request): JsonResponse
    {
        $this->ensureArrivalWmsConfigColumnsReady();

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'app_code' => 'nullable|string|max:100',
            'inventory_summary_path' => 'nullable|string|max:255',
            'manual_total_capacity' => 'nullable|numeric|min:0',
            'skip_ssl_verify' => 'sometimes|boolean',
            'description' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouseCode = $data['warehouse_code'];
        $config = ArrivalWmsConfig::query()->where('warehouse_code', $warehouseCode)->first();
        $payload = [
            'name' => $this->buildArrivalStatusWmsName($warehouseCode),
            'warehouse_code' => $warehouseCode,
            'base_url' => trim((string) $data['base_url']),
            'api_key' => isset($data['api_key']) && $data['api_key'] !== null ? trim((string) $data['api_key']) : null,
            'app_code' => isset($data['app_code']) && $data['app_code'] !== null ? trim((string) $data['app_code']) : null,
            'inventory_summary_path' => isset($data['inventory_summary_path']) && $data['inventory_summary_path'] !== null
                ? trim((string) $data['inventory_summary_path'])
                : null,
            'manual_total_capacity' => array_key_exists('manual_total_capacity', $data)
                ? ($data['manual_total_capacity'] !== null ? (float) $data['manual_total_capacity'] : null)
                : null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'description' => isset($data['description']) && $data['description'] !== null ? trim((string) $data['description']) : null,
            'is_active' => true,
        ];

        if ($config) {
            $config->update($payload);
        } else {
            $config = ArrivalWmsConfig::query()->create($payload);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformWmsLike($config->fresh()),
        ]);
    }

    public function updateArrivalWms(Request $request, int $id): JsonResponse
    {
        $this->ensureArrivalWmsConfigColumnsReady();

        $config = ArrivalWmsConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'Arrival WMS config not found.'], 404);
        }

        $data = $request->validate([
            'warehouse_code' => $this->warehouseCodeRules(),
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'app_code' => 'nullable|string|max:100',
            'inventory_summary_path' => 'nullable|string|max:255',
            'manual_total_capacity' => 'nullable|numeric|min:0',
            'skip_ssl_verify' => 'sometimes|boolean',
            'description' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouseCode = $data['warehouse_code'];
        if ($warehouseCode !== $config->warehouse_code) {
            return response()->json([
                'success' => false,
                'message' => 'Config warehouse is locked and cannot be changed.',
            ], 422);
        }

        $config->update([
            'name' => $this->buildArrivalStatusWmsName($warehouseCode),
            'base_url' => trim((string) $data['base_url']),
            'api_key' => isset($data['api_key']) && $data['api_key'] !== null ? trim((string) $data['api_key']) : null,
            'app_code' => isset($data['app_code']) && $data['app_code'] !== null ? trim((string) $data['app_code']) : null,
            'inventory_summary_path' => isset($data['inventory_summary_path']) && $data['inventory_summary_path'] !== null
                ? trim((string) $data['inventory_summary_path'])
                : null,
            'manual_total_capacity' => array_key_exists('manual_total_capacity', $data)
                ? ($data['manual_total_capacity'] !== null ? (float) $data['manual_total_capacity'] : null)
                : null,
            'skip_ssl_verify' => (bool) ($data['skip_ssl_verify'] ?? false),
            'description' => isset($data['description']) && $data['description'] !== null ? trim((string) $data['description']) : null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->transformWmsLike($config->fresh()),
        ]);
    }

    public function activateArrivalWms(Request $request, int $id): JsonResponse
    {
        $this->ensureArrivalWmsConfigColumnsReady();

        $config = ArrivalWmsConfig::query()->find($id);
        if (!$config) {
            return response()->json(['success' => false, 'message' => 'Arrival WMS config not found.'], 404);
        }

        $payload = $request->validate([
            'warehouse_code' => ['nullable', 'string', 'max:50', Rule::in($this->warehouseCodes())],
        ]);

        $targetWarehouseCode = $payload['warehouse_code'] ?? $config->warehouse_code;
        if ($targetWarehouseCode && $targetWarehouseCode !== $config->warehouse_code) {
            return response()->json([
                'success' => false,
                'message' => 'Config warehouse mismatch.',
            ], 422);
        }

        $config->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'data' => $this->transformWmsLike($config->fresh()),
        ]);
    }

    private function transformFeishu(FeishuConfig $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'warehouseCode' => $item->warehouse_code,
            'baseUrl' => $item->base_url,
            'appId' => $item->app_id,
            'appSecret' => $item->app_secret,
            'appToken' => $item->app_token,
            'tableId' => $item->table_id,
            'viewId' => $item->view_id,
            'isActive' => (bool) $item->is_active,
            'skipSslVerify' => (bool) $item->skip_ssl_verify,
            'lastSyncAt' => optional($item->last_sync_at)->toDateTimeString(),
        ];
    }

    private function transformArrivalFeishu(ArrivalFeishuConfig $item): array
    {
        $inheritsFromWarehouse = $this->resolveArrivalConfigInheritsFromWarehouse($item);
        $editable = $this->isArrivalConfigEditable($item);

        return [
            'id' => $item->id,
            'name' => $item->name,
            'warehouseCode' => $item->warehouse_code,
            'businessType' => $item->business_type,
            'baseUrl' => $item->base_url,
            'appId' => $item->app_id,
            'appSecret' => $item->app_secret,
            'appToken' => $item->app_token,
            'tableId' => $item->table_id,
            'viewId' => $item->view_id,
            'isActive' => (bool) $item->is_active,
            'skipSslVerify' => (bool) $item->skip_ssl_verify,
            'lastSyncAt' => optional($item->last_sync_at)->toDateTimeString(),
            'inheritsFromWarehouse' => $inheritsFromWarehouse,
            'editable' => $editable,
            'effectiveConfigWarehouse' => $inheritsFromWarehouse ?: $item->warehouse_code,
        ];
    }

    private function transformWmsLike(Model $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'warehouseCode' => $item->warehouse_code,
            'baseUrl' => $item->base_url,
            'apiKey' => $item->api_key,
            'appCode' => $item->app_code,
            'inventorySummaryPath' => $item->inventory_summary_path,
            'manualTotalCapacity' => $item->manual_total_capacity !== null ? (float) $item->manual_total_capacity : null,
            'skipSslVerify' => (bool) $item->skip_ssl_verify,
            'description' => $item->description,
            'isActive' => (bool) $item->is_active,
            'lastSyncAt' => optional($item->last_sync_at)->toDateTimeString(),
        ];
    }

    private function normalizeFeishuPayload(array $data): array
    {
        $appToken = trim((string) ($data['app_token'] ?? ''));
        $tableId = trim((string) ($data['table_id'] ?? ''));
        $viewId = trim((string) ($data['view_id'] ?? ''));

        $parsed = $this->extractBitableInfoFromUrl((string) ($data['base_url'] ?? ''));
        if ($appToken === '' && !empty($parsed['app_token'])) {
            $appToken = $parsed['app_token'];
        }
        if ($tableId === '' && !empty($parsed['table_id'])) {
            $tableId = $parsed['table_id'];
        }
        if ($viewId === '' && !empty($parsed['view_id'])) {
            $viewId = $parsed['view_id'];
        }

        if ($appToken === '' || $tableId === '') {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => '请填写 App Token 和 Table ID，或粘贴包含 table 参数的飞书链接。',
            ], 422));
        }

        $data['app_token'] = $appToken;
        $data['table_id'] = $tableId;
        $data['view_id'] = $viewId !== '' ? $viewId : null;

        return $data;
    }

    private function extractBitableInfoFromUrl(string $url): array
    {
        $parsed = [
            'app_token' => null,
            'table_id' => null,
            'view_id' => null,
        ];

        if ($url === '') {
            return $parsed;
        }

        if (preg_match('#/base/([A-Za-z0-9_-]+)#', $url, $matches)) {
            $parsed['app_token'] = $matches[1];
        }

        $query = parse_url($url, PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            parse_str($query, $params);
            if (!empty($params['table']) && is_string($params['table'])) {
                $parsed['table_id'] = $params['table'];
            }
            if (!empty($params['table_id']) && is_string($params['table_id'])) {
                $parsed['table_id'] = $params['table_id'];
            }
            if (!empty($params['view']) && is_string($params['view'])) {
                $parsed['view_id'] = $params['view'];
            }
            if (!empty($params['view_id']) && is_string($params['view_id'])) {
                $parsed['view_id'] = $params['view_id'];
            }
        }

        return $parsed;
    }

    private function ensureFixedConfigsExist(): void
    {
        foreach ($this->warehouseCodes() as $warehouseCode) {
            $this->ensureFixedCapacityFeishuConfig($warehouseCode);
            $this->ensureFixedCapacityWmsConfig($warehouseCode);
            $this->ensureFixedArrivalFeishuConfig($warehouseCode, self::ARRIVAL_TYPE_RETURN_PLAN);
            $this->ensureFixedArrivalFeishuConfig($warehouseCode, self::ARRIVAL_TYPE_STATUS);
            $this->ensureFixedArrivalWmsConfig($warehouseCode);
        }

        $this->syncReturnPlanInheritedConfigsFromWuhan();
    }

    private function ensureFixedCapacityFeishuConfig(string $warehouseCode): void
    {
        $primary = FeishuConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->orderBy('id')
            ->first();

        if (!$primary) {
            FeishuConfig::query()->create([
                'name' => $this->buildCapacityFeishuName($warehouseCode),
                'warehouse_code' => $warehouseCode,
                'base_url' => 'https://open.feishu.cn',
                'app_id' => "placeholder_{$warehouseCode}",
                'app_secret' => "placeholder_secret_{$warehouseCode}",
                'app_token' => "placeholder_token_{$warehouseCode}",
                'table_id' => "placeholder_table_{$warehouseCode}",
                'view_id' => null,
                'skip_ssl_verify' => false,
                'is_active' => true,
            ]);
            return;
        }

        FeishuConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('id', '!=', $primary->id)
            ->delete();

        $primary->update([
            'name' => $this->buildCapacityFeishuName($warehouseCode),
            'is_active' => true,
        ]);
    }

    private function ensureFixedCapacityWmsConfig(string $warehouseCode): void
    {
        $primary = WmsConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->orderBy('id')
            ->first();

        if (!$primary) {
            WmsConfig::query()->create([
                'name' => $this->buildCapacityWmsName($warehouseCode),
                'warehouse_code' => $warehouseCode,
                'base_url' => 'https://wms.example.com',
                'api_key' => "placeholder_key_{$warehouseCode}",
                'app_code' => "{$warehouseCode}_wms_app",
                'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                'manual_total_capacity' => null,
                'skip_ssl_verify' => false,
                'description' => '请填写真实连接参数。',
                'is_active' => true,
            ]);
            return;
        }

        WmsConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('id', '!=', $primary->id)
            ->delete();

        $primary->update([
            'name' => $this->buildCapacityWmsName($warehouseCode),
            'is_active' => true,
        ]);
    }

    private function ensureFixedArrivalFeishuConfig(string $warehouseCode, string $businessType): void
    {
        $primary = ArrivalFeishuConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('business_type', $businessType)
            ->orderBy('id')
            ->first();

        if (!$primary) {
            ArrivalFeishuConfig::query()->create([
                'name' => $this->buildArrivalFeishuName($warehouseCode, $businessType),
                'warehouse_code' => $warehouseCode,
                'business_type' => $businessType,
                'base_url' => 'https://open.feishu.cn',
                'app_id' => "placeholder_{$businessType}_{$warehouseCode}",
                'app_secret' => "placeholder_{$businessType}_secret_{$warehouseCode}",
                'app_token' => "placeholder_{$businessType}_token_{$warehouseCode}",
                'table_id' => "placeholder_{$businessType}_table_{$warehouseCode}",
                'view_id' => null,
                'skip_ssl_verify' => false,
                'is_active' => true,
            ]);
            return;
        }

        ArrivalFeishuConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('business_type', $businessType)
            ->where('id', '!=', $primary->id)
            ->delete();

        $primary->update([
            'name' => $this->buildArrivalFeishuName($warehouseCode, $businessType),
            'is_active' => true,
        ]);
    }

    private function ensureFixedArrivalWmsConfig(string $warehouseCode): void
    {
        $primary = ArrivalWmsConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->orderBy('id')
            ->first();

        if (!$primary) {
            ArrivalWmsConfig::query()->create([
                'name' => $this->buildArrivalStatusWmsName($warehouseCode),
                'warehouse_code' => $warehouseCode,
                'base_url' => 'https://wms.example.com',
                'api_key' => "placeholder_arrival_key_{$warehouseCode}",
                'app_code' => "{$warehouseCode}_arrival_wms_app",
                'inventory_summary_path' => '/api/wms/report/location/inventory/get_inventory_summary',
                'manual_total_capacity' => null,
                'skip_ssl_verify' => false,
                'description' => '请填写真实连接参数。',
                'is_active' => true,
            ]);
            return;
        }

        ArrivalWmsConfig::query()
            ->where('warehouse_code', $warehouseCode)
            ->where('id', '!=', $primary->id)
            ->delete();

        $primary->update([
            'name' => $this->buildArrivalStatusWmsName($warehouseCode),
            'is_active' => true,
        ]);
    }

    private function buildActiveConfigMapByWarehouse(Collection $configs): array
    {
        $map = [];
        foreach ($configs as $item) {
            $warehouseCode = (string) ($item->warehouse_code ?? '');
            if ($warehouseCode === '' || isset($map[$warehouseCode])) {
                continue;
            }
            $map[$warehouseCode] = $item->id;
        }
        return $map;
    }

    private function guardReturnPlanInheritedWrite(string $warehouseCode, string $businessType): ?JsonResponse
    {
        if (
            $businessType === self::ARRIVAL_TYPE_RETURN_PLAN
            && in_array($warehouseCode, self::RETURN_PLAN_INHERITED_WAREHOUSES, true)
        ) {
            return response()->json([
                'success' => false,
                'message' => '黄冈/天门回货计划-飞书配置继承武汉仓，不支持单独保存或设为生效。',
            ], 422);
        }

        return null;
    }

    private function resolveArrivalConfigInheritsFromWarehouse(ArrivalFeishuConfig $item): ?string
    {
        if (
            $item->business_type === self::ARRIVAL_TYPE_RETURN_PLAN
            && in_array($item->warehouse_code, self::RETURN_PLAN_INHERITED_WAREHOUSES, true)
        ) {
            return self::RETURN_PLAN_MASTER_WAREHOUSE;
        }

        return null;
    }

    private function isArrivalConfigEditable(ArrivalFeishuConfig $item): bool
    {
        if (
            $item->business_type === self::ARRIVAL_TYPE_RETURN_PLAN
            && in_array($item->warehouse_code, self::RETURN_PLAN_INHERITED_WAREHOUSES, true)
        ) {
            return false;
        }

        return true;
    }

    private function syncReturnPlanInheritedConfigsFromWuhan(): void
    {
        $master = ArrivalFeishuConfig::query()
            ->where('warehouse_code', self::RETURN_PLAN_MASTER_WAREHOUSE)
            ->where('business_type', self::ARRIVAL_TYPE_RETURN_PLAN)
            ->where('is_active', true)
            ->first()
            ?? ArrivalFeishuConfig::query()
                ->where('warehouse_code', self::RETURN_PLAN_MASTER_WAREHOUSE)
                ->where('business_type', self::ARRIVAL_TYPE_RETURN_PLAN)
                ->orderBy('id')
                ->first();

        if (!$master || !$this->isArrivalConfigSyncReady($master)) {
            return;
        }

        foreach (self::RETURN_PLAN_INHERITED_WAREHOUSES as $warehouseCode) {
            $target = ArrivalFeishuConfig::query()
                ->where('warehouse_code', $warehouseCode)
                ->where('business_type', self::ARRIVAL_TYPE_RETURN_PLAN)
                ->orderBy('id')
                ->first();

            if (!$target) {
                continue;
            }

            $target->update([
                'base_url' => $master->base_url,
                'app_id' => $master->app_id,
                'app_secret' => $master->app_secret,
                'app_token' => $master->app_token,
                'table_id' => $master->table_id,
                'view_id' => $master->view_id,
                'skip_ssl_verify' => (bool) $master->skip_ssl_verify,
            ]);
        }
    }

    private function isArrivalConfigSyncReady(?ArrivalFeishuConfig $config): bool
    {
        if (!$config) {
            return false;
        }

        if (
            trim((string) $config->base_url) === ''
            || trim((string) $config->app_id) === ''
            || trim((string) $config->app_secret) === ''
            || trim((string) $config->app_token) === ''
            || trim((string) $config->table_id) === ''
        ) {
            return false;
        }

        return !$this->looksLikePlaceholderArrivalConfig($config);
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

    private function warehouseCodes(): array
    {
        return array_keys(self::WAREHOUSE_LABELS);
    }

    private function warehouseCodeRules(): array
    {
        return [
            'required',
            'string',
            'max:50',
            Rule::in($this->warehouseCodes()),
            'exists:warehouses,code',
        ];
    }

    private function arrivalBusinessTypes(): array
    {
        return [self::ARRIVAL_TYPE_RETURN_PLAN, self::ARRIVAL_TYPE_STATUS];
    }

    private function buildCapacityFeishuName(string $warehouseCode): string
    {
        return (self::WAREHOUSE_LABELS[$warehouseCode] ?? $warehouseCode) . '库容-飞书';
    }

    private function buildCapacityWmsName(string $warehouseCode): string
    {
        return (self::WAREHOUSE_LABELS[$warehouseCode] ?? $warehouseCode) . '库容-WMS';
    }

    private function buildArrivalFeishuName(string $warehouseCode, string $businessType): string
    {
        $suffix = $businessType === self::ARRIVAL_TYPE_STATUS ? '到货情况-飞书' : '回货计划-飞书';

        return (self::WAREHOUSE_LABELS[$warehouseCode] ?? $warehouseCode) . $suffix;
    }

    private function buildArrivalStatusWmsName(string $warehouseCode): string
    {
        return (self::WAREHOUSE_LABELS[$warehouseCode] ?? $warehouseCode) . '到货情况-WMS';
    }

    private function ensureFeishuConfigColumnsReady(): void
    {
        $requiredColumns = [
            'warehouse_code',
            'view_id',
            'skip_ssl_verify',
        ];

        $missingColumns = array_values(array_filter(
            $requiredColumns,
            fn (string $column): bool => !Schema::hasColumn('feishu_configs', $column)
        ));

        if ($missingColumns === []) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'feishu_configs is missing columns: ' . implode(', ', $missingColumns) . '. Run php artisan migrate first.',
        ], 500));
    }

    private function ensureArrivalFeishuConfigColumnsReady(): void
    {
        $requiredColumns = [
            'warehouse_code',
            'business_type',
            'view_id',
            'skip_ssl_verify',
        ];

        $missingColumns = array_values(array_filter(
            $requiredColumns,
            fn (string $column): bool => !Schema::hasColumn('arrival_feishu_configs', $column)
        ));

        if ($missingColumns === []) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'arrival_feishu_configs is missing columns: ' . implode(', ', $missingColumns) . '. Run php artisan migrate first.',
        ], 500));
    }

    private function ensureWmsConfigColumnsReady(): void
    {
        $requiredColumns = [
            'warehouse_code',
            'app_code',
            'inventory_summary_path',
            'manual_total_capacity',
            'skip_ssl_verify',
        ];

        $missingColumns = array_values(array_filter(
            $requiredColumns,
            fn (string $column): bool => !Schema::hasColumn('wms_configs', $column)
        ));

        if ($missingColumns === []) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'wms_configs is missing columns: ' . implode(', ', $missingColumns) . '. Run php artisan migrate first.',
        ], 500));
    }

    private function ensureArrivalWmsConfigColumnsReady(): void
    {
        $requiredColumns = [
            'warehouse_code',
            'app_code',
            'inventory_summary_path',
            'manual_total_capacity',
            'skip_ssl_verify',
        ];

        $missingColumns = array_values(array_filter(
            $requiredColumns,
            fn (string $column): bool => !Schema::hasColumn('arrival_wms_configs', $column)
        ));

        if ($missingColumns === []) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'arrival_wms_configs is missing columns: ' . implode(', ', $missingColumns) . '. Run php artisan migrate first.',
        ], 500));
    }
}


