<?php

namespace App\Services;

use App\Models\FeishuPushConfig;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FeishuBotRecipientResolverService
{
    public function __construct(
        private readonly FeishuBotAuthService $authService,
        private readonly FeishuBotRuntimeConfigService $runtimeConfigService,
    ) {
    }

    public function resolveOwnerOpenId(FeishuPushConfig $config): array
    {
        $runtime = $this->runtimeConfigService->resolve($config);
        $email = trim((string) ($runtime['ownerEmail'] ?? ''));
        $mobile = trim((string) ($runtime['ownerMobile'] ?? ''));

        if ($email === '' && $mobile === '') {
            $this->markFailed($config, '飞书机器人接收人未配置邮箱或手机号。');
        }

        $emailDiag = null;
        $mobileDiag = null;
        $resolvedByEmail = null;
        $resolvedByMobile = null;

        if ($email !== '') {
            [$resolvedByEmail, $emailDiag] = $this->resolveByEmail($config, $runtime, $email);
        }

        if ($mobile !== '') {
            [$resolvedByMobile, $mobileDiag] = $this->resolveByMobile($config, $runtime, $mobile);
        }

        if ($resolvedByEmail !== null && $resolvedByMobile !== null && $resolvedByEmail['open_id'] !== $resolvedByMobile['open_id']) {
            $this->markFailed($config, '飞书邮箱和手机号解析出的 open_id 不一致，请核对接收人配置。');
        }

        $resolved = $resolvedByEmail ?? $resolvedByMobile;
        if ($resolved === null) {
            $this->markFailed($config, $this->buildNotFoundMessage($email, $mobile, $emailDiag, $mobileDiag));
        }

        $config->update([
            'resolved_open_id' => $resolved['open_id'],
            'resolved_from' => $resolved['source'],
            'last_resolved_at' => now(),
            'last_resolve_status' => 'success',
            'last_resolve_message' => sprintf('已通过%s解析接收人。', $resolved['source'] === 'email' ? '邮箱' : '手机号'),
        ]);

        return [
            'openId' => $resolved['open_id'],
            'resolvedFrom' => $resolved['source'],
            'resolvedOpenIdMasked' => $this->maskOpenId($resolved['open_id']),
        ];
    }

    /**
     * @return array{0: ?array{open_id: string, source: string}, 1: array}
     */
    private function resolveByEmail(FeishuPushConfig $config, array $runtime, string $email): array
    {
        $result = $this->requestUserIds($config, $runtime, ['emails' => [$email]]);
        $openId = $this->extractOpenId($result);
        $diag = [
            'invalidList' => $result['data']['invalid_email_list'] ?? [],
        ];

        return [$openId ? ['open_id' => $openId, 'source' => 'email'] : null, $diag];
    }

    /**
     * @return array{0: ?array{open_id: string, source: string}, 1: array}
     */
    private function resolveByMobile(FeishuPushConfig $config, array $runtime, string $mobile): array
    {
        $result = $this->requestUserIds($config, $runtime, ['mobiles' => [$mobile]]);
        $openId = $this->extractOpenId($result);
        $diag = [
            'invalidList' => $result['data']['invalid_mobile_list'] ?? [],
        ];

        return [$openId ? ['open_id' => $openId, 'source' => 'mobile'] : null, $diag];
    }

    private function requestUserIds(FeishuPushConfig $config, array $runtime, array $payload): array
    {
        $token = $this->authService->getTenantAccessToken($config);
        $response = $this->httpClient($runtime)
            ->withToken($token)
            ->post($this->buildUrl($runtime, '/open-apis/contact/v3/users/batch_get_id?user_id_type=open_id'), $payload);

        if ($response->failed()) {
            throw new RuntimeException('飞书接收人解析失败：' . $response->body());
        }

        $json = $response->json();
        if (($json['code'] ?? -1) !== 0) {
            throw new RuntimeException('飞书接收人解析失败：' . ($json['msg'] ?? 'unknown error'));
        }

        $result = is_array($json) ? $json : [];

        $hasInvalid = !empty($result['data']['invalid_email_list']) || !empty($result['data']['invalid_mobile_list']);
        $userList = $result['data']['user_list'] ?? [];
        if ($hasInvalid || empty($userList)) {
            Log::warning('[FeishuBotPush] batch_get_id 响应详情', [
                'request' => array_map(fn ($v) => is_array($v) ? $v : '***', $payload),
                'userListCount' => is_array($userList) ? count($userList) : 0,
                'invalidEmails' => $result['data']['invalid_email_list'] ?? [],
                'invalidMobiles' => $result['data']['invalid_mobile_list'] ?? [],
            ]);
        }

        return $result;
    }

    private function extractOpenId(array $payload): ?string
    {
        $candidates = [];
        $userList = $payload['data']['user_list'] ?? $payload['data']['user_ids'] ?? $payload['data']['items'] ?? [];

        if (is_array($userList)) {
            foreach ($userList as $item) {
                if (is_array($item) && !empty($item['open_id'])) {
                    $candidates[] = (string) $item['open_id'];
                } elseif (is_array($item) && !empty($item['user_id']) && str_starts_with((string) $item['user_id'], 'ou_')) {
                    $candidates[] = (string) $item['user_id'];
                } elseif (is_array($item) && !empty($item['id']) && str_starts_with((string) $item['id'], 'ou_')) {
                    $candidates[] = (string) $item['id'];
                } elseif (is_string($item) && str_starts_with($item, 'ou_')) {
                    $candidates[] = $item;
                }
            }
        }

        $candidates = array_values(array_unique(array_filter($candidates)));

        return count($candidates) === 1 ? $candidates[0] : null;
    }

    private function buildNotFoundMessage(string $email, string $mobile, ?array $emailDiag, ?array $mobileDiag): string
    {
        $parts = [];

        if ($email !== '') {
            $inInvalidList = !empty($emailDiag['invalidList']) && in_array($email, $emailDiag['invalidList'], true);
            $parts[] = $inInvalidList
                ? "邮箱 {$email} 在飞书中未找到对应用户"
                : "邮箱 {$email} 未匹配到用户";
        }

        if ($mobile !== '') {
            $maskedMobile = $this->maskMobile($mobile);
            $inInvalidList = !empty($mobileDiag['invalidList']) && in_array($mobile, $mobileDiag['invalidList'], true);
            $parts[] = $inInvalidList
                ? "手机号 {$maskedMobile} 在飞书中未找到对应用户"
                : "手机号 {$maskedMobile} 未匹配到用户";
        }

        $detail = implode('，', $parts);

        Log::warning('[FeishuBotPush] 接收人解析失败', [
            'email' => $email,
            'mobile' => $mobile !== '' ? $this->maskMobile($mobile) : '',
            'emailDiag' => $emailDiag,
            'mobileDiag' => $mobileDiag,
        ]);

        return "未能解析飞书接收人。{$detail}。请检查：1) 邮箱/手机号是否为该用户在飞书中注册的邮箱/手机号；2) 飞书应用的可见范围是否包含该用户。";
    }

    private function maskMobile(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile);
        if (!$digits || strlen($digits) < 7) {
            return $mobile;
        }

        return substr($digits, 0, 3) . '****' . substr($digits, -4);
    }

    private function markFailed(FeishuPushConfig $config, string $message): never
    {
        $config->update([
            'last_resolved_at' => now(),
            'last_resolve_status' => 'failed',
            'last_resolve_message' => $message,
        ]);

        throw new RuntimeException($message);
    }

    private function maskOpenId(string $openId): string
    {
        if (strlen($openId) <= 8) {
            return $openId;
        }

        return substr($openId, 0, 4) . '***' . substr($openId, -4);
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
