<?php

namespace App\Services;

use App\Models\FeishuPushConfig;

class FeishuBotRuntimeConfigService
{
    public function resolve(?FeishuPushConfig $config = null): array
    {
        $config ??= FeishuPushConfig::query()->where('scene', FeishuBotPushService::SCENE_CAPACITY_SUMMARY_DAILY)->first();

        return [
            'baseUrl' => $this->pick($config?->base_url, (string) config('services.feishu_bot.base_url', 'https://open.feishu.cn')),
            'appId' => $this->pick($config?->app_id, (string) config('services.feishu_bot.app_id')),
            'appSecret' => $this->pick($config?->app_secret, (string) config('services.feishu_bot.app_secret')),
            'ownerEmail' => $this->pick($config?->owner_email, (string) config('services.feishu_bot.owner_email')),
            'ownerMobile' => $this->pick($config?->owner_mobile, (string) config('services.feishu_bot.owner_mobile')),
            'skipSslVerify' => $this->resolveSkipSslVerify($config),
        ];
    }

    private function pick(?string $databaseValue, string $fallback): string
    {
        $value = trim((string) $databaseValue);
        if ($value !== '') {
            return $value;
        }

        return trim($fallback);
    }

    private function resolveSkipSslVerify(?FeishuPushConfig $config): bool
    {
        $envValue = filter_var(config('services.feishu_bot.skip_ssl_verify', false), FILTER_VALIDATE_BOOL);

        if (!$config) {
            return $envValue;
        }

        $hasRuntimeValues = trim((string) $config->base_url) !== ''
            || trim((string) $config->app_id) !== ''
            || trim((string) $config->app_secret) !== ''
            || trim((string) $config->owner_email) !== ''
            || trim((string) $config->owner_mobile) !== '';

        if (!$hasRuntimeValues) {
            return $envValue;
        }

        return (bool) $config->skip_ssl_verify;
    }
}
