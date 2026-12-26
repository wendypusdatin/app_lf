<?php

namespace App\Services\Gemini;

use App\Models\MonitoredArticle;
use App\Models\PolicyTopic;
use App\Services\Media\ArticleContentExtractorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class GeminiAnalysisService
{
    public function __construct(
        private readonly GeminiClientService $clientService,
        private readonly PolicyPromptBuilderService $promptBuilder,
        private readonly ArticleContentExtractorService $contentExtractor
    ) {}

    public function analyzeArticle(MonitoredArticle $article): MonitoredArticle
    {
        $cleanTitle = strip_tags(trim($article->title));
        $currentContent = strip_tags(trim($article->raw_content));

        // Jika teks masih singkat (< 400 karakter) dan ada URL artikel, tarik teks lengkapnya dulu
        if (mb_strlen($currentContent) < 400 && ! empty($article->article_url)) {
            $extracted = $this->contentExtractor->extractFullText($article->article_url, $currentContent);
            if (mb_strlen($extracted) > mb_strlen($currentContent)) {
                $currentContent = $extracted;
                $article->update(['raw_content' => Str::limit($currentContent, 24000)]);
            }
        }

        $activeTopics = PolicyTopic::where('is_active', true)
            ->orderBy('scope')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'scope', 'description']);

        $payload = $this->promptBuilder->buildPayload(
            $cleanTitle,
            $currentContent,
            $activeTopics->toArray()
        );

        $responseData = $this->clientService->generateContent($payload);
        $rawJsonText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (empty($rawJsonText)) {
            $article->update(['status' => 'failed']);
            throw new RuntimeException('Gemini AI tidak mengembalikan data JSON analisis.');
        }

        $parsed = json_decode($rawJsonText, true);

        if (! is_array($parsed)) {
            $article->update(['status' => 'failed']);
            throw new RuntimeException('Format JSON dari Gemini AI tidak valid.');
        }

        $validated = $this->validateAiOutput($parsed);

        $matchedTopic = null;
        if (! empty($validated['matched_topic_slug']) && $validated['matched_topic_slug'] !== 'none') {
            $matchedTopic = $activeTopics->firstWhere('slug', $validated['matched_topic_slug']);
        }

        $legacyAspect = $this->mapToLegacyAspect($matchedTopic?->slug);

        return DB::transaction(function () use ($article, $validated, $matchedTopic, $legacyAspect, $responseData) {
            $article->update([
                'policy_topic_id' => $matchedTopic?->id,
                'general_category' => strip_tags($validated['general_category']),
                'policy_scope' => $matchedTopic?->scope ?? $validated['policy_scope'],
                'kemensos_aspect' => $legacyAspect,
                'policy_stance' => $validated['policy_stance'],
                'public_sentiment' => $validated['public_sentiment'],
                'sentiment_score' => $validated['sentiment_score'],
                'executive_summary' => strip_tags($validated['executive_summary']),
                'ai_insights' => [
                    'matched_topic_name' => $matchedTopic?->name ?? strip_tags($validated['policy_topic'] ?? 'Umum'),
                    'policy_topic' => strip_tags($validated['policy_topic'] ?? '-'),
                    'key_entities' => array_map('strip_tags', $validated['key_entities'] ?? []),
                    'trending_keywords' => array_map('strip_tags', $validated['trending_keywords'] ?? []),
                    'public_reaction_notes' => strip_tags($validated['public_reaction_notes'] ?? ''),
                    'model' => config('services.gemini.model'),
                    'usage' => $responseData['usageMetadata'] ?? null,
                ],
                'status' => 'analyzed',
            ]);

            return $article->fresh();
        });
    }

    private function validateAiOutput(array $data): array
    {
        return Validator::make($data, [
            'general_category' => ['required', 'string', 'max:100'],
            'matched_topic_slug' => ['required', 'string', 'max:160'],
            'policy_scope' => ['required', 'in:kemensos,general_gov,non_policy'],
            'policy_stance' => ['required', 'in:pro_policy,contra_policy,neutral_policy,non_policy'],
            'public_sentiment' => ['required', 'in:positive,negative,neutral'],
            'sentiment_score' => ['required', 'numeric', 'min:-1', 'max:1'],
            'policy_topic' => ['nullable', 'string', 'max:255'],
            'executive_summary' => ['required', 'string', 'max:2000'],
            'public_reaction_notes' => ['nullable', 'string', 'max:1000'],
            'key_entities' => ['nullable', 'array'],
            'trending_keywords' => ['nullable', 'array'],
        ])->validate();
    }

    private function mapToLegacyAspect(?string $slug): string
    {
        if (empty($slug)) {
            return 'bukan_kemensos';
        }

        $allowed = [
            'akurasi_data',
            'penyaluran_bansos',
            'penyalahgunaan_korupsi',
            'politisasi_bansos',
            'pengawasan_sekolah_rakyat',
        ];

        $normalized = Str::replace('-', '_', $slug);

        return in_array($normalized, $allowed, true) ? $normalized : 'bukan_kemensos';
    }
}
