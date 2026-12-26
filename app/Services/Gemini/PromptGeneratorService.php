<?php

namespace App\Services\Gemini;

use RuntimeException;

class PromptGeneratorService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @return array{system_instruction: string, user_prompt_template: string, placeholders_hint: string}
     */
    public function generateFromIdea(string $userIdea, string $moduleCode = 'general_custom'): array
    {
        $cleanIdea = strip_tags(trim($userIdea));

        $domainRule = match ($moduleCode) {
            'media_policy' => "Modul: Analisis Berita & Kebijakan. WAJIB menyertakan placeholder {{title}}, {{content}}, dan {{topics_catalog}}, serta aturan klasifikasi 'policy_scope' ('kemensos', 'general_gov', 'non_policy'), 'matched_topic_slug', 'policy_stance', 'public_sentiment', dan 'sentiment_score' (-1.00 s/d +1.00).",
            'ekinerja_bkn' => "Modul: Laporan Kinerja Pegawai ASN (eKinerja BKN). WAJIB menyertakan placeholder {{periode}}, {{rhk_list}}, dan {{raw_notes}}. Wajib mencantumkan aturan ketat bahwa laporan harian disusun dalam satu dokumen utuh dan HANYA mencakup hari kerja Senin-Jumat (hari Sabtu, Minggu, dan libur ditiadakan).",
            default => "Modul: Aplikasi / Kebutuhan Umum Fleksibel. Buat placeholder variabel yang relevan dalam format {{nama_variabel}} (misalnya {{input_data}}, {{periode}}, {{format_output}}) sesuai kebutuhan arahan pengguna.",
        };

        $metaPrompt = <<<PROMPT
Susun konfigurasi prompt AI profesional dalam Bahasa Indonesia berdasarkan arahan pengguna berikut:
"{$cleanIdea}"

KONTEKS MODUL:
{$domainRule}

Kembalikan JSON berisi:
1. 'system_instruction': Peran utama dan batasan perilaku AI (2-3 kalimat tegas).
2. 'user_prompt_template': Instruksi kerja lengkap, sistematis, dan siap pakai yang memuat placeholder {{...}} sesuai konteks modul.
3. 'placeholders_hint': Daftar placeholder yang digunakan dalam template, dipisahkan koma (contoh: {{periode}}, {{rhk_list}}).
PROMPT;

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [['text' => $metaPrompt]],
            ]],
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 2048,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'system_instruction' => ['type' => 'STRING'],
                        'user_prompt_template' => ['type' => 'STRING'],
                        'placeholders_hint' => ['type' => 'STRING'],
                    ],
                    'required' => ['system_instruction', 'user_prompt_template', 'placeholders_hint'],
                ],
            ],
        ];

        $response = $this->clientService->generateContent($payload);
        $rawJson = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($rawJson, true);

        if (empty($parsed['system_instruction']) || empty($parsed['user_prompt_template'])) {
            throw new RuntimeException('Gemini AI gagal menyusun draf prompt lengkap.');
        }

        return [
            'system_instruction' => $parsed['system_instruction'],
            'user_prompt_template' => $parsed['user_prompt_template'],
            'placeholders_hint' => $parsed['placeholders_hint'] ?? '',
        ];
    }
}
