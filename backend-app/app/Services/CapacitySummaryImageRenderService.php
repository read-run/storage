<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use RuntimeException;

class CapacitySummaryImageRenderService
{
    public function render(array $summaryDigest): array
    {
        $businessDate = (string) ($summaryDigest['expectedBusinessDate'] ?? now('Asia/Shanghai')->subDay()->toDateString());
        $directory = storage_path('app/feishu-push');
        $repoRoot = dirname(base_path());

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $payloadPath = $directory . DIRECTORY_SEPARATOR . "capacity-summary-{$businessDate}.json";
        $imagePath = $directory . DIRECTORY_SEPARATOR . "capacity-summary-{$businessDate}.png";

        File::put($payloadPath, json_encode([
            'generatedAt' => $summaryDigest['generatedAt'] ?? now('Asia/Shanghai')->toDateTimeString(),
            'cards' => $summaryDigest['cards'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        set_time_limit(120);

        $env = $this->buildProcessEnv();

        $process = new Process([
            'node',
            $repoRoot . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'render-capacity-summary-image.mjs',
            '--payload-file',
            $payloadPath,
            '--output',
            $imagePath,
            '--width',
            '1600',
            '--height',
            '900',
            '--timeout',
            '45000',
            '--port',
            '4174',
        ], $repoRoot, $env, null, 90);

        $process->run();

        if (!$process->isSuccessful()) {
            $rawOutput = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException('库容汇总图片生成失败：' . $this->toUtf8($rawOutput));
        }

        if (!File::exists($imagePath)) {
            throw new RuntimeException('库容汇总图片生成失败：未找到输出文件。');
        }

        [$width, $height] = getimagesize($imagePath) ?: [null, null];

        return [
            'imagePath' => $imagePath,
            'imageFilename' => basename($imagePath),
            'mimeType' => 'image/png',
            'width' => $width,
            'height' => $height,
            'size' => File::size($imagePath),
            'renderedAt' => now('Asia/Shanghai')->toDateTimeString(),
            'renderToken' => Str::uuid()->toString(),
        ];
    }

    private function buildProcessEnv(): array
    {
        $env = getenv();
        if (!is_array($env)) {
            $env = [];
        }

        $currentBrowsersPath = $env['PLAYWRIGHT_BROWSERS_PATH'] ?? '';
        if ($currentBrowsersPath !== '' && !$this->hasPlaywrightBrowsers($currentBrowsersPath)) {
            unset($env['PLAYWRIGHT_BROWSERS_PATH']);
        }

        return $env;
    }

    private function hasPlaywrightBrowsers(string $browsersPath): bool
    {
        if (!is_dir($browsersPath)) {
            return false;
        }

        $pattern = $browsersPath . DIRECTORY_SEPARATOR . 'chromium*';
        $matches = glob($pattern);

        if (empty($matches)) {
            return false;
        }

        foreach ($matches as $dir) {
            if (is_dir($dir)) {
                $files = scandir($dir);
                if ($files !== false && count($files) > 2) {
                    return true;
                }
            }
        }

        return false;
    }

    private function toUtf8(string $text): string
    {
        if ($text === '' || mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $converted = @mb_convert_encoding($text, 'UTF-8', 'GBK');

        return $converted !== false ? $converted : mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    }
}
