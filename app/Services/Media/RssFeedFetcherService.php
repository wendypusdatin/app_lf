<?php

namespace App\Services\Media;

use App\Models\MediaSource;
use App\Models\MonitoredArticle;
use App\Services\Gemini\GeminiAnalysisService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class RssFeedFetcherService
{
    public function __construct(
        private readonly RssXmlParserService $parserService,
        private readonly GeminiAnalysisService $analysisService
    ) {}

    /**
     * Memproses item dari RssXmlParserService, menganalisis via Gemini AI, dan mencatat log progress.
     *
     * @return array{fetched: int, analyzed: int, failed: int, skipped: int, logs: array<int, array<string, string>>}
     */
    public function fetchAndAnalyzeFromSource(
        MediaSource $source,
        int $userId,
        int $maxItems = 5
    ): array {
        $items = $this->parserService->fetchItems($source);

        $fetched = 0;
        $analyzed = 0;
        $failed = 0;
        $skipped = 0;
        $logs = [];

        foreach ($items as $item) {
            if ($fetched >= $maxItems) {
                break;
            }

            $title = $item['title'];
            $link = $item['link'];
            $uniqueKey = ($link !== '' && $link !== $source->url) ? $link : Str::slug($title);
            $hash = hash('sha256', $userId . '|' . $uniqueKey);

            $exists = MonitoredArticle::where('user_id', $userId)
                ->where('external_hash', $hash)
                ->exists();

            if ($exists) {
                $skipped++;
                $logs[] = [
                    'status' => 'skipped',
                    'source' => $source->name,
                    'title' => Str::limit($title, 80),
                    'detail' => 'Dilewati (sudah pernah ditarik sebelumnya)',
                ];
                continue;
            }

            $article = MonitoredArticle::create([
                'user_id' => $userId,
                'media_source_id' => $source->id,
                'title' => Str::limit($title, 290),
                'article_url' => filter_var($link, FILTER_VALIDATE_URL) ? Str::limit($link, 490) : null,
                'external_hash' => $hash,
                'raw_content' => Str::limit($item['content'], 24000),
                'published_at' => $item['published_at'],
                'status' => 'pending',
            ]);

            $fetched++;

            try {
                $result = $this->analysisService->analyzeArticle($article);
                $analyzed++;

                $sentimentLabel = match ($result->public_sentiment) {
                    'positive' => 'Positif',
                    'negative' => 'Negatif',
                    default => 'Netral',
                };

                $logs[] = [
                    'status' => 'success',
                    'source' => $source->name,
                    'title' => Str::limit($title, 80),
                    'detail' => "Berhasil ({$result->policy_scope} | Sentimen: {$sentimentLabel} [{$result->sentiment_score}])",
                ];
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Gagal analisis otomatis artikel RSS', [
                    'article_id' => $article->id,
                    'error' => $e->getMessage(),
                ]);

                $logs[] = [
                    'status' => 'failed',
                    'source' => $source->name,
                    'title' => Str::limit($title, 80),
                    'detail' => 'Gagal Analisis AI: ' . Str::limit($e->getMessage(), 120),
                ];
            }
        }

        return [
            'fetched' => $fetched,
            'analyzed' => $analyzed,
            'failed' => $failed,
            'skipped' => $skipped,
            'logs' => $logs,
        ];
    }
}
