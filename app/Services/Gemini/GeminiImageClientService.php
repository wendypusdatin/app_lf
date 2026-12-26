<?php

namespace App\Services\Gemini;

use App\Services\System\ActivityLoggerService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GeminiImageClientService
{
    public function __construct(
        private readonly ActivityLoggerService $logger,
        private readonly GeminiKeyPoolService $keyPool
    ) {}

    /**
     * @return array{binary: string, mime: string}
     */
    public function generateImage(string $prompt, string $aspectRatio = '16:9'): array
    {
        @set_time_limit((int) config('gemini.php_time_limit', 300));

        $connectTimeout = max(5, (int) config('gemini.connect_timeout', 10));
        $requestTimeout = max(30, (int) config('gemini.request_timeout', 90));
        $moduleName = $this->logger->detectCurrentModule();

        $candidateKeys = $this->keyPool->getCandidateKeys();
        $host = implode('.', ['generativelanguage', 'googleapis', 'com']);
        $firstApiKey = $candidateKeys[0]['key'] ?? '';

        $imageModels = $this->discoverImageModels($host, $firstApiKey);
        $meaningfulError = null;
        $lastError = 'Tidak ada model image generation yang aktif pada akun Gemini API Anda.';

        foreach ($imageModels as $modelName) {
            $cleanModel = str_replace('models/', '', trim($modelName));
            $isImagen = str_starts_with($cleanModel, 'imagen-');
            $endpoint = $isImagen
                ? "https://{$host}/v1beta/models/{$cleanModel}:predict"
                : "https://{$host}/v1beta/models/{$cleanModel}:generateContent";

            $payload = $isImagen
                ? [
                    'instances' => [['prompt' => $prompt]],
                    'parameters' => ['sampleCount' => 1, 'aspectRatio' => $aspectRatio, 'outputOptions' => ['mimeType' => 'image/png']],
                ]
                : [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseModalities' => ['IMAGE']],
                ];

            foreach ($candidateKeys as $attemptIdx => $keyInfo) {
                $keyId = $keyInfo['id'];
                $keyName = $keyInfo['name'];
                $apiKey = $keyInfo['key'];
                $startedAt = microtime(true);

                try {
                    $response = Http::connectTimeout($connectTimeout)
                        ->timeout($requestTimeout)
                        ->withHeaders(['x-goog-api-key' => $apiKey, 'Content-Type' => 'application/json'])
                        ->post($endpoint, $payload);
                } catch (Throwable $e) {
                    $lastError = "Timeout Image ({$cleanModel} | {$keyName}): " . $e->getMessage();
                    $meaningfulError ??= $lastError;
                    continue;
                }

                $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

                if ($response->successful()) {
                    $data = $response->json() ?? [];
                    $base64 = $isImagen
                        ? ($data['predictions'][0]['bytesBase64Encoded'] ?? null)
                        : null;
                    $mime = $isImagen
                        ? (string) ($data['predictions'][0]['mimeType'] ?? 'image/png')
                        : 'image/png';

                    if (! $isImagen) {
                        foreach ($data['candidates'][0]['content']['parts'] ?? [] as $part) {
                            if (! empty($part['inlineData']['data'])) {
                                $base64 = $part['inlineData']['data'];
                                $mime = (string) ($part['inlineData']['mimeType'] ?? 'image/png');
                                break;
                            }
                        }
                    }

                    if (is_string($base64) && $base64 !== '') {
                        $binary = base64_decode($base64, true);
                        if ($binary !== false && $binary !== '') {
                            $this->keyPool->markSuccess($keyId);
                            $this->logger->log(
                                $moduleName,
                                'ai_image',
                                'success',
                                "Generate Screenshot AI Berhasil ({$cleanModel})",
                                "Selesai dalam " . round($durationMs / 1000, 2) . " detik menggunakan token: {$keyName}.",
                                ['model' => $cleanModel, 'key_name' => $keyName, 'duration_ms' => $durationMs]
                            );

                            return ['binary' => $binary, 'mime' => $mime];
                        }
                    }

                    $lastError = "Model {$cleanModel} merespons tanpa data gambar.";
                    $meaningfulError ??= $lastError;
                    break;
                }
                $status = $response->status();
                $apiMessage = (string) ($response->json('error.message') ?? "HTTP {$status}");
                $lastError = "Gemini Image Error ({$cleanModel} | {$keyName}): {$apiMessage}";

                if ($status === 404 || $status === 400) {
                    $meaningfulError = $status === 400 ? $lastError : $meaningfulError;
                    break;
                }

                $meaningfulError = $lastError;

                if (in_array($status, [429, 500, 502, 503, 504], true)) {
                    if ($attemptIdx < count($candidateKeys) - 1) {
                        usleep(600000);
                        continue;
                    }
                    break;
                }

                $this->keyPool->markFailed($keyId, $status, $apiMessage);
            }
        }

        throw new RuntimeException($meaningfulError ?? $lastError);
    }

    /**
     * @return array<int, string>
     */
    private function discoverImageModels(string $host, string $apiKey): array
    {
        $defaults = [
            (string) config('gemini.image_model', 'gemini-2.5-flash-image'),
            'gemini-2.5-flash-image',
            'gemini-2.0-flash-preview-image-generation',
            'imagen-4.0-generate-001',
            'imagen-3.0-generate-001',
        ];

        $discovered = [];
        if ($apiKey !== '') {
            try {
                $res = Http::connectTimeout(5)
                    ->timeout(10)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->get("https://{$host}/v1beta/models");

                if ($res->successful()) {
                    foreach ($res->json('models', []) as $m) {
                        $name = str_replace('models/', '', (string) ($m['name'] ?? ''));
                        if ($name !== '' && (str_contains($name, 'image') || str_contains($name, 'imagen'))) {
                            $discovered[] = $name;
                        }
                    }
                }
            } catch (Throwable) {
            }
        }

        return array_values(array_unique(array_filter(array_merge($discovered, $defaults))));
    }
}
