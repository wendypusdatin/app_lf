<?php

namespace App\Services\Ekinerja;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class EkinerjaHtmlScreenshotService
{
    public function captureHtmlToPng(string $htmlContent, string $targetRelativePngPath): void
    {
        $browserBin = $this->findChromiumBinary();
        if ($browserBin === null) {
            throw new RuntimeException('Browser Chromium (Microsoft Edge / Google Chrome / Brave) tidak ditemukan di server Windows ini.');
        }

        $tempDir = storage_path('app/ekinerja-temp');
        File::ensureDirectoryExists($tempDir);

        $token = Str::random(12);
        $tempHtmlPath = $tempDir . DIRECTORY_SEPARATOR . "shot_{$token}.html";
        $tempPngPath = $tempDir . DIRECTORY_SEPARATOR . "shot_{$token}.png";
        $tempProfileDir = $tempDir . DIRECTORY_SEPARATOR . "profile_{$token}";

        File::put($tempHtmlPath, $this->sanitizeHtml($htmlContent));
        $fileUrl = 'file:///' . str_replace('\\', '/', $tempHtmlPath);

        try {
            $process = new Process([
                $browserBin,
                '--headless',
                '--disable-gpu',
                '--no-sandbox',
                '--no-first-run',
                '--no-default-browser-check',
                '--disable-background-networking',
                '--disable-sync',
                '--disable-extensions',
                '--hide-scrollbars',
                '--force-device-scale-factor=1',
                '--window-size=1280,720',
                "--user-data-dir={$tempProfileDir}",
                "--screenshot={$tempPngPath}",
                $fileUrl,
            ]);

            $process->setTimeout(25);
            $process->run();

            if (! File::exists($tempPngPath) || File::size($tempPngPath) < 1024) {
                throw new RuntimeException('Gagal menangkap gambar PNG dari browser headless: ' . trim($process->getErrorOutput()));
            }

            Storage::disk('public')->put($targetRelativePngPath, File::get($tempPngPath));
        } finally {
            File::delete([$tempHtmlPath, $tempPngPath]);
            if (File::isDirectory($tempProfileDir)) {
                File::deleteDirectory($tempProfileDir);
            }
        }
    }

    private function findChromiumBinary(): ?string
    {
        $localAppData = (string) (getenv('LOCALAPPDATA') ?: ($_SERVER['LOCALAPPDATA'] ?? ''));

        $candidates = array_filter([
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            $localAppData !== '' ? $localAppData . '\\Google\\Chrome\\Application\\chrome.exe' : null,
            'C:\\Program Files\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
            'C:\\Program Files (x86)\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
            $localAppData !== '' ? $localAppData . '\\BraveSoftware\\Brave-Browser\\Application\\brave.exe' : null,
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function sanitizeHtml(string $html): string
    {
        $clean = trim($html);
        if (preg_match('/<html[\s\S]*<\/html>/i', $clean, $m)) {
            $clean = $m[0];
        }

        $clean = preg_replace('/<script[\s\S]*?<\/script>/i', '', $clean) ?? $clean;

        return $clean;
    }
}
