<?php

namespace App\Console\Commands;

use App\Services\FeishuBotPushService;
use Illuminate\Console\Command;
use Throwable;

class PushCapacitySummaryToFeishu extends Command
{
    protected $signature = 'capacity:push-feishu-summary {--scheduled : Run in scheduler mode and respect configured push time}';

    protected $description = 'Push capacity summary image to Feishu bot receiver';

    public function __construct(
        private readonly FeishuBotPushService $pushService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->pushService->pushCapacitySummary(
                $this->option('scheduled') ? 'scheduled' : 'manual',
                (bool) $this->option('scheduled')
            );

            $status = $result['status'] ?? 'success';
            $message = $result['message'] ?? '飞书库容汇总推送完成。';

            if ($status === 'not_due') {
                $this->line($message);
                return self::SUCCESS;
            }

            if ($status === 'skipped') {
                $this->warn($message);
                return self::SUCCESS;
            }

            $this->info($message);
            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $this->error($throwable->getMessage());
            report($throwable);

            return self::FAILURE;
        }
    }
}
