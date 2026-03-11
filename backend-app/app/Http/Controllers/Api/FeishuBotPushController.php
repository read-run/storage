<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FeishuBotPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class FeishuBotPushController extends Controller
{
    public function __construct(
        private readonly FeishuBotPushService $pushService,
    ) {
    }

    public function index(): JsonResponse
    {
        $config = $this->pushService->getOrCreateConfig();

        return response()->json([
            'success' => true,
            'data' => $this->pushService->buildApiPayload($config),
        ]);
    }

    public function chats(): JsonResponse
    {
        try {
            $chats = $this->pushService->listBotChats();
        } catch (Throwable $throwable) {
            return response()->json([
                'success' => false,
                'message' => $this->sanitizeUtf8($throwable->getMessage()),
                'data' => [],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $chats,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'is_enabled' => ['required', 'boolean'],
            'push_time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'base_url' => ['required', 'string', 'max:255'],
            'app_id' => ['required', 'string', 'max:255'],
            'app_secret' => ['required', 'string'],
            'owner_email' => ['nullable', 'email:rfc'],
            'owner_mobile' => ['nullable', 'string', 'max:64'],
            'skip_ssl_verify' => ['required', 'boolean'],
            'group_chat_ids' => ['nullable', 'array'],
            'group_chat_ids.*.chat_id' => ['required_with:group_chat_ids', 'string'],
            'group_chat_ids.*.name' => ['nullable', 'string'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $ownerEmail = trim((string) $request->input('owner_email', ''));
            $ownerMobile = trim((string) $request->input('owner_mobile', ''));
            $groupChatIds = $request->input('group_chat_ids', []);
            $hasContact = $ownerEmail !== '' || $ownerMobile !== '';
            $hasGroupChats = is_array($groupChatIds) && count($groupChatIds) > 0;

            if (!$hasContact && !$hasGroupChats) {
                $validator->errors()->add('owner_email', '请至少配置一个推送目标（联系人邮箱/手机号 或 群聊）。');
            }
        });

        $data = $validator->validate();

        $config = $this->pushService->getOrCreateConfig();
        $config->update([
            'is_enabled' => (bool) $data['is_enabled'],
            'push_time' => $data['push_time'],
            'message_format' => 'image',
            'message_type' => 'image',
            'base_url' => trim((string) $data['base_url']),
            'app_id' => trim((string) $data['app_id']),
            'app_secret' => trim((string) $data['app_secret']),
            'owner_email' => trim((string) ($data['owner_email'] ?? '')) ?: null,
            'owner_mobile' => trim((string) ($data['owner_mobile'] ?? '')) ?: null,
            'skip_ssl_verify' => (bool) $data['skip_ssl_verify'],
            'group_chat_ids' => $data['group_chat_ids'] ?? [],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->pushService->buildApiPayload($config->fresh()),
            'message' => '飞书机器人推送设置已保存',
        ]);
    }

    public function test(): JsonResponse
    {
        try {
            $result = $this->pushService->pushCapacitySummary('manual', false);
        } catch (Throwable $throwable) {
            return response()->json([
                'success' => false,
                'message' => $this->sanitizeUtf8($throwable->getMessage()),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'] ?? '测试发送成功，请到飞书查看',
            'data' => [
                'trigger' => 'manual',
                'messageType' => 'image',
                'receiver' => $result['receiver'] ?? null,
                'resolvedOpenIdMasked' => $result['receiver']['resolvedOpenIdMasked'] ?? null,
                'summaryDigest' => $result['summaryDigest'] ?? null,
                'imageMeta' => $result['imageMeta'] ?? null,
                'pushResult' => $result['pushResult'] ?? null,
                'groupChatResults' => $result['groupChatResults'] ?? [],
            ],
        ]);
    }

    private function sanitizeUtf8(string $text): string
    {
        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $converted = @mb_convert_encoding($text, 'UTF-8', 'GBK');

        return $converted !== false ? $converted : mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    }
}
