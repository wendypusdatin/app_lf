<?php

namespace App\Services\AiTemplate;

use App\Services\Gemini\GeminiClientService;
use RuntimeException;

class AiTemplateArchitectService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @return array<string, string>
     */
    public function draftSixElements(string $topicOrGoal, string $category = 'Umum & Produktivitas'): array
    {
        $prompt = "Anda adalah Arsitek Prompt AI yang menyusun template terstruktur dengan 6 elemen standar (role, context, task, constraints, format_output, input_data).\n\n"
            . "Topik / Tujuan Template: \"{$topicOrGoal}\"\n"
            . "Kategori: \"{$category}\"\n\n"
            . "Susun rancangan ke-6 variabel dalam Bahasa Indonesia yang lugas dan alami seperti tulisan praktisi manusia biasa:\n"
            . "1. name: Nama template singkat.\n"
            . "2. role_prompt: Peran dan keahlian spesifik AI.\n"
            . "3. context_prompt: Latar belakang situasi dan ruang lingkup.\n"
            . "4. task_prompt: Langkah-langkah tugas utama terhadap {input_data}.\n"
            . "5. constraints_prompt: Batasan aturan dan larangan gaya bahasa kaku/klise AI.\n"
            . "6. format_output_prompt: Deskripsi penyajian hasil yang rapi.\n"
            . "7. input_data_label: Label petunjuk bahan mentah untuk pengguna.\n"
            . "8. input_data_example: Contoh singkat isi {input_data}.";

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 2048,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name' => ['type' => 'STRING'],
                        'role_prompt' => ['type' => 'STRING'],
                        'context_prompt' => ['type' => 'STRING'],
                        'task_prompt' => ['type' => 'STRING'],
                        'constraints_prompt' => ['type' => 'STRING'],
                        'format_output_prompt' => ['type' => 'STRING'],
                        'input_data_label' => ['type' => 'STRING'],
                        'input_data_example' => ['type' => 'STRING'],
                    ],
                    'required' => [
                        'name', 'role_prompt', 'context_prompt', 'task_prompt',
                        'constraints_prompt', 'format_output_prompt', 'input_data_label', 'input_data_example',
                    ],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode((string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? ''), true);

        if (! is_array($parsed) || empty($parsed['role_prompt'])) {
            throw new RuntimeException('AI gagal merancang 6 elemen template dari topik tersebut.');
        }

        return $parsed;
    }

    /**
     * @return array{widgets: array<int, string>, custom_structure: string}
     */
    public function recommendStructure(array $elements): array
    {
        $role = trim((string) ($elements['role_prompt'] ?? ''));
        $context = trim((string) ($elements['context_prompt'] ?? ''));
        $task = trim((string) ($elements['task_prompt'] ?? ''));
        $validCodes = implode(', ', array_keys(AiTemplateVisualPromptBuilder::catalogOptions()));

        $prompt = "Analisis template berikut dan rekomendasikan komponen visual & statistika terbaik (universal untuk bidang apa pun):\n"
            . "- Role: {$role}\n- Context: {$context}\n- Task: {$task}\n\n"
            . "Pilih 3 sampai 5 kode komponen yang paling cocok dari daftar berikut:\n{$validCodes}\n\n"
            . "Lalu tuliskan custom_structure berisi kerangka susunan bab yang paling ideal.";

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.35,
                'maxOutputTokens' => 1024,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'widgets' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                        'custom_structure' => ['type' => 'STRING'],
                    ],
                    'required' => ['widgets', 'custom_structure'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode((string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? ''), true);

        return [
            'widgets' => is_array($parsed['widgets'] ?? null) ? $parsed['widgets'] : ['executive_summary', 'narrative', 'table', 'bar_chart'],
            'custom_structure' => trim((string) ($parsed['custom_structure'] ?? '')),
        ];
    }
}
