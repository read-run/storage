<?php

namespace App\Services;

use App\Models\FeishuConfig;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FeishuSyncService
{
    public function sync(FeishuConfig $config, string $warehouseCode): array
    {
        [$baseUrl, $appToken, $tableId, $viewId] = $this->resolveConnectionParams($config);
        $skipSslVerify = (bool) $config->skip_ssl_verify;

        $token = $this->getTenantAccessToken($baseUrl, $config->app_id, $config->app_secret, $skipSslVerify);
        $records = $this->getBitableRecords($baseUrl, $appToken, $tableId, $viewId, $token, $skipSslVerify);
        $rawRows = array_map(fn (array $record) => $this->extractRawRow($record), $records);
        $rows = array_map(fn (array $record) => $this->normalizeRecord($record), $records);

        $mappingMode = 'sku_detail';
        $mappingMeta = [
            'selectedDate' => null,
            'targetDate' => null,
            'dateRule' => null,
            'fieldHits' => [],
            'dateFallback' => false,
            'tMinusOneMissing' => false,
        ];
        $wuhanRows = $this->buildWuhanSnapshotRows($rawRows, $warehouseCode);
        $huanggangRows = $this->buildHuanggangSnapshotRows($rawRows, $warehouseCode);
        $tianmenRows = $this->buildTianmenSnapshotRows($rawRows, $warehouseCode);
        $snapshotRows = $wuhanRows !== []
            ? $wuhanRows
            : ($huanggangRows !== [] ? $huanggangRows : $tianmenRows);
        if ($snapshotRows !== []) {
            $availableDates = array_values(array_unique(array_map(
                static fn (array $row): string => (string) ($row['snapshotDate'] ?? ''),
                $snapshotRows
            )));
            $availableDates = array_values(array_filter($availableDates, static fn (string $date): bool => $date !== ''));
            rsort($availableDates);
            $mappingMeta['availableDates'] = $availableDates;
        }

        $warehouseFieldMap = $this->getWarehouseFieldMap($warehouseCode);
        if (!$warehouseFieldMap) {
            return [
                'items' => [],
                'summary' => ['totalPlanVolume' => 0, 'totalActualVolume' => 0, 'totalOverReceive' => 0, 'productCount' => 0],
                'totalRecords' => count($rows),
                'mappingMode' => $mappingMode,
                'mappingMeta' => $mappingMeta,
                'wuhanRows' => $wuhanRows,
                'huanggangRows' => $huanggangRows,
                'tianmenRows' => $tianmenRows,
            ];
        }

        $items = $this->mapSkuDetailItems($rows, $warehouseFieldMap);
        if ($items === [] && $rawRows !== []) {
            $fallback = $this->tryBuildSummaryFallbackItem($rawRows, $warehouseCode);
            $items = $fallback['items'];
            $mappingMode = 'summary_fallback';
            $mappingMeta = $fallback['mappingMeta'];
        }

        return [
            'items' => $items,
            'summary' => [
                'totalPlanVolume' => round(array_sum(array_column($items, 'planVolume')), 2),
                'totalActualVolume' => round(array_sum(array_column($items, 'actualVolume')), 2),
                'totalOverReceive' => round(array_sum(array_column($items, 'overReceive')), 2),
                'productCount' => count($items),
            ],
            'totalRecords' => count($rows),
            'mappingMode' => $mappingMode,
            'mappingMeta' => $mappingMeta,
            'wuhanRows' => $wuhanRows,
            'huanggangRows' => $huanggangRows,
            'tianmenRows' => $tianmenRows,
        ];
    }

    private function buildWuhanSnapshotRows(array $rawRows, string $warehouseCode): array
    {
        if (strtolower(trim($warehouseCode)) !== 'wuhan') {
            return [];
        }

        $rows = [];
        foreach ($rawRows as $index => $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            if ($fields === []) {
                continue;
            }

            $dateField = $this->parseRowDate($fields);
            if (!($dateField['date'] instanceof DateTimeImmutable)) {
                continue;
            }

            $snapshotDate = $this->formatShanghaiDate($dateField['date']);
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['id'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }

            $rows[] = [
                'sourceRecordId' => $sourceRecordId,
                'snapshotDate' => $snapshotDate,
                'rawFields' => $fields,
            ];
        }

        return $rows;
    }

    private function buildHuanggangSnapshotRows(array $rawRows, string $warehouseCode): array
    {
        if (strtolower(trim($warehouseCode)) !== 'huanggang') {
            return [];
        }

        $rows = [];
        foreach ($rawRows as $index => $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            if ($fields === []) {
                continue;
            }

            $dateField = $this->parseRowDate($fields);
            if (!($dateField['date'] instanceof DateTimeImmutable)) {
                continue;
            }

            $snapshotDate = $this->formatShanghaiDate($dateField['date']);
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['id'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }

            $rows[] = [
                'sourceRecordId' => $sourceRecordId,
                'snapshotDate' => $snapshotDate,
                'rawFields' => $fields,
            ];
        }

        return $rows;
    }

    private function buildTianmenSnapshotRows(array $rawRows, string $warehouseCode): array
    {
        if (strtolower(trim($warehouseCode)) !== 'tianmen') {
            return [];
        }

        $rows = [];
        foreach ($rawRows as $index => $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            if ($fields === []) {
                continue;
            }

            $dateField = $this->parseRowDate($fields);
            if (!($dateField['date'] instanceof DateTimeImmutable)) {
                continue;
            }

            $storedField = $this->pickRowField($fields, ['已存方数', '楼库已用', 'storedVolume']);
            $remainField = $this->pickRowField($fields, ['剩余库位', '剩余库位数', 'remainSlot']);
            $storedVolume = $this->toNullableNumber($storedField['value']) ?? 0.0;
            $remainSlot = $this->toNullableNumber($remainField['value']) ?? 0.0;
            $snapshotDate = $this->formatShanghaiDate($dateField['date']);
            if (!$snapshotDate) {
                continue;
            }

            $sourceRecordId = trim((string) ($row['id'] ?? ''));
            if ($sourceRecordId === '') {
                $sourceRecordId = 'row-' . ($index + 1) . '-' . md5($snapshotDate . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }

            $rows[] = [
                'sourceRecordId' => $sourceRecordId,
                'snapshotDate' => $snapshotDate,
                'storedVolume' => round($storedVolume, 6),
                'remainSlot' => round($remainSlot, 6),
                'rawFields' => $fields,
            ];
        }

        return $rows;
    }

    private function mapSkuDetailItems(array $rows, array $warehouseFieldMap): array
    {
        $items = [];
        foreach ($rows as $row) {
            $planQty = $row[$warehouseFieldMap['plan']] ?? 0;
            $actualQty = $row[$warehouseFieldMap['actual']] ?? 0;
            $planVol = $row[$warehouseFieldMap['planVolume']] ?? 0;
            $actualVol = $row[$warehouseFieldMap['actualVolume']] ?? 0;
            $overReceive = $row[$warehouseFieldMap['overReceive']] ?? ($actualVol - $planVol);
            if ($planQty == 0 && $actualQty == 0 && $planVol == 0 && $actualVol == 0) {
                continue;
            }
            $items[] = [
                'id' => $row['id'] ?? null,
                'productCode' => $row['productCode'] ?? '',
                'department' => $row['department'] ?? '',
                'planQuantity' => $planQty,
                'actualQuantity' => $actualQty,
                'planVolume' => $planVol,
                'actualVolume' => $actualVol,
                'overReceive' => $overReceive,
                'boxQuantity' => $row['boxQuantity'] ?? 0,
                'boxVolume' => $row['boxVolume'] ?? 0,
                'snapshotDate' => now()->toDateString(),
                'syncSource' => 'feishu',
            ];
        }
        return $items;
    }

    private function tryBuildSummaryFallbackItem(array $rawRows, string $warehouseCode): array
    {
        $isTianmen = strtolower(trim($warehouseCode)) === 'tianmen';
        $selection = $isTianmen ? $this->selectSummaryRowForTianmenTMinusOne($rawRows) : [
            'selected' => $this->selectSummaryRow($rawRows),
            'targetDate' => null,
            'dateRule' => 'latest_valid',
            'tMinusOneMissing' => false,
        ];

        $selected = $selection['selected'] ?? null;
        $meta = [
            'selectedDate' => null,
            'targetDate' => $selection['targetDate'] ?? null,
            'dateRule' => $selection['dateRule'] ?? null,
            'fieldHits' => [],
            'dateFallback' => false,
            'tMinusOneMissing' => (bool) ($selection['tMinusOneMissing'] ?? false),
        ];
        if ($selected === null) {
            return ['items' => [], 'mappingMeta' => $meta];
        }

        $m = $this->inspectSummaryRowMetrics($selected['fields']);
        $actual = max((float) ($m['actualVolume'] ?? 0), 0);
        $slot = max((float) ($m['remainSlot'] ?? 0), 0);
        $remain = max((float) ($m['remainVolume'] ?? 0), 0);
        $sku = max((float) ($m['skuCount'] ?? 0), 0);

        if ($isTianmen) {
            $plan = $actual + $slot;
            $ok = $actual > 0 || $slot > 0;
            $meta['selectedDate'] = $this->formatShanghaiDate($selected['date'] ?? null);
            $meta['fieldHits'] = [
                'date' => $selected['dateHit'] ?? null,
                'actualVolume' => $m['actualVolumeHit'] ?? null,
                'remainSlot' => $m['remainSlotHit'] ?? null,
            ];
        } else {
            $cap = $m['totalCapacity'];
            if ($actual > 0 && $remain > 0) {
                $cap = $actual + $remain;
            }
            $plan = max((float) ($cap ?? $actual), 0);
            $ok = $actual > 0 || $remain > 0 || $plan > 0 || $sku > 0;
            $meta['selectedDate'] = $selected['date']?->format('Y-m-d H:i:s');
            $meta['fieldHits'] = [
                'date' => $selected['dateHit'] ?? null,
                'actualVolume' => $m['actualVolumeHit'] ?? null,
                'remainVolume' => $m['remainVolumeHit'] ?? null,
            ];
        }
        $meta['dateFallback'] = (bool) ($selected['dateFallback'] ?? false);

        if (!$ok) {
            return ['items' => [], 'mappingMeta' => $meta];
        }

        $summaryCode = (strtoupper(trim($warehouseCode)) ?: 'WAREHOUSE') . '-SUMMARY';
        return [
            'items' => [[
                'id' => $selected['id'],
                'productCode' => $summaryCode,
                'department' => 'Inventory Summary',
                'planQuantity' => $sku,
                'actualQuantity' => $sku,
                'planVolume' => round($plan, 6),
                'actualVolume' => round($actual, 6),
                'overReceive' => 0.0,
                'boxQuantity' => 0.0,
                'boxVolume' => 0.0,
                'snapshotDate' => $isTianmen ? ($meta['targetDate'] ?? now()->toDateString()) : now()->toDateString(),
                'syncSource' => 'feishu',
            ]],
            'mappingMeta' => $meta,
        ];
    }

    private function selectSummaryRow(array $rawRows): ?array
    {
        if ($rawRows === []) {
            return null;
        }
        $bestValid = null;
        $bestAny = null;
        foreach ($rawRows as $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            $dateInfo = $this->parseRowDate($fields);
            $m = $this->inspectSummaryRowMetrics($fields);
            $valid = (($m['actualVolume'] ?? 0) > 0) || (($m['remainSlot'] ?? 0) > 0) || (($m['skuCount'] ?? 0) > 0);
            if ($dateInfo['date'] instanceof DateTimeImmutable) {
                $cand = ['id' => $row['id'] ?? null, 'fields' => $fields, 'date' => $dateInfo['date'], 'dateHit' => $dateInfo['hit'], 'dateFallback' => false];
                if ($valid && ($bestValid === null || $cand['date']->getTimestamp() > $bestValid['date']->getTimestamp())) {
                    $bestValid = $cand;
                }
                if ($bestAny === null || $cand['date']->getTimestamp() > $bestAny['date']->getTimestamp()) {
                    $bestAny = $cand;
                }
            }
        }
        if ($bestValid !== null) {
            return $bestValid;
        }
        if ($bestAny !== null) {
            return $bestAny;
        }
        $first = $rawRows[0];
        return ['id' => $first['id'] ?? null, 'fields' => is_array($first['fields'] ?? null) ? $first['fields'] : [], 'date' => null, 'dateHit' => null, 'dateFallback' => true];
    }

    private function selectSummaryRowForTianmenTMinusOne(array $rawRows): array
    {
        $targetDate = $this->getShanghaiYesterdayDate();
        $best = null;
        foreach ($rawRows as $row) {
            $fields = is_array($row['fields'] ?? null) ? $row['fields'] : [];
            $dateInfo = $this->parseRowDate($fields);
            if (!($dateInfo['date'] instanceof DateTimeImmutable)) {
                continue;
            }
            if ($this->formatShanghaiDate($dateInfo['date']) !== $targetDate) {
                continue;
            }
            $m = $this->inspectSummaryRowMetrics($fields);
            $actual = max((float) ($m['actualVolume'] ?? 0), 0);
            $slot = max((float) ($m['remainSlot'] ?? 0), 0);
            if ($actual <= 0 && $slot <= 0) {
                continue;
            }
            $score = $actual + $slot;
            $cand = ['id' => $row['id'] ?? null, 'fields' => $fields, 'date' => $dateInfo['date'], 'dateHit' => $dateInfo['hit'], 'dateFallback' => false, 'score' => $score];
            if ($best === null || $cand['score'] > $best['score'] || ($cand['score'] == $best['score'] && $cand['date']->getTimestamp() > $best['date']->getTimestamp())) {
                $best = $cand;
            }
        }
        return ['selected' => $best, 'targetDate' => $targetDate, 'dateRule' => 't_minus_one_strict', 'tMinusOneMissing' => $best === null];
    }

    private function parseRowDate(array $fields): array
    {
        $dateField = $this->pickRowField($fields, ['日期', 'date', 'reportDate', 'report_date']);
        return ['date' => $this->toDateTimeImmutable($dateField['value']), 'hit' => $dateField['hit']];
    }

    private function getShanghaiYesterdayDate(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Shanghai')))->modify('-1 day')->format('Y-m-d');
    }

    private function formatShanghaiDate(?DateTimeImmutable $date): ?string
    {
        return $date instanceof DateTimeImmutable ? $date->setTimezone(new DateTimeZone('Asia/Shanghai'))->format('Y-m-d') : null;
    }

    private function inspectSummaryRowMetrics(array $fields): array
    {
        $stored = $this->pickRowField($fields, ['已存方数', '楼库已用', 'storedVolume']);
        $floorUsed = $this->pickRowField($fields, ['楼库已用', 'floorUsed']);
        $remainSlot = $this->pickRowField($fields, ['剩余库位', '剩余库位数', 'remainSlot']);
        $remainVolume = $this->pickRowField($fields, ['剩余方数', 'remainVolume']);
        $total = $this->pickRowField($fields, ['楼库库容', 'totalCapacity']);
        $sku = $this->pickRowField($fields, ['在库SKU数量', '在库sku数量', 'skuCount']);

        $storedVolume = $this->toNullableNumber($stored['value']);
        $floorUsedVolume = $this->toNullableNumber($floorUsed['value']);
        $slotValue = $this->toNullableNumber($remainSlot['value']);
        $remainValue = $this->toNullableNumber($remainVolume['value']);

        return [
            'actualVolume' => $storedVolume ?? $floorUsedVolume,
            'actualVolumeHit' => $storedVolume !== null ? $stored['hit'] : $floorUsed['hit'],
            'remainSlot' => $slotValue,
            'remainSlotHit' => $remainSlot['hit'],
            'remainVolume' => $slotValue ?? $remainValue,
            'remainVolumeHit' => $remainSlot['hit'] ?? $remainVolume['hit'],
            'totalCapacity' => $this->toNullableNumber($total['value']),
            'totalCapacityHit' => $total['hit'],
            'skuCount' => $this->toNullableNumber($sku['value']),
            'skuCountHit' => $sku['hit'],
        ];
    }

    private function pickRowField(array $fields, array $aliases): array
    {
        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $fields)) {
                return ['value' => $fields[$alias], 'hit' => (string) $alias];
            }
        }

        $normalized = [];
        foreach ($fields as $k => $v) {
            $key = $this->normalizeKey((string) $k);
            if ($key !== '' && !isset($normalized[$key])) {
                $normalized[$key] = ['key' => (string) $k, 'value' => $v];
            }
        }

        foreach ($aliases as $alias) {
            $aliasKey = $this->normalizeKey($alias);
            if (isset($normalized[$aliasKey])) {
                return ['value' => $normalized[$aliasKey]['value'], 'hit' => $normalized[$aliasKey]['key']];
            }
        }

        return ['value' => null, 'hit' => null];
    }

    private function toNullableNumber($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                $parsed = $this->toNullableNumber($item);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
            return null;
        }
        if (is_numeric($value)) {
            return round((float) $value, 6);
        }
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }
        $text = str_replace(',', '', trim((string) $value));
        if ($text !== '' && preg_match('/-?\d+(\.\d+)?/', $text, $matches)) {
            return round((float) $matches[0], 6);
        }
        return null;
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
        $timestamp = strtotime($raw);
        return $timestamp === false ? null : (new DateTimeImmutable())->setTimestamp($timestamp);
    }

    private function extractRawRow(array $record): array
    {
        $fields = $record['fields'] ?? [];
        return ['id' => $record['record_id'] ?? null, 'fields' => is_array($fields) ? $fields : []];
    }

    private function getTenantAccessToken(string $baseUrl, string $appId, string $appSecret, bool $skipSslVerify): string
    {
        $url = rtrim($baseUrl, '/') . '/open-apis/auth/v3/tenant_access_token/internal';
        $response = $this->httpClient($skipSslVerify)->timeout(20)->post($url, ['app_id' => $appId, 'app_secret' => $appSecret]);
        if (!$response->ok()) {
            throw new \RuntimeException('Failed to get Feishu tenant token: HTTP ' . $response->status());
        }
        $json = $response->json();
        if (($json['code'] ?? -1) !== 0 || empty($json['tenant_access_token'])) {
            throw new \RuntimeException('Failed to get Feishu tenant token: ' . $this->stringifyError($json['msg'] ?? 'unknown error'));
        }
        return (string) $json['tenant_access_token'];
    }

    private function getBitableRecords(string $baseUrl, string $appToken, string $tableId, ?string $viewId, string $token, bool $skipSslVerify): array
    {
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

    private function resolveConnectionParams(FeishuConfig $config): array
    {
        $rawBaseUrl = trim((string) $config->base_url);
        $normalizedBaseUrl = $this->normalizeOpenApiBaseUrl($rawBaseUrl);

        $appToken = trim((string) $config->app_token);
        $tableId = trim((string) $config->table_id);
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
            throw new \RuntimeException('Feishu config missing app_token or table_id');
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

    private function normalizeRecord(array $record): array
    {
        $fields = $record['fields'] ?? [];
        $fields = is_array($fields) ? $fields : [];

        $row = [
            'id' => $record['record_id'] ?? null,
            'productCode' => $this->toText($this->pickField($fields, ['商品编码', '产品编码', 'SKU', 'Product Code', 'productCode'], '')),
            'department' => $this->toText($this->pickField($fields, ['商品部门', '部门', 'Department', 'department'], '')),
            'boxQuantity' => $this->toNumber($this->pickField($fields, ['箱含量', '箱规', 'Box Qty', 'boxQuantity'], 0)),
            'boxVolume' => $this->toNumber($this->pickField($fields, ['箱体积', '箱体积(m3)', 'Box Vol', 'boxVolume'], 0)),
        ];

        $warehouseMap = [
            'shenzhen' => ['深圳', '深圳仓', 'Shenzhen'],
            'wuhan' => ['武汉', '武汉仓', 'Wuhan'],
            'tianmen' => ['天门', '天门仓', 'Tianmen'],
            'huanggang' => ['黄冈', '黄冈仓', 'Huanggang'],
        ];

        foreach ($warehouseMap as $prefix => $candidates) {
            $row[$prefix . 'Plan'] = $this->toNumber($this->pickWarehouseField($fields, $candidates, ['计划', '计划数量', '计划件数', 'Plan']));
            $row[$prefix . 'Actual'] = $this->toNumber($this->pickWarehouseField($fields, $candidates, ['实际', '实际数量', '实际件数', 'Actual']));
            $row[$prefix . 'PlanVolume'] = $this->toNumber($this->pickWarehouseField($fields, $candidates, ['计划方数', '计划体积', '计划方量', 'PlanVolume']));
            $row[$prefix . 'ActualVolume'] = $this->toNumber($this->pickWarehouseField($fields, $candidates, ['实际方数', '实际体积', '实际方量', 'ActualVolume']));
            $overReceive = $this->pickWarehouseField($fields, $candidates, ['超收', '超收方数', 'OverReceive']);
            if ($overReceive === null || $overReceive === '') {
                $overReceive = $row[$prefix . 'ActualVolume'] - $row[$prefix . 'PlanVolume'];
            }
            $row[$prefix . 'OverReceive'] = $this->toNumber($overReceive);
        }

        return $row;
    }

    private function pickWarehouseField(array $fields, array $warehouseCandidates, array $metricCandidates)
    {
        $keys = array_keys($fields);
        $normalizedKeys = [];
        foreach ($keys as $key) {
            $normalizedKeys[$key] = $this->normalizeKey((string) $key);
        }

        foreach ($keys as $key) {
            $norm = $normalizedKeys[$key];
            $warehouseMatched = false;
            foreach ($warehouseCandidates as $warehouseWord) {
                if (Str::contains($norm, $this->normalizeKey($warehouseWord))) {
                    $warehouseMatched = true;
                    break;
                }
            }
            if (!$warehouseMatched) {
                continue;
            }
            foreach ($metricCandidates as $metricWord) {
                if (Str::contains($norm, $this->normalizeKey($metricWord))) {
                    return $fields[$key];
                }
            }
        }

        return null;
    }

    private function pickField(array $fields, array $candidates, $default = null)
    {
        foreach ($candidates as $key) {
            if (array_key_exists($key, $fields)) {
                return $fields[$key];
            }
        }
        $normalizedFields = [];
        foreach ($fields as $k => $v) {
            $normalizedFields[$this->normalizeKey((string) $k)] = $v;
        }
        foreach ($candidates as $candidate) {
            $candidateKey = $this->normalizeKey((string) $candidate);
            if (array_key_exists($candidateKey, $normalizedFields)) {
                return $normalizedFields[$candidateKey];
            }
        }
        return $default;
    }

    private function normalizeKey(string $value): string
    {
        return str_replace([' ', '_', '-', '，', '。', '(', ')', '（', '）', ':', '：', '　'], '', mb_strtolower(trim($value)));
    }

    private function toNumber($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_array($value)) {
            $value = count($value) ? $value[0] : null;
        }
        if (is_numeric($value)) {
            return round((float) $value, 6);
        }
        $text = str_replace(',', '', (string) $value);
        return preg_match('/-?\d+(\.\d+)?/', $text, $m) ? round((float) $m[0], 6) : 0.0;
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
            $first = $value[0];
            if (is_scalar($first)) {
                return trim((string) $first);
            }
            if (is_array($first)) {
                foreach (['text', 'name', 'value'] as $key) {
                    if (!empty($first[$key]) && is_string($first[$key])) {
                        return trim($first[$key]);
                    }
                }
            }
            return trim(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        }
        return trim((string) $value);
    }

    private function getWarehouseFieldMap(string $warehouseCode): ?array
    {
        $maps = [
            'shenzhen' => ['plan' => 'shenzhenPlan', 'actual' => 'shenzhenActual', 'planVolume' => 'shenzhenPlanVolume', 'actualVolume' => 'shenzhenActualVolume', 'overReceive' => 'shenzhenOverReceive'],
            'wuhan' => ['plan' => 'wuhanPlan', 'actual' => 'wuhanActual', 'planVolume' => 'wuhanPlanVolume', 'actualVolume' => 'wuhanActualVolume', 'overReceive' => 'wuhanOverReceive'],
            'tianmen' => ['plan' => 'tianmenPlan', 'actual' => 'tianmenActual', 'planVolume' => 'tianmenPlanVolume', 'actualVolume' => 'tianmenActualVolume', 'overReceive' => 'tianmenOverReceive'],
            'huanggang' => ['plan' => 'huanggangPlan', 'actual' => 'huanggangActual', 'planVolume' => 'huanggangPlanVolume', 'actualVolume' => 'huanggangActualVolume', 'overReceive' => 'huanggangOverReceive'],
        ];
        return $maps[$warehouseCode] ?? null;
    }
}





