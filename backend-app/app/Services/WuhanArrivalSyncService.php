<?php

namespace App\Services;

use App\Models\ArrivalFeishuConfig;
use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

class WuhanArrivalSyncService
{
    public function sync(ArrivalFeishuConfig $config, string $warehouseCode = 'wuhan'): array
    {
        [$baseUrl, $appToken, $tableId, $viewId] = $this->resolveConnectionParams($config);
        $skipSslVerify = (bool) $config->skip_ssl_verify;

        $token = $this->getTenantAccessToken($baseUrl, (string) $config->app_id, (string) $config->app_secret, $skipSslVerify);
        $records = $this->getBitableRecords($baseUrl, $appToken, $tableId, $viewId, $token, $skipSslVerify);

        $rows = [];
        $skipped = 0;

        foreach ($records as $index => $record) {
            $mapped = $this->mapRecord($record, $index, $warehouseCode);
            if ($mapped === null) {
                $skipped++;
                continue;
            }
            $rows[] = $mapped;
        }

        return [
            'rows' => $rows,
            'totalRecords' => count($records),
            'acceptedRecords' => count($rows),
            'skippedRecords' => $skipped,
        ];
    }

    private function mapRecord(array $record, int $index, string $warehouseCode): ?array
    {
        $fields = is_array($record['fields'] ?? null) ? $record['fields'] : [];
        if ($fields === []) {
            return null;
        }

        $snapshotDate = $this->extractSnapshotDate($fields) ?: now('Asia/Shanghai')->toDateString();

        $sourceRecordId = trim((string) ($record['record_id'] ?? ''));
        if ($sourceRecordId === '') {
            $sourceRecordId = 'arrival-row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $productCode = $this->toText($this->pickField($fields, [
            '商品编码', 'SKU', '货品编码', '产品编码', 'productCode', 'Product Code',
        ], ''));
        if ($productCode === '') {
            $productCode = $sourceRecordId;
        }

        $planAliases = $this->resolvePlanAliasesByWarehouse($warehouseCode);
        $planVolumeAliases = $this->resolvePlanVolumeAliasesByWarehouse($warehouseCode);
        $actualQuantityAliases = $this->resolveActualQuantityAliasesByWarehouse($warehouseCode);
        $actualVolumeAliases = $this->resolveActualVolumeAliasesByWarehouse($warehouseCode);

        $planQuantity = $this->toNumber($this->pickField($fields, $planAliases, 0));
        $planVolume = $this->toNumber($this->pickField($fields, $planVolumeAliases, 0));
        $actualQuantity = $this->toNumber($this->pickField($fields, $actualQuantityAliases, 0));
        $actualVolume = $this->toNumber($this->pickField($fields, $actualVolumeAliases, 0));

        $boxVolume = $this->toNumber($this->pickField($fields, ['箱体积', '单箱体积', '箱方数', 'boxVolume'], 0));
        $boxQuantity = $this->toNumber($this->pickField($fields, ['箱含量', '每箱件数', 'boxQuantity'], 0));
        if ($boxVolume > 0 && $boxQuantity > 0) {
            if ($planVolume <= 0 && $planQuantity > 0) {
                $planVolume = round(($planQuantity / $boxQuantity) * $boxVolume, 6);
            }
            if ($actualVolume <= 0 && $actualQuantity > 0) {
                $actualVolume = round(($actualQuantity / $boxQuantity) * $boxVolume, 6);
            }
        }

        return [
            'sourceRecordId' => $sourceRecordId,
            'snapshotDate' => $snapshotDate,
            'productCode' => $productCode,
            'department' => $this->toText($this->pickField($fields, [
                '部门', '商品部门', 'Department', 'department',
            ], '')),
            'planQuantity' => $planQuantity,
            'planVolume' => $planVolume,
            'actualQuantity' => $actualQuantity,
            'actualVolume' => $actualVolume,
            'rawFields' => $fields,
        ];
    }

    private function resolvePlanAliasesByWarehouse(string $warehouseCode): array
    {
        $code = strtolower(trim($warehouseCode));
        $common = ['计划数量', '计划件数', '回货计划数量', 'Plan Quantity', 'planQuantity'];

        if ($code === 'huanggang') {
            return array_merge(['黄冈仓-计划', '黄冈仓计划', '黄冈-计划', 'Huanggang-计划', 'Huanggang计划'], $common);
        }

        if ($code === 'tianmen') {
            return array_merge(['天门仓-计划', '天门仓计划', '天门-计划', 'Tianmen-计划', 'Tianmen计划'], $common);
        }

        return array_merge(['武汉仓-计划', '武汉仓计划', '武汉-计划', 'Wuhan-计划', 'Wuhan计划'], $common);
    }

    private function resolvePlanVolumeAliasesByWarehouse(string $warehouseCode): array
    {
        $code = strtolower(trim($warehouseCode));
        $common = ['计划方数', '计划体积', '计划方量', 'Plan Volume', 'planVolume', '计划总体积'];

        if ($code === 'huanggang') {
            return array_merge(['黄冈仓计划体积', '黄冈仓-计划体积', '黄冈计划体积'], $common);
        }

        if ($code === 'tianmen') {
            return array_merge(['天门仓计划体积', '天门仓-计划体积', '天门计划体积'], $common);
        }

        return array_merge(['武汉仓计划体积', '武汉仓-计划体积', '武汉计划体积'], $common);
    }

    private function resolveActualQuantityAliasesByWarehouse(string $warehouseCode): array
    {
        $code = strtolower(trim($warehouseCode));
        $common = ['实际数量', '到货数量', '实际件数', 'Actual Quantity', 'actualQuantity'];

        if ($code === 'huanggang') {
            return array_merge(['黄冈交货', '黄冈仓交货', '黄冈到货'], $common);
        }

        if ($code === 'tianmen') {
            return array_merge(['天门交货', '天门仓交货', '天门到货'], $common);
        }

        return array_merge(['武汉交货', '武汉仓交货', '武汉到货'], $common);
    }

    private function resolveActualVolumeAliasesByWarehouse(string $warehouseCode): array
    {
        $code = strtolower(trim($warehouseCode));
        $common = ['实际方数', '实际体积', '到货方量', 'Actual Volume', 'actualVolume'];

        if ($code === 'huanggang') {
            return array_merge(['黄冈交货体积', '黄冈仓交货体积', '黄冈到货方数'], $common);
        }

        if ($code === 'tianmen') {
            return array_merge(['天门交货体积', '天门仓交货体积', '天门到货方数'], $common);
        }

        return array_merge(['武汉交货体积', '武汉仓交货体积', '武汉到货方数'], $common);
    }

    private function extractSnapshotDate(array $fields): ?string
    {
        $dateField = $this->pickField($fields, [
            '日期', '业务日期', '到货日期', 'Date', 'date',
        ], null);

        $parsed = $this->toDateTimeImmutable($dateField);
        return $parsed ? $parsed->format('Y-m-d') : null;
    }

    private function getTenantAccessToken(string $baseUrl, string $appId, string $appSecret, bool $skipSslVerify): string
    {
        $url = rtrim($baseUrl, '/') . '/open-apis/auth/v3/tenant_access_token/internal';
        $response = $this->httpClient($skipSslVerify)->timeout(20)->post($url, [
            'app_id' => $appId,
            'app_secret' => $appSecret,
        ]);

        if (!$response->ok()) {
            throw new \RuntimeException('Failed to get Feishu tenant token: HTTP ' . $response->status());
        }

        $json = $response->json();
        if (($json['code'] ?? -1) !== 0 || empty($json['tenant_access_token'])) {
            throw new \RuntimeException('Failed to get Feishu tenant token: ' . $this->stringifyError($json['msg'] ?? 'unknown error'));
        }

        return (string) $json['tenant_access_token'];
    }

    private function getBitableRecords(
        string $baseUrl,
        string $appToken,
        string $tableId,
        ?string $viewId,
        string $token,
        bool $skipSslVerify
    ): array {
        $apiPath = sprintf('%s/open-apis/bitable/v1/apps/%s/tables/%s/records', rtrim($baseUrl, '/'), $appToken, $tableId);
        $allItems = [];
        $pageToken = null;
        $hasMore = true;

        while ($hasMore) {
            $query = ['page_size' => 500, 'page_token' => $pageToken];
            if (!empty($viewId)) {
                $query['view_id'] = $viewId;
            }

            $response = $this->httpClient($skipSslVerify)
                ->timeout(30)
                ->withHeaders(['Authorization' => 'Bearer ' . $token])
                ->get($apiPath, $query);

            if (!$response->ok()) {
                throw new \RuntimeException('Failed to fetch Feishu bitable records: HTTP ' . $response->status());
            }

            $json = $response->json();
            if (($json['code'] ?? -1) !== 0) {
                throw new \RuntimeException('Failed to fetch Feishu bitable records: ' . $this->stringifyError($json['msg'] ?? 'unknown error'));
            }

            foreach (($json['data']['items'] ?? []) as $item) {
                if (is_array($item)) {
                    $allItems[] = $item;
                }
            }

            $hasMore = (bool) ($json['data']['has_more'] ?? false);
            $pageToken = $json['data']['page_token'] ?? null;
            if (!$pageToken) {
                $hasMore = false;
            }
        }

        return $allItems;
    }

    private function resolveConnectionParams(ArrivalFeishuConfig $config): array
    {
        $rawBaseUrl = trim((string) $config->base_url);
        $normalizedBaseUrl = $this->normalizeOpenApiBaseUrl($rawBaseUrl);

        $appToken = trim((string) ($config->app_token ?? ''));
        $tableId = trim((string) ($config->table_id ?? ''));
        $viewId = trim((string) ($config->view_id ?? ''));

        if ($rawBaseUrl !== '') {
            $parsed = $this->extractBitableInfoFromUrl($rawBaseUrl);
            if ($appToken === '' && !empty($parsed['appToken'])) {
                $appToken = $parsed['appToken'];
            }
            if ($tableId === '' && !empty($parsed['tableId'])) {
                $tableId = $parsed['tableId'];
            }
            if ($viewId === '' && !empty($parsed['viewId'])) {
                $viewId = $parsed['viewId'];
            }
        }

        if ($appToken === '' || $tableId === '') {
            throw new \RuntimeException('Arrival Feishu config missing app_token or table_id');
        }

        return [$normalizedBaseUrl, $appToken, $tableId, $viewId !== '' ? $viewId : null];
    }

    private function normalizeOpenApiBaseUrl(string $rawUrl): string
    {
        $raw = trim($rawUrl);
        if ($raw === '') {
            return 'https://open.feishu.cn';
        }
        if (!preg_match('#^https?://#i', $raw)) {
            $raw = 'https://' . $raw;
        }

        $parts = parse_url($raw);
        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '') {
            return 'https://open.feishu.cn';
        }
        if ($host === 'open.feishu.cn' || $host === 'open.larksuite.com') {
            return $scheme . '://' . $host;
        }
        if ($host === 'feishu.cn' || str_ends_with($host, '.feishu.cn')) {
            return 'https://open.feishu.cn';
        }
        if ($host === 'larksuite.com' || str_ends_with($host, '.larksuite.com')) {
            return 'https://open.larksuite.com';
        }
        return $scheme . '://' . $host;
    }

    private function extractBitableInfoFromUrl(string $url): array
    {
        $result = ['appToken' => null, 'tableId' => null, 'viewId' => null];
        if (preg_match('#/base/([A-Za-z0-9_-]+)#', $url, $matches)) {
            $result['appToken'] = $matches[1];
        }

        $query = parse_url($url, PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            parse_str($query, $params);
            if (!empty($params['table']) && is_string($params['table'])) {
                $result['tableId'] = $params['table'];
            }
            if (!empty($params['table_id']) && is_string($params['table_id'])) {
                $result['tableId'] = $params['table_id'];
            }
            if (!empty($params['view']) && is_string($params['view'])) {
                $result['viewId'] = $params['view'];
            }
            if (!empty($params['view_id']) && is_string($params['view_id'])) {
                $result['viewId'] = $params['view_id'];
            }
        }

        return $result;
    }

    private function pickField(array $fields, array $aliases, $default = null)
    {
        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $fields)) {
                return $fields[$alias];
            }
        }

        $normalized = [];
        foreach ($fields as $key => $value) {
            $norm = $this->normalizeKey((string) $key);
            if ($norm !== '' && !array_key_exists($norm, $normalized)) {
                $normalized[$norm] = $value;
            }
        }

        foreach ($aliases as $alias) {
            $normAlias = $this->normalizeKey((string) $alias);
            if (array_key_exists($normAlias, $normalized)) {
                return $normalized[$normAlias];
            }
        }

        return $default;
    }

    private function normalizeKey(string $value): string
    {
        $normalized = mb_strtolower(trim($value));
        return str_replace([' ', '_', '-', ':', '.', ',', '，', '。', '(', ')', '[', ']', '{', '}', '（', '）'], '', $normalized);
    }

    private function toNumber($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $parsed = $this->toNumber($item);
                if ($parsed !== 0.0) {
                    return $parsed;
                }
            }
            return 0.0;
        }

        if (is_numeric($value)) {
            return round((float) $value, 6);
        }

        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        $text = str_replace(',', '', trim((string) $value));
        if ($text !== '' && preg_match('/[-+]?\d+(?:\.\d+)?/', $text, $matches)) {
            return round((float) $matches[0], 6);
        }

        return 0.0;
    }

    private function toText($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value) || is_numeric($value) || is_bool($value)) {
            return trim((string) $value);
        }

        if (is_array($value)) {
            if ($value === []) {
                return '';
            }

            $first = $value[0] ?? null;
            if (is_scalar($first)) {
                return trim((string) $first);
            }

            if (is_array($first)) {
                foreach (['text', 'name', 'value'] as $key) {
                    if (!empty($first[$key]) && (is_string($first[$key]) || is_numeric($first[$key]))) {
                        return trim((string) $first[$key]);
                    }
                }
            }
        }

        return trim((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function toDateTimeImmutable($value): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $parsed = $this->toDateTimeImmutable($item);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
            return null;
        }

        if (is_numeric($value)) {
            $raw = trim((string) $value);
            if (preg_match('/^\d{13}$/', $raw)) {
                return (new DateTimeImmutable())->setTimestamp((int) floor(((int) $raw) / 1000));
            }
            if (preg_match('/^\d{10}$/', $raw)) {
                return (new DateTimeImmutable())->setTimestamp((int) $raw);
            }
        }

        if (!is_string($value)) {
            return null;
        }

        $raw = trim($value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{13}$/', $raw)) {
            return (new DateTimeImmutable())->setTimestamp((int) floor(((int) $raw) / 1000));
        }
        if (preg_match('/^\d{10}$/', $raw)) {
            return (new DateTimeImmutable())->setTimestamp((int) $raw);
        }

        try {
            return new DateTimeImmutable($raw);
        } catch (Throwable) {
            return null;
        }
    }

    private function httpClient(bool $skipSslVerify)
    {
        return $skipSslVerify ? Http::withoutVerifying() : Http::withOptions([]);
    }

    private function stringifyError($value): string
    {
        if (is_scalar($value)) {
            return (string) $value;
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'unknown error';
        }
        return 'unknown error';
    }
}
