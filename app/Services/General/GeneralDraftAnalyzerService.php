<?php

namespace App\Services\General;

use App\Services\Gemini\GeminiClientService;
use RuntimeException;

class GeneralDraftAnalyzerService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * Membaca isi dokumen/gambar/teks apa pun tanpa template terkunci,
     * merumuskan judul dokumen secara otomatis, membedah substansi secara organik,
     * dan menampilkan grafik hanya bila dokumen mengandung data kuantitatif/angka.
     *
     * @return array{
     *     suggested_title: string,
     *     domain_classification: string,
     *     executive_analysis_markdown: string,
     *     recommendations_sop_markdown: string,
     *     chart: array{has_chart: bool, title: string, type: string, labels: array<int, string>, values: array<int, float|int>}
     * }
     */
    public function analyzeAndDraftSop(string $rawText, string $userGoal = ''): array
    {
        $cleanInput = mb_substr(strip_tags(trim($rawText)), 0, 25000);
        if ($cleanInput === '') {
            throw new RuntimeException('Konten dokumen masih kosong. Silakan unggah file atau tempelkan teks terlebih dahulu.');
        }

        $goalNote = trim($userGoal) !== ''
            ? "\nFOKUS / PERTANYAAN KHUSUS PENGGUNA:\n" . strip_tags(trim($userGoal))
            : '';

        $prompt = <<<PROMPT
Baca dan pahami secara menyeluruh isi dokumen/konten di bawah ini:

--- AWAL DOKUMEN ---
{$cleanInput}
--- AKHIR DOKUMEN ---
{$goalNote}

INSTRUKSI ANALISIS MANDIRI (100% BEBAS & KONTEKSTUAL):
1. Identifikasi substansi utama yang sedang dibahas di dalam dokumen/gambar ini, konteks bidangnya, serta metode pembedahan yang paling alami untuk mengkajinya.
2. Kembalikan JSON terstruktur dalam Bahasa Indonesia baku:
   - 'suggested_title': Rumuskan 1 judul dokumen laporan yang singkat, profesional, dan akurat mencerminkan isi dokumen ini (tanpa memaksakan kata SOP apabila dokumen ini bukan prosedur).
   - 'domain_classification': Penjelasan ringkas mengenai substansi utama dokumen, bidang ilmu/konteksnya, metode analisis yang Anda pilih, serta aspek-aspek kunci yang Anda tetapkan untuk membedahnya.
   - 'executive_analysis_markdown': Uraian hasil pembacaan dan pembedahan mendalam terhadap aspek-aspek yang Anda tetapkan (gunakan variasi sub-judul `###`, paragraf analitis, daftar poin, dan tabel Markdown hanya jika ada data komparatif yang memang tepat disajikan dalam tabel).
   - 'recommendations_sop_markdown': Susun draf kerangka laporan utuh (beserta judul bab/bagian, pendalaman temuan, dan kesimpulan/rekomendasi tindak lanjut) yang strukturnya Anda rancang sendiri mengikuti karakteristik alami dokumen ini.
   - 'has_chart': true HANYA JIKA dokumen sumber benar-benar mengandung data angka, statistik, persentase, anggaran, atau pengukuran kuantitatif; set false jika dokumen berupa sketsa ilustrasi, pasal regulasi, atau narasi kualitatif tanpa data angka.
   - 'chart_title': Judul grafik sesuai data kuantitatif yang divisualisasikan (kosongkan jika has_chart = false).
   - 'chart_labels': Label kategori dari data dokumen (kosongkan array jika has_chart = false).
   - 'chart_values': Angka murni sesuai urutan label (kosongkan array jika has_chart = false).
PROMPT;

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => (float) config('gemini.default_temperature', 0.35),
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'suggested_title' => ['type' => 'STRING'],
                        'domain_classification' => ['type' => 'STRING'],
                        'executive_analysis_markdown' => ['type' => 'STRING'],
                        'recommendations_sop_markdown' => ['type' => 'STRING'],
                        'has_chart' => ['type' => 'BOOLEAN'],
                        'chart_title' => ['type' => 'STRING'],
                        'chart_labels' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                        'chart_values' => ['type' => 'ARRAY', 'items' => ['type' => 'NUMBER']],
                    ],
                    'required' => [
                        'suggested_title',
                        'domain_classification',
                        'executive_analysis_markdown',
                        'recommendations_sop_markdown',
                        'has_chart',
                        'chart_title',
                        'chart_labels',
                        'chart_values',
                    ],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $rawJson = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($rawJson, true);

        if (empty($parsed['domain_classification']) || empty($parsed['recommendations_sop_markdown'])) {
            throw new RuntimeException('Gemini AI gagal menyelesaikan analisis dokumen.');
        }

        $labels = $parsed['chart_labels'] ?? [];
        $values = $parsed['chart_values'] ?? [];
        $hasChart = ! empty($parsed['has_chart']) && count($labels) >= 2 && count($labels) === count($values);

        return [
            'suggested_title' => trim((string) ($parsed['suggested_title'] ?? 'Laporan Analisis Dokumen')),
            'domain_classification' => trim((string) $parsed['domain_classification']),
            'executive_analysis_markdown' => $this->normalizeTables((string) ($parsed['executive_analysis_markdown'] ?? '')),
            'recommendations_sop_markdown' => $this->normalizeTables((string) $parsed['recommendations_sop_markdown']),
            'chart' => [
                'has_chart' => $hasChart,
                'title' => strip_tags((string) ($parsed['chart_title'] ?? 'Visualisasi Data')),
                'type' => 'bar',
                'labels' => $hasChart ? array_map('strip_tags', $labels) : [],
                'values' => $hasChart ? array_map('floatval', $values) : [],
            ],
        ];
    }

    private function normalizeTables(string $markdown): string
    {
        $fixed = preg_replace('/\|\s*\|\s*(?=\d+\s*\||[A-Za-z0-9_]+\s*\||:---)/', "|\n|", $markdown);
        $fixed = preg_replace('/\|\s*\|/', "|\n|", (string) $fixed);

        return trim((string) $fixed);
    }
}
