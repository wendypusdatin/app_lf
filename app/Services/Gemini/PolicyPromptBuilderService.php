<?php

namespace App\Services\Gemini;

use App\Models\AnalysisPromptTemplate;

class PolicyPromptBuilderService
{
    /**
     * @param  array<int, array<string, mixed>>  $activeTopics
     */
    public function buildPayload(string $title, string $content, array $activeTopics): array
    {
        $allowedSlugs = ['none'];
        $topicsCatalog = "Tidak ada master topik terdaftar. Gunakan 'none'.";

        if (! empty($activeTopics)) {
            $lines = [];
            foreach ($activeTopics as $topic) {
                $allowedSlugs[] = $topic['slug'];
                $desc = ! empty($topic['description']) ? " ({$topic['description']})" : '';
                $lines[] = "- slug: '{$topic['slug']}' | nama: '{$topic['name']}' | cakupan: '{$topic['scope']}'{$desc}";
            }
            $topicsCatalog = implode("\n", $lines);
        }

        $template = AnalysisPromptTemplate::getActiveTemplate();

        $compiledPrompt = str_replace(
            ['{{title}}', '{{content}}', '{{topics_catalog}}'],
            [$title, $content, $topicsCatalog],
            $template->user_prompt_template
        );

        return [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $template->system_instruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $compiledPrompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => (float) ($template->temperature ?? 0.1),
                'maxOutputTokens' => 2048,
                'responseMimeType' => 'application/json',
                'responseSchema' => $this->buildResponseSchema($allowedSlugs),
            ],
        ];
    }

    /**
     * @param  array<int, string>  $allowedSlugs
     */
    private function buildResponseSchema(array $allowedSlugs): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'general_category' => ['type' => 'STRING'],
                'matched_topic_slug' => ['type' => 'STRING', 'enum' => $allowedSlugs],
                'policy_scope' => ['type' => 'STRING', 'enum' => ['kemensos', 'general_gov', 'non_policy']],
                'policy_stance' => ['type' => 'STRING', 'enum' => ['pro_policy', 'contra_policy', 'neutral_policy', 'non_policy']],
                'public_sentiment' => ['type' => 'STRING', 'enum' => ['positive', 'negative', 'neutral']],
                'sentiment_score' => ['type' => 'NUMBER'],
                'policy_topic' => ['type' => 'STRING'],
                'executive_summary' => ['type' => 'STRING'],
                'public_reaction_notes' => ['type' => 'STRING'],
                'key_entities' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'trending_keywords' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
            'required' => [
                'general_category',
                'matched_topic_slug',
                'policy_scope',
                'policy_stance',
                'public_sentiment',
                'sentiment_score',
                'executive_summary',
            ],
        ];
    }
}
