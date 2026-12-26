<?php

namespace App\Services\General;

use App\Models\AnalysisPromptTemplate;
use App\Services\Gemini\GeminiClientService;
use RuntimeException;

class GeneralDocumentAnalysisService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @return array{
     *     domain_classification: string,
     *     executive_analysis_markdown: string,
     *     recommendations_sop_markdown: string
     * }
     */
    public function analyzeAndDraftSop(string $rawText, string $userGoal = ''): array
    {
        $cleanInput = mb_substr(strip_tags(trim($rawText)), 0, 20000);
        $goalNote = trim($userGoal) !== ''
            ? "\nTUJUAN / FOKUS KHUSUS PENGGUNA:\n" . strip_tags(trim($userGoal))
            : '';

        $template = AnalysisPromptTemplate::getActiveForModule('general_custom');

        $prompt = <<<PROMPT
Anda adalah Konsultan Senior Analisis Dokumen, Tata Kelola, & Penyusun Standar Operasional Prosedur (SOP).
Lakukan analisis mendalam terhadap dokumen/input berikut:

--- AWAL INPUT DOKUMEN ---
{$cleanInput}
--- AKHIR INPUT DOKUMEN ---
{$goalNote}

Kembalikan output JSON terstruktur dalam Bahasa Indonesia baku:
1. 'domain_classification': Identifikasi jenis dokumen, sektor/bidang, serta tingkat kematangan dokumen saat ini (1 paragraf ringkas).
2. 'executive_analysis_markdown': Analisis mendalam dalam format Markdown meliputi:
   - **Intisari & Tujuan Utama Dokumen**
   - **Kekuatan & Potensi Risiko / Celah Kepatuhan**
3. 'recommendations_sop_markdown': Susun draf **Rekomendasi Perbaikan & Standarisasi / SOP Baku** dalam format Markdown yang mencakup:
   - **Rekomendasi Tindakan Perbaikan Prioritas**
   - **Rancangan Standar Operasional Prosedur (SOP) & Indikator Kinerja (KPI/SLA)** yang terukur.
PROMPT;

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $template->system_instruction]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => (float) ($template->temperature ?? 0.25),
                'maxOutputTokens' => 8192,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'domain_classification' => ['type' => 'STRING'],
                        'executive_analysis_markdown' => ['type' => 'STRING'],
                        'recommendations_sop_markdown' => ['type' => 'STRING'],
                    ],
                    'required' => [
                        'domain_classification',
                        'executive_analysis_markdown',
                        'recommendations_sop_markdown',
                    ],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $rawJson = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($rawJson, true);

        if (empty($parsed['domain_classification']) || empty($parsed['recommendations_sop_markdown'])) {
            throw new RuntimeException('Gemini AI gagal menyelesaikan analisis dan penyusunan SOP.');
        }

        return [
            'domain_classification' => $parsed['domain_classification'],
            'executive_analysis_markdown' => $this->normalizeTables($parsed['executive_analysis_markdown'] ?? ''),
            'recommendations_sop_markdown' => $this->normalizeTables($parsed['recommendations_sop_markdown']),
        ];
    }

    /**
     * @return array{
     *     final_markdown: string,
     *     chart: array{has_chart: bool, title: string, type: string, labels: array<int, string>, values: array<int, float|int>}
     * }
     */
    public function generateFinalDocumentWithChart(
        string $originalText,
        string $editedRecommendationsMarkdown,
        string $additionalNotes = ''
    ): array {
        $cleanOriginal = mb_substr(strip_tags(trim($originalText)), 0, 8000);
        $cleanEdited = mb_substr(strip_tags(trim($editedRecommendationsMarkdown)), 0, 14000);
        $extra = trim($additionalNotes) !== '' ? "\nCATATAN TAMBAHAN PENGGUNA:\n" . strip_tags(trim($additionalNotes)) : '';

        $prompt = <<<PROMPT
Tugas Anda adalah menyusun **DOKUMEN FINAL LENGKAP** (tidak boleh hanya judul, wajib lengkap sampai BAB IV) dan mengekstrak data grafik jika dokumen mengandung tabel/angka.

1. DATA DOKUMEN SUMBER:
{$cleanOriginal}

2. DRAF ANALISIS, REKOMENDASI & SOP HASIL REVISI PENGGUNA:
{$cleanEdited}
{$extra}

INSTRUKSI OUTPUT JSON:
1. 'final_markdown': Tulis dokumen lengkap dalam format Markdown resmi (minimal 400 kata) berisi:
   - **BAB I: RINGKASAN EKSEKUTIF & HASIL EVALUASI DOKUMEN**
   - **BAB II: REKOMENDASI STRATEGIS & MITIGASI RISIKO**
   - **BAB III: STANDAR OPERASIONAL PROSEDUR (SOP) & MATRIKS TANGGUNG JAWAB (SLA)** (wajib gunakan tabel Markdown valid dengan baris baru di tiap baris tabel)
   - **BAB IV: PENUTUP & LEMBAR PENGESAHAN**
2. 'has_chart': true jika dokumen mengandung angka/nominal/kuantitas yang bisa divisualisasikan ke grafik batang/pie; false jika murni narasi tanpa angka.
3. 'chart_title': Judul singkat grafik visual.
4. 'chart_type': 'bar' atau 'pie'.
5. 'chart_labels': Daftar label sumbu X (maksimal 8 item).
6. 'chart_values': Daftar nilai angka murni sesuai urutan label.
PROMPT;

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.25,
                'maxOutputTokens' => 8192,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'final_markdown' => ['type' => 'STRING'],
                        'has_chart' => ['type' => 'BOOLEAN'],
                        'chart_title' => ['type' => 'STRING'],
                        'chart_type' => ['type' => 'STRING', 'enum' => ['bar', 'pie']],
                        'chart_labels' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                        'chart_values' => ['type' => 'ARRAY', 'items' => ['type' => 'NUMBER']],
                    ],
                    'required' => ['final_markdown', 'has_chart', 'chart_title', 'chart_type', 'chart_labels', 'chart_values'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $rawJson = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($rawJson, true);

        $markdown = trim((string) ($parsed['final_markdown'] ?? ''));

        if (mb_strlen($markdown) < 150) {
            $markdown = "## BAB I. RINGKASAN & DOKUMEN ACUAN\n\nDokumen telah dievaluasi berdasarkan standar tata kelola.\n\n## BAB II & III. REKOMENDASI & STANDAR OPERASIONAL PROSEDUR (SOP)\n\n" . $cleanEdited . "\n\n## BAB IV. PENUTUP\n\nDemikian dokumen standar operasional prosedur ini disusun untuk dilaksanakan sebagaimana mestinya.";
        }

        $labels = $parsed['chart_labels'] ?? [];
        $values = $parsed['chart_values'] ?? [];
        $hasChart = ! empty($parsed['has_chart']) && count($labels) >= 2 && count($labels) === count($values);

        return [
            'final_markdown' => $this->normalizeTables($markdown),
            'chart' => [
                'has_chart' => $hasChart,
                'title' => strip_tags((string) ($parsed['chart_title'] ?? 'Visualisasi Data Dokumen')),
                'type' => in_array($parsed['chart_type'] ?? '', ['bar', 'pie'], true) ? $parsed['chart_type'] : 'bar',
                'labels' => array_map('strip_tags', $labels),
                'values' => array_map('floatval', $values),
            ],
        ];
    }

    private function normalizeTables(string $markdown): string
    {
        $fixed = preg_replace('/\|\s*\|\s*(?=\d+\s*\||No\s*\||Tahap|Langkah|Peran|Komponen|:---)/i', "|\n|", $markdown);
        $fixed = preg_replace('/\|\s*\|/', "|\n|", (string) $fixed);

        return trim((string) $fixed);
    }
}
