<?php

namespace App\Services\Media;

use App\Models\MediaSource;
use App\Models\MonitoredArticle;
use App\Services\Gemini\GeminiAnalysisService;
use App\Services\Gemini\GeminiClientService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SmartTrendingDiscoveryService
{
    public function __construct(
        private readonly RssXmlParserService $parserService,
        private readonly SocialMediaFetcherService $socialFetcher,
        private readonly ArticleContentExtractorService $contentExtractor,
        private readonly GeminiClientService $clientService,
        private readonly GeminiAnalysisService $analysisService
    ) {}

    /**
     * @return array{scanned: int, selected: int, analyzed: int, skipped: int, logs: array<int, array<string, string>>}
     */
    public function discoverAndAnalyze(
        MediaSource $source,
        int $userId,
        int $scanWindow = 25
    ): array {
        $rawItems = $source->source_type === 'social_media'
            ? $this->socialFetcher->fetchSocialItems($source)
            : $this->parserService->fetchItems($source);

        $allItems = array_slice($rawItems, 0, $scanWindow);

        $candidates = [];
        $skipped = 0;
        $logs = [];

        foreach ($allItems as $idx => $item) {
            $uniqueKey = ($item['link'] !== '' && $item['link'] !== $source->url)
                ? $item['link']
                : Str::slug($item['title']);
            $hash = hash('sha256', $userId . '|' . $uniqueKey);

            if (MonitoredArticle::where('user_id', $userId)->where('external_hash', $hash)->exists()) {
                $skipped++;
                continue;
            }

            $candidates[$idx] = array_merge($item, ['hash' => $hash]);
        }

        if (empty($candidates)) {
            return [
                'scanned' => count($allItems),
                'selected' => 0,
                'analyzed' => 0,
                'skipped' => $skipped,
                'logs' => [[
                    'status' => 'skipped',
                    'source' => $source->name,
                    'title' => 'Pemindaian Selesai',
                    'detail' => "Memindai {$skipped} item, seluruhnya sudah pernah diproses sebelumnya.",
                ]],
            ];
        }

        $selectedIndexes = $this->filterRelevantWithGemini($candidates);
        $analyzed = 0;

        foreach ($candidates as $idx => $item) {
            if (! in_array($idx, $selectedIndexes, true)) {
                $logs[] = [
                    'status' => 'skipped',
                    'source' => $source->name,
                    'title' => Str::limit($item['title'], 75),
                    'detail' => 'Disaring AI (Bukan isu kebijakan / opini publik strategis)',
                ];
                continue;
            }

            $validUrl = filter_var($item['link'], FILTER_VALIDATE_URL) ? Str::limit($item['link'], 490) : null;
            $fullContent = $source->source_type === 'social_media'
                ? $item['content']
                : $this->contentExtractor->extractFullText($validUrl, $item['content']);

            $article = MonitoredArticle::create([
                'user_id' => $userId,
                'media_source_id' => $source->id,
                'title' => Str::limit($item['title'], 290),
                'article_url' => $validUrl,
                'external_hash' => $item['hash'],
                'raw_content' => Str::limit($fullContent, 24000),
                'published_at' => $item['published_at'],
                'status' => 'pending',
            ]);

            try {
                $result = $this->analysisService->analyzeArticle($article);
                $analyzed++;

                $sentimentText = match ($result->public_sentiment) {
                    'positive' => 'Positif',
                    'negative' => 'Negatif',
                    default => 'Netral',
                };

                $logs[] = [
                    'status' => 'success',
                    'source' => $source->name,
                    'title' => Str::limit($item['title'], 75),
                    'detail' => "Terdeteksi AI ({$result->policy_scope} | {$sentimentText}: {$result->sentiment_score})",
                ];
            } catch (Throwable $e) {
                Log::warning('Gagal analisis mendalam item terpilih', ['error' => $e->getMessage()]);
                $logs[] = [
                    'status' => 'failed',
                    'source' => $source->name,
                    'title' => Str::limit($item['title'], 75),
                    'detail' => 'Gagal Analisis: ' . Str::limit($e->getMessage(), 100),
                ];
            }
        }

        return [
            'scanned' => count($allItems),
            'selected' => count($selectedIndexes),
            'analyzed' => $analyzed,
            'skipped' => $skipped,
            'logs' => $logs,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, int>
     */
    private function filterRelevantWithGemini(array $candidates): array
    {
        $listLines = [];
        foreach ($candidates as $idx => $item) {
            $snippet = Str::limit($item['content'], 180);
            $listLines[] = "[ID:{$idx}] {$item['title']} — {$snippet}";
        }

        $catalog = implode("\n", $listLines);

        $prompt = <<<PROMPT
Anda adalah Sistem Radar Intelijen Berita & Sosial Media Nasional. Dari daftar item berikut, pilih maksimal 8 ID yang PALING RELEVAN dengan:
1. Kebijakan, program, atau kinerja pemerintah pusat/daerah (Kementerian Sosial/Bansos/DTKS/Sekolah Rakyat, Makan Bergizi Gratis/MBG, Koperasi Desa/Kopdes, ekonomi, pangan, hukum, layanan publik).
2. Isu publik yang memicu reaksi sentimen positif atau negatif kuat di masyarakat.
Abaikan konten hiburan/artis atau gosip selebriti.

DAFTAR ITEM:
{$catalog}
PROMPT;

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'maxOutputTokens' => 512,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'selected_ids' => [
                            'type' => 'ARRAY',
                            'items' => ['type' => 'INTEGER'],
                        ],
                    ],
                    'required' => ['selected_ids'],
                ],
            ],
        ];

        try {
            $response = $this->clientService->generateContent($payload);
            $jsonText = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode($jsonText, true);

            return array_map('intval', $parsed['selected_ids'] ?? []);
        } catch (Throwable) {
            return array_slice(array_keys($candidates), 0, 5);
        }
    }
}
