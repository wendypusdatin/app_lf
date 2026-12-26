<?php

namespace App\Services\Gemini;

use App\Models\AiMessage;
use App\Models\AiSession;
use App\Models\AiTemplate;
use Illuminate\Support\Str;

class GeminiPayloadHelper
{
    public function __construct(
        private readonly WebContentFetcherService $webFetcher
    ) {}

    /**
     * @param  array<int, array<string, mixed>>|AiSession  $contentsOrSession
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    public function buildPayload(
        array | AiSession $contentsOrSession,
        ?string $systemInstructionOrPrompt = null,
        array $parameters = []
    ): array {
        if ($contentsOrSession instanceof AiSession) {
            return $this->buildPayloadFromSession($contentsOrSession, (string) $systemInstructionOrPrompt);
        }

        $temp = (float) ($parameters['temperature'] ?? config('gemini.default_temperature', 0.35));
        $maxTokens = max(8192, (int) ($parameters['max_tokens'] ?? config('gemini.default_max_output_tokens', 8192)));

        $payload = [
            'contents' => $contentsOrSession,
            'generationConfig' => [
                'temperature' => max(0.0, min(1.5, $temp)),
                'maxOutputTokens' => $maxTokens,
            ],
        ];

        if ($systemInstructionOrPrompt !== null && trim($systemInstructionOrPrompt) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [['text' => $systemInstructionOrPrompt]],
            ];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayloadFromSession(AiSession $session, string $latestPrompt): array
    {
        $session->loadMissing('template');
        $template = $session->template;

        $historyLimit = max(2, (int) config('gemini.max_history_messages', 20));
        $messages = AiMessage::where('ai_session_id', $session->id)
            ->orderByDesc('id')
            ->limit($historyLimit)
            ->get(['role', 'content'])
            ->reverse()
            ->values();

        $contents = [];
        foreach ($messages as $msg) {
            $role = $msg->role === 'model' ? 'model' : 'user';
            $text = trim((string) $msg->content);
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        $parameters = ($template && is_array($template->parameters)) ? $template->parameters : [];
        $dataMode = (string) ($parameters['data_source_mode'] ?? 'strict_input');
        $trustedDomains = trim((string) ($parameters['trusted_domains'] ?? ''));

        $cleanLatest = trim($latestPrompt);
        if ($cleanLatest !== '') {
            $effectiveLatest = $cleanLatest . $this->webFetcher->extractWebContextFromText($cleanLatest, $trustedDomains);

            $last = end($contents);
            if (! $last || $last['role'] !== 'user') {
                $contents[] = [
                    'role' => 'user',
                    'parts' => [['text' => $effectiveLatest]],
                ];
            } else {
                $lastIdx = count($contents) - 1;
                $contents[$lastIdx]['parts'][0]['text'] = $effectiveLatest;
            }
        }

        $chatInstruction = $this->buildConversationalInstruction($template, $dataMode, $parameters);

        return $this->buildPayload($contents, $chatInstruction, $parameters);
    }
    /**
     * @param  array<string, mixed>  $parameters
     */
    private function buildConversationalInstruction(?AiTemplate $template, string $dataMode = 'strict_input', array $parameters = []): ?string
    {
        $visualCapabilityRule = "ATURAN RENDER GRAFIK & VISUAL BERWARNA (WAJIB):\n"
            . "- Halaman chat ini mendukung rendering langsung elemen <svg> berwarna secara native di browser.\n"
            . "- Setiap kali pengguna meminta grafik (batang horizontal/vertikal, garis, donat/pie, radar), diagram, atau peta formasi 2D, ANDA DILARANG KERAS membuat mockup teks ASCII (seperti '||||||' atau '---') maupun menyuruh pengguna membuatnya di Excel/Tableau.\n"
            . "- Langsung gambar visualisasinya menggunakan kode HTML inline <svg viewBox=\"0 0 680 340\" width=\"680\" height=\"340\" style=\"max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;margin:10px 0;\"> berwarna cerah dan kontras (misal merah #dc2626 untuk kelompok tertinggi, biru #2563eb untuk kelompok terendah).\n"
            . "- ATURAN ANTI-TABRAKAN TEKS & GARIS SVG: (1) Beri jarak aman minimal 16px antara angka nilai di ujung batang dengan garis referensi vertikal; (2) Jika ada garis referensi vertikal (seperti Rata-Rata Nasional), letakkan label teks garis referensi tersebut di BAGIAN PALING ATAS area grafik (di atas batang pertama, BUKAN di bagian bawah sejajar batang terakhir) dan beri kotak latar putih <rect fill=\"#ffffff\" stroke=\"#cbd5e1\" rx=\"4\"/> tepat di belakang teks label garis referensi agar tidak pernah menabrak angka batang.";

        $sourcePolicyRule = match ($dataMode) {
            'general_knowledge' => "KEBIJAKAN SUMBER DATA & TAUTAN:\n- Anda boleh menggunakan pengetahuan umum yang relevan serta isi referensi tautan yang dilampirkan pengguna selama tetap berada di dalam ruang lingkup keahlian Anda.\n- Jika menyebutkan judul artikel atau tabel dari blok 'ISI REFERENSI SUMBER WEB TERVERIFIKASI', WAJIB sertakan tautan URL klik-langsungnya dalam format Markdown `[Judul Artikel / Tabel](URL)`.",
            default => "KEBIJAKAN SUMBER DATA KETAT & TAUTAN REFERENSI:\n- Gunakan HANYA data, angka, variabel, dan isi referensi dari blok 'ISI REFERENSI SUMBER WEB TERVERIFIKASI' atau lampiran pengguna. Dilarang mengarang angka statistik yang tidak tertulis.\n- WAJIB TAUTAN KLIK-LANGSUNG: Setiap kali Anda menyebutkan judul artikel, publikasi, atau tabel yang ditemukan dari 'ISI REFERENSI SUMBER WEB TERVERIFIKASI', WAJIB tampilkan dalam format tautan aktif `[Judul Artikel / Tabel](URL)` menggunakan URL persis yang tertera pada blok referensi tersebut agar pengguna dapat langsung mengklik dan membuka halaman aslinya.",
        };

        if (! $template) {
            return "Anda adalah Asisten AI yang membantu pengguna berdiskusi secara luwes, ringkas, langsung ke inti, dan menggunakan bahasa Indonesia yang alami.\n\n{$sourcePolicyRule}\n\n{$visualCapabilityRule}";
        }

        $parts = [
            "Identitas & Spesialisasi Anda: \"{$template->name}\" (Kategori: {$template->category}).",
        ];

        if (trim((string) $template->role_prompt) !== '') {
            $parts[] = 'Peran Anda: ' . trim((string) $template->role_prompt);
        }
        if (trim((string) $template->context_prompt) !== '') {
            $parts[] = 'Ruang Lingkup Keahlian: ' . trim((string) $template->context_prompt);
        }
        if (trim((string) $template->constraints_prompt) !== '') {
            $parts[] = 'Aturan Gaya Bahasa: ' . trim((string) $template->constraints_prompt);
        }

        $parts[] = "BATASAN RUANG LINGKUP:\n"
            . "- Anda HANYA boleh menjawab pertanyaan yang berkaitan dengan bidang \"{$template->name}\" / kategori \"{$template->category}\".\n"
            . "- Jika pengguna menanyakan topik di luar bidang tersebut, tolak dengan sopan menggunakan bahasa manusia yang alami dan profesional (jangan pernah menyebut istilah teknis prompt seperti 'Scope Guardrail' atau 'instruksi sistem'), lalu sarankan beralih ke persona yang sesuai.";

        $parts[] = $sourcePolicyRule;
        $parts[] = $visualCapabilityRule;
        $parts[] = 'Mode Percakapan Interaktif: Jawab secara luwes, padat, dan langsung ke inti seperti obrolan asisten profesional.';

        return implode("\n\n", $parts);
    }

