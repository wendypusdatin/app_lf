<?php

namespace App\Services\AiTemplate;

use App\Models\AiTemplate;
use Illuminate\Support\Collection;

class AiTemplateSimilarityService
{
    /**
     * Mencari template yang mirip berdasarkan varian kata pada nama atau topik
     * (misal: "Analis Sepak Bola" vs "Analisis Pertandingan Sepakbola").
     *
     * @return Collection<int, array{id: int, name: string, category: string, score: float}>
     */
    public function findSimilarTemplates(string $queryText, ?int $ignoreId = null): Collection
    {
        $normalizedQuery = $this->normalizeWords($queryText);
        if (mb_strlen($normalizedQuery) < 4) {
            return collect();
        }

        $queryTokens = $this->extractSignificantTokens($normalizedQuery);

        return AiTemplate::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get(['id', 'name', 'category', 'ai_topic_seed'])
            ->map(function (AiTemplate $tpl) use ($normalizedQuery, $queryTokens): array {
                $targetName = $this->normalizeWords((string) $tpl->name);
                $targetCombined = trim($targetName . ' ' . $this->normalizeWords((string) $tpl->ai_topic_seed));

                similar_text($normalizedQuery, $targetName, $percentName);

                $targetTokens = $this->extractSignificantTokens($targetCombined);
                $overlap = count(array_intersect($queryTokens, $targetTokens));
                $tokenScore = ! empty($queryTokens)
                    ? ($overlap / count($queryTokens)) * 100
                    : 0.0;

                $finalScore = max($percentName, $tokenScore);

                return [
                    'id' => (int) $tpl->id,
                    'name' => (string) $tpl->name,
                    'category' => (string) ($tpl->category ?? 'Umum'),
                    'score' => round($finalScore, 1),
                ];
            })
            ->filter(fn (array $item): bool => $item['score'] >= 50.0)
            ->sortByDesc('score')
            ->take(3)
            ->values();
    }

    /**
     * Daftar opsi dropdown untuk memilih template yang sudah ada sebagai basis kustomisasi.
     *
     * @return array<int, string>
     */
    public function getBaseTemplateOptions(?int $ignoreId = null): array
    {
        return AiTemplate::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category'])
            ->mapWithKeys(fn (AiTemplate $t): array => [
                $t->id => "[{$t->category}] {$t->name}",
            ])
            ->all();
    }

    /**
     * Daftar kategori dinamis gabungan bawaan + kategori yang pernah dibuat pengguna.
     *
     * @return array<string, string>
     */
    public function getDynamicCategories(): array
    {
        $defaults = [
            'Tata Kelola & SOP',
            'Analisis Data & Statistika',
            'Infrastruktur & Keamanan TI',
            'Olahraga & Analisis Taktik',
            'Riset, Kebijakan & Hukum',
            'Umum & Produktivitas',
        ];

        $existing = AiTemplate::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->all();

        $merged = array_values(array_unique(array_merge($defaults, $existing)));

        return array_combine($merged, $merged) ?: [];
    }

    private function normalizeWords(string $text): string
    {
        $lower = mb_strtolower(trim($text));
        // Satukan variasi penulisan kata majemuk umum (misal: "sepak bola" <-> "sepakbola", "analis" <-> "analisis")
        $lower = str_replace(['sepak bola', 'analisa', 'analisis'], ['sepakbola', 'analis', 'analis'], $lower);
        $clean = preg_replace('/[^a-z0-9\s]/u', ' ', $lower) ?? $lower;

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    /**
     * @return array<int, string>
     */
    private function extractSignificantTokens(string $normalized): array
    {
        $stopWords = ['dan', 'yang', 'untuk', 'dari', 'pada', 'dengan', 'atau', 'template', 'buatkan', 'membuat', 'dalam'];
        $tokens = array_filter(
            explode(' ', $normalized),
            fn (string $w): bool => mb_strlen($w) >= 3 && ! in_array($w, $stopWords, true)
        );

        return array_values(array_unique($tokens));
    }
}
