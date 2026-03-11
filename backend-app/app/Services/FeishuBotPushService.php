<?php

namespace App\Services;

use App\Models\FeishuPushConfig;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FeishuBotPushService
{
    public const SCENE_CAPACITY_SUMMARY_DAILY = 'capacity_summary_daily';

    public function __construct(
        private readonly CapacitySummaryDigestService $digestService,
        private readonly CapacitySummaryImageRenderService $imageRenderService,
        private readonly FeishuBotAuthService $authService,
        private readonly FeishuBotRecipientResolverService $recipientResolver,
        private readonly FeishuBotRuntimeConfigService $runtimeConfigService,
    ) {
    }

    public function getOrCreateConfig(): FeishuPushConfig
    {
        $config = FeishuPushConfig::query()->firstOrCreate(
            ['scene' => self::SCENE_CAPACITY_SUMMARY_DAILY],
            [
                'is_enabled' => true,
                'push_time' => '08:30',
                'timezone' => 'Asia/Shanghai',
                'message_format' => 'image',
                'message_scope' => 'warehouse_summary',
                'message_type' => 'image',
                'base_url' => (string) config('services.feishu_bot.base_url', 'https://open.feishu.cn'),
                'app_id' => (string) config('services.feishu_bot.app_id'),
                'app_secret' => (string) config('services.feishu_bot.app_secret'),
                'owner_email' => (string) config('services.feishu_bot.owner_email'),
                'owner_mobile' => (string) config('services.feishu_bot.owner_mobile'),
                'skip_ssl_verify' => filter_var(config('services.feishu_bot.skip_ssl_verify', false), FILTER_VALIDATE_BOOL),
            ]
        );

        $this->syncRuntimeDefaultsFromEnv($config);

        return $config->fresh();
    }

    public function isDueNow(FeishuPushConfig $config, ?Carbon $now = null): bool
    {
        $timezone = $config->timezone ?: 'Asia/Shanghai';
        $current = ($now ?: now($timezone))->copy()->timezone($timezone);

        return $current->format('H:i') === $config->push_time;
    }

    public function pushCapacitySummary(string $trigger = 'manual', bool $respectSchedule = false): array
    {
        $config = $this->getOrCreateConfig();

        if ($respectSchedule && !$this->isDueNow($config)) {
            return [
                'success' => true,
                'status' => 'not_due',
                'message' => '当前未到配置的推送时间。',
                'config' => $config->fresh(),
            ];
        }

        if (!$config->is_enabled) {
            $config->update([
                'last_push_at' => now(),
                'last_push_status' => 'skipped',
                'last_push_trigger' => $trigger,
                'last_push_message' => '飞书机器人推送未启用。',
            ]);

            return [
                'success' => true,
                'status' => 'skipped',
                'message' => '飞书机器人推送未启用。',
                'config' => $config->fresh(),
            ];
        }

        $digest = $this->digestService->buildDigest();
        $expectedBusinessDate = (string) $digest['expectedBusinessDate'];

        if (
            $trigger === 'scheduled'
            && $config->last_push_status === 'success'
            && optional($config->last_pushed_business_date)->toDateString() === $expectedBusinessDate
        ) {
            return [
                'success' => true,
                'status' => 'skipped',
                'message' => '当前业务日期已推送，无需重复发送。',
                'config' => $config->fresh(),
                'summaryDigest' => $digest,
            ];
        }

        if (!($digest['overall']['hasAnyData'] ?? false)) {
            if ($trigger === 'manual') {
                throw new RuntimeException('当前无可推送库容汇总数据。');
            }

            $config->update([
                'last_push_at' => now(),
                'last_push_status' => 'skipped',
                'last_push_trigger' => $trigger,
                'last_push_message' => '当前无可推送库容汇总数据。',
            ]);

            return [
                'success' => true,
                'status' => 'skipped',
                'message' => '当前无可推送库容汇总数据。',
                'config' => $config->fresh(),
                'summaryDigest' => $digest,
            ];
        }

        $groupChats = $config->group_chat_ids ?: [];
        $hasContact = trim((string) $config->owner_email) !== '' || trim((string) $config->owner_mobile) !== '';
        $hasGroupChats = count($groupChats) > 0;

        if (!$hasContact && !$hasGroupChats) {
            throw new RuntimeException('请至少配置一个推送目标（联系人邮箱/手机号 或 群聊）。');
        }

        try {
            $receiver = null;
            $pushResult = null;
            $groupChatResults = [];

            if ($hasContact) {
                $receiver = $this->recipientResolver->resolveOwnerOpenId($config);
            }

            $imageMeta = $this->imageRenderService->render($digest);
            $config->update([
                'last_image_path' => $imageMeta['imagePath'] ?? null,
                'last_image_rendered_at' => now(),
            ]);

            $uploadResult = $this->uploadImage($config, $imageMeta['imagePath']);
            $config->update([
                'last_image_upload_status' => 'success',
                'last_image_upload_message' => '图片上传成功',
            ]);

            if ($receiver) {
                $pushResult = $this->sendImageMessage($config, $receiver['openId'], $uploadResult['imageKey'], 'open_id');
            }

            foreach ($groupChats as $chat) {
                $chatId = $chat['chat_id'] ?? '';
                $chatName = $chat['name'] ?? $chatId;
                if ($chatId === '') {
                    continue;
                }
                try {
                    $result = $this->sendImageMessage($config, $chatId, $uploadResult['imageKey'], 'chat_id');
                    $groupChatResults[] = ['chatId' => $chatId, 'name' => $chatName, 'success' => true, 'messageId' => $result['messageId'] ?? null];
                } catch (\Throwable $e) {
                    $groupChatResults[] = ['chatId' => $chatId, 'name' => $chatName, 'success' => false, 'error' => $e->getMessage()];
                }
            }
        } catch (\Throwable $throwable) {
            $config->update([
                'last_push_at' => now(),
                'last_push_status' => 'failed',
                'last_push_trigger' => $trigger,
                'last_push_message' => $throwable->getMessage(),
                'last_image_upload_status' => 'failed',
                'last_image_upload_message' => $throwable->getMessage(),
            ]);

            throw $throwable;
        }

        $contactOk = $hasContact ? ($pushResult !== null) : true;
        $groupOk = count($groupChatResults) === 0 || collect($groupChatResults)->every('success');
        $allOk = $contactOk && $groupOk;

        $messageParts = [];
        if ($hasContact && $pushResult) {
            $messageParts[] = '联系人推送成功';
        }
        $groupSuccessCount = collect($groupChatResults)->where('success', true)->count();
        $groupFailCount = collect($groupChatResults)->where('success', false)->count();
        if ($groupSuccessCount > 0) {
            $messageParts[] = "{$groupSuccessCount}个群聊推送成功";
        }
        if ($groupFailCount > 0) {
            $messageParts[] = "{$groupFailCount}个群聊推送失败";
        }
        $message = count($messageParts) > 0 ? implode('，', $messageParts) . '。' : '飞书库容汇总图片推送成功。';

        $updatePayload = [
            'message_format' => 'image',
            'message_type' => 'image',
            'last_push_at' => now(),
            'last_push_status' => $allOk ? 'success' : 'partial',
            'last_push_trigger' => $trigger,
            'last_push_message' => $message,
        ];

        if ($trigger === 'scheduled') {
            $updatePayload['last_pushed_business_date'] = $expectedBusinessDate;
        }

        $config->update($updatePayload);

        return [
            'success' => true,
            'status' => $allOk ? 'success' : 'partial',
            'message' => $message,
            'receiver' => $receiver,
            'summaryDigest' => $digest,
            'imageMeta' => $imageMeta,
            'uploadResult' => $uploadResult,
            'pushResult' => $pushResult,
            'groupChatResults' => $groupChatResults,
            'messageType' => 'image',
            'config' => $config->fresh(),
        ];
    }

    public function listBotChats(): array
    {
        $config = $this->getOrCreateConfig();
        $runtime = $this->runtimeConfigService->resolve($config);
        $token = $this->authService->getTenantAccessToken($config);

        $chats = [];
        $pageToken = null;

        do {
            $query = ['page_size' => 50];
            if ($pageToken) {
                $query['page_token'] = $pageToken;
            }

            $response = $this->jsonHttpClient($runtime)
                ->withToken($token)
                ->get($this->buildUrl($runtime, '/open-apis/im/v1/chats'), $query);

            if ($response->failed()) {
                throw new RuntimeException('获取群聊列表失败：' . $response->body());
            }

            $json = $response->json();
            if (($json['code'] ?? -1) !== 0) {
                throw new RuntimeException('获取群聊列表失败：' . ($json['msg'] ?? 'unknown error'));
            }

            foreach ($json['data']['items'] ?? [] as $item) {
                $chats[] = [
                    'chat_id' => $item['chat_id'] ?? '',
                    'name' => $item['name'] ?? '',
                    'avatar' => $item['avatar'] ?? '',
                    'description' => $item['description'] ?? '',
                ];
            }

            $pageToken = ($json['data']['has_more'] ?? false) ? ($json['data']['page_token'] ?? null) : null;
        } while ($pageToken);

        return $chats;
    }

    public function buildApiPayload(FeishuPushConfig $config): array
    {
        $runtime = $this->runtimeConfigService->resolve($config);
        $timezone = $config->timezone ?: 'Asia/Shanghai';
        $nextScheduledAt = Carbon::now($timezone)->setTimeFromTimeString($config->push_time ?: '08:30');
        if ($nextScheduledAt->lte(Carbon::now($timezone))) {
            $nextScheduledAt->addDay();
        }

        return [
            'scene' => $config->scene,
            'isEnabled' => (bool) $config->is_enabled,
            'pushTime' => $config->push_time,
            'timezone' => $timezone,
            'messageFormat' => $config->message_format,
            'messageScope' => $config->message_scope,
            'messageType' => $config->message_type ?: 'image',
            'baseUrl' => $runtime['baseUrl'],
            'appId' => $runtime['appId'],
            'appSecret' => $runtime['appSecret'],
            'ownerEmail' => $runtime['ownerEmail'],
            'ownerMobile' => $runtime['ownerMobile'],
            'skipSslVerify' => (bool) $runtime['skipSslVerify'],
            'receiverDisplay' => $this->maskEmail((string) $runtime['ownerEmail']) . ' / ' . $this->maskMobile((string) $runtime['ownerMobile']),
            'receiverSourceCandidates' => ['email', 'mobile'],
            'resolvedOpenIdMasked' => $this->maskOpenId((string) ($config->resolved_open_id ?? '')),
            'resolvedFrom' => $config->resolved_from,
            'lastResolvedAt' => optional($config->last_resolved_at)->toDateTimeString(),
            'lastResolveStatus' => $config->last_resolve_status,
            'lastResolveMessage' => $config->last_resolve_message,
            'lastPushAt' => optional($config->last_push_at)->toDateTimeString(),
            'lastPushStatus' => $config->last_push_status,
            'lastPushTrigger' => $config->last_push_trigger,
            'lastPushMessage' => $config->last_push_message,
            'lastPushedBusinessDate' => optional($config->last_pushed_business_date)->toDateString(),
            'lastImageRenderedAt' => optional($config->last_image_rendered_at)->toDateTimeString(),
            'lastImageUploadStatus' => $config->last_image_upload_status,
            'lastImageUploadMessage' => $config->last_image_upload_message,
            'nextScheduledAt' => $nextScheduledAt->toDateTimeString(),
            'groupChatIds' => $config->group_chat_ids ?: [],
        ];
    }

    private function syncRuntimeDefaultsFromEnv(FeishuPushConfig $config): void
    {
        $shouldBackfill = trim((string) $config->base_url) === ''
            && trim((string) $config->app_id) === ''
            && trim((string) $config->app_secret) === ''
            && trim((string) $config->owner_email) === ''
            && trim((string) $config->owner_mobile) === '';

        if (!$shouldBackfill) {
            return;
        }

        $config->update([
            'base_url' => (string) config('services.feishu_bot.base_url', 'https://open.feishu.cn'),
            'app_id' => (string) config('services.feishu_bot.app_id'),
            'app_secret' => (string) config('services.feishu_bot.app_secret'),
            'owner_email' => (string) config('services.feishu_bot.owner_email'),
            'owner_mobile' => (string) config('services.feishu_bot.owner_mobile'),
            'skip_ssl_verify' => filter_var(config('services.feishu_bot.skip_ssl_verify', false), FILTER_VALIDATE_BOOL),
        ]);
    }

    private function uploadImage(FeishuPushConfig $config, string $imagePath): array
    {
        if (!is_file($imagePath)) {
            throw new RuntimeException('图片上传失败：未找到本地图片文件。');
        }

        $runtime = $this->runtimeConfigService->resolve($config);
        $token = $this->authService->getTenantAccessToken($config);
        $stream = fopen($imagePath, 'r');
        if ($stream === false) {
            throw new RuntimeException('图片上传失败：无法读取本地图片文件。');
        }

        try {
            $response = $this->uploadHttpClient($runtime)
                ->withToken($token)
                ->attach('image', $stream, basename($imagePath))
                ->post($this->buildUrl($runtime, '/open-apis/im/v1/images'), [
                    'image_type' => 'message',
                ]);
        } finally {
            fclose($stream);
        }

        if ($response->failed()) {
            throw new RuntimeException('飞书图片上传失败：' . $response->body());
        }

        $json = $response->json();
        if (($json['code'] ?? -1) !== 0 || empty($json['data']['image_key'])) {
            throw new RuntimeException('飞书图片上传失败：' . ($json['msg'] ?? 'unknown error'));
        }

        return [
            'imageKey' => $json['data']['image_key'],
        ];
    }

    private function sendImageMessage(FeishuPushConfig $config, string $receiveId, string $imageKey, string $receiveIdType = 'open_id'): array
    {
        $runtime = $this->runtimeConfigService->resolve($config);
        $token = $this->authService->getTenantAccessToken($config);
        $response = $this->jsonHttpClient($runtime)
            ->withToken($token)
            ->post($this->buildUrl($runtime, '/open-apis/im/v1/messages?receive_id_type=' . $receiveIdType), [
                'receive_id' => $receiveId,
                'msg_type' => 'image',
                'content' => json_encode([
                    'image_key' => $imageKey,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

        if ($response->failed()) {
            throw new RuntimeException('飞书图片消息发送失败：' . $response->body());
        }

        $json = $response->json();
        if (($json['code'] ?? -1) !== 0) {
            throw new RuntimeException('飞书图片消息发送失败：' . ($json['msg'] ?? 'unknown error'));
        }

        return [
            'messageId' => $json['data']['message_id'] ?? null,
        ];
    }

    private function buildUrl(array $runtime, string $path): string
    {
        return rtrim((string) ($runtime['baseUrl'] ?? 'https://open.feishu.cn'), '/') . $path;
    }

    private function jsonHttpClient(array $runtime): PendingRequest
    {
        return !empty($runtime['skipSslVerify'])
            ? Http::withoutVerifying()->acceptJson()->asJson()->timeout(30)
            : Http::acceptJson()->asJson()->timeout(30);
    }

    private function uploadHttpClient(array $runtime): PendingRequest
    {
        return !empty($runtime['skipSslVerify'])
            ? Http::withoutVerifying()->acceptJson()->timeout(30)
            : Http::acceptJson()->timeout(30);
    }

    private function maskEmail(string $email): string
    {
        if ($email === '' || !str_contains($email, '@')) {
            return '-';
        }

        [$name, $domain] = explode('@', $email, 2);
        $prefix = substr($name, 0, min(3, strlen($name)));

        return $prefix . '***@' . $domain;
    }

    private function maskMobile(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile);
        if (!$digits || strlen($digits) < 7) {
            return '-';
        }

        return substr($digits, 0, 3) . '****' . substr($digits, -4);
    }

    private function maskOpenId(string $openId): string
    {
        if ($openId === '') {
            return '';
        }
        if (strlen($openId) <= 8) {
            return $openId;
        }

        return substr($openId, 0, 4) . '***' . substr($openId, -4);
    }
}