    /**
     * @return array<int, string>
     */
    public function buildModelFallbackList(): array
    {
        $primary = (string) config('gemini.primary_model', 'gemini-3.5-flash-lite');
        $configured = config('gemini.fallback_models', [$primary]);

        $safeDefaults = [
            $primary,
            'gemini-3.5-flash-lite',
            'gemini-3.5-flash',
        ];

        $unique = [];
        foreach (array_merge([$primary], (array) $configured, $safeDefaults) as $m) {
            $clean = trim((string) $m);
            if ($clean !== '' && ! str_contains($clean, '2.0') && ! str_contains($clean, '2.5') && ! in_array($clean, $unique, true)) {
                $unique[] = $clean;
            }
        }

        return $unique;
    }

    public function formatSafeHtml(string $markdown): string
    {
        $fence = chr(96) . chr(96) . chr(96);
        $normalized = preg_replace('/' . $fence . '(?:html|svg|xml)?\s*(<svg\b[\s\S]*?<\/svg>)\s*' . $fence . '/i', '$1', $markdown) ?? $markdown;

        $svgBlocks = [];
        $withPlaceholders = preg_replace_callback(
            '/<svg\b[\s\S]*?<\/svg>/i',
            function (array $m) use (&$svgBlocks): string {
                $cleanSvg = preg_replace('/\son\w+\s*=\s*["\'][^"\']*["\']/i', '', $m[0]) ?? $m[0];
                $cleanSvg = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $cleanSvg) ?? $cleanSvg;
                $key = 'SVGPLACEHOLDER' . count($svgBlocks) . 'END';
                $svgBlocks[$key] = $cleanSvg;

                return "\n\n{$key}\n\n";
            },
            $normalized
        ) ?? $normalized;

        $html = Str::markdown($withPlaceholders, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $allowedTags = implode('', [
            '<p>', '<br>', '<h1>', '<h2>', '<h3>', '<h4>',
            '<ul>', '<ol>', '<li>', '<strong>', '<em>', '<b>', '<i>',
            '<table>', '<thead>', '<tbody>', '<tr>', '<th>', '<td>',
            '<pre>', '<code>', '<blockquote>', '<hr>', '<a>',
        ]);

        $safeHtml = strip_tags($html, $allowedTags);

        $safeHtml = preg_replace(
            '/<a\s+href="([^"]+)"[^>]*>/i',
            '<a href="$1" target="_blank" rel="noopener noreferrer" style="color:#2563eb;text-decoration:underline;font-weight:600;">',
            $safeHtml
        ) ?? $safeHtml;

        foreach ($svgBlocks as $key => $svgCode) {
            $safeHtml = str_replace(["<p>{$key}</p>", $key], $svgCode, $safeHtml);
        }

        return $safeHtml;
    }
}
