<?php

namespace App\Services\Gemini;

use App\Models\AiSession;
use App\Services\System\ActivityLoggerService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GeminiClientService
{
    public function __construct(
        private readonly ActivityLoggerService $logger,
        private readonly GeminiKeyPoolService $keyPool,
        private readonly GeminiPayloadHelper $payloadHelper,
        private readonly GeminiImageClientService $imageClient
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function generateContent(array $payload): array
    {
        @set_time_limit((int) config('gemini.php_time_limit', 300));

        $connectTimeout = max(5, (int) config('gemini.connect_timeout', 10));
        $requestTimeout = max(15, (int) config('gemini.request_timeout', 60));
        $moduleName = $this->logger->detectCurrentModule();

        $payload['generationConfig'] = array_merge([
            'temperature' => (float) config('gemini.default_temperature', 0.35),
            'maxOutputTokens' => (int) config('gemini.default_max_output_tokens', 8192),
        ], $payload['generationConfig'] ?? []);

        $modelsToTry = $this->payloadHelper->buildModelFallbackList();
        $candidateKeys = $this->keyPool->getCandidateKeys();
        $host = implode('.', ['generativelanguage', 'googleapis', 'com']);
        $lastError = 'Gagal terhubung ke Gemini API.';

        foreach ($modelsToTry as $modelName) {
            $cleanModel = str_replace('models/', '', $modelName);
            $endpoint = "https://{$host}/v1beta/models/{$cleanModel}:generateContent";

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
                    $lastError = "Timeout ({$cleanModel} | {$keyName}): " . $e->getMessage();
                    continue;
                }

                $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

                if ($response->successful()) {
                    $data = $response->json() ?? [];
                    if (($data['candidates'][0]['finishReason'] ?? 'STOP') === 'MAX_TOKENS') {
                        $lastError = "Output AI terpotong (MAX_TOKENS) pada {$cleanModel}, mencoba ulang.";
                        break;
                    }

                    $this->keyPool->markSuccess($keyId);
                    $this->logger->log(
                        $moduleName,
                        'ai_analysis',
                        'success',
                        "Eksekusi AI Berhasil ({$cleanModel})",
                        "Selesai dalam " . round($durationMs / 1000, 2) . " detik menggunakan token: {$keyName}.",
                        ['model' => $cleanModel, 'key_name' => $keyName, 'duration_ms' => $durationMs, 'total_tokens' => $data['usageMetadata']['totalTokenCount'] ?? null]
                    );

                    return $data;
                }

                $status = $response->status();
                $apiMessage = (string) ($response->json('error.message') ?? "HTTP {$status}");
                $lastError = "Gemini API Error ({$cleanModel} | {$keyName}): {$apiMessage}";
                $isOverloaded = in_array($status, [429, 500, 502, 503, 504], true)
                    || str_contains(strtolower($apiMessage), 'high demand')
                    || str_contains(strtolower($apiMessage), 'overloaded');

                if ($status === 404) {
                    break;
                }
                if ($status === 429) {
                    $this->keyPool->markFailed($keyId, $status, $apiMessage);
                    continue;
                }
                if ($isOverloaded) {
                    if ($attemptIdx < count($candidateKeys) - 1) {
                        usleep(600000);
                        continue;
                    }
                    break;
                }

                $this->keyPool->markFailed($keyId, $status, $apiMessage);
            }
        }

        throw new RuntimeException($lastError);
    }

    /**
     * @return array{binary: string, mime: string}
     */
    public function generateImage(string $prompt, string $aspectRatio = '16:9'): array
    {
        return $this->imageClient->generateImage($prompt, $aspectRatio);
    }

    /**
     * @param  array<int, array<string, mixed>>|AiSession  $contents
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    public function buildPayload(array | AiSession $contents, ?string $systemInstruction = null, array $parameters = []): array
    {
        return $this->payloadHelper->buildPayload($contents, $systemInstruction, $parameters);
    }

    public function askText(string $prompt, ?string $systemInstruction = null, ?float $temperature = null): string
    {
        $payload = $this->buildPayload(
            [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            $systemInstruction,
            $temperature !== null ? ['temperature' => $temperature] : []
        );

        $res = $this->generateContent($payload);

        return trim((string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? ''));
    }

    public function formatSafeHtml(string $markdown): string
    {
        return $this->payloadHelper->formatSafeHtml($markdown);
    }
}
