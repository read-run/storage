<?php

namespace App\Services;

use App\Models\FeishuPushConfig;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FeishuBotAuthService
{
    public function __construct(
        private readonly FeishuBotRuntimeConfigService $runtimeConfigService,
    ) {
    }

    public function getTenantAccessToken(?FeishuPushConfig $config = null): string
    {
        $runtime = $this->runtimeConfigService->resolve($config);
        $appId = trim((string) ($runtime['appId'] ?? ''));
        $appSecret = trim((string) ($runtime['appSecret'] ?? ''));

        if ($appId === '' || $appSecret === '') {
            throw new RuntimeException('飞书机器人 App ID / App Secret 未配置。');
        }

        $cacheKey = 'feishu_bot.tenant_access_token.' . md5($appId);

        return Cache::remember($cacheKey, now()->addMinutes(90), function () use ($appId, $appSecret, $runtime): string {
            $response = $this->httpClient($runtime)
                ->post($this->buildUrl($runtime, '/open-apis/auth/v3/tenant_access_token/internal'), [
                    'app_id' => $appId,
                    'app_secret' => $appSecret,
                ]);

            if ($response->failed()) {
                throw new RuntimeException('获取飞书 tenant_access_token 失败：' . $response->body());
            }

            $json = $response->json();
            if (($json['code'] ?? -1) !== 0 || empty($json['tenant_access_token'])) {
                throw new RuntimeException('获取飞书 tenant_access_token 失败：' . ($json['msg'] ?? 'unknown error'));
            }

            return (string) $json['tenant_access_token'];
        });
    }

    private function buildUrl(array $runtime, string $path): string
    {
        return rtrim((string) ($runtime['baseUrl'] ?? 'https://open.feishu.cn'), '/') . $path;
    }

    private function httpClient(array $runtime): PendingRequest
    {
        return !empty($runtime['skipSslVerify'])
            ? Http::withoutVerifying()->acceptJson()->asJson()->timeout(20)
            : Http::withOptions([])->acceptJson()->asJson()->timeout(20);
    }
}
