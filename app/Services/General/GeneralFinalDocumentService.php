<?php

namespace App\Services\General;

use App\Services\Gemini\GeminiClientService;
use RuntimeException;

class GeneralFinalDocumentService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @return array{markdown: string, is_complete: bool, status_note: string}
     */
    public function buildFinalDocument(
        string $documentTitle,
        string $originalText,
        string $editedRecommendationsMarkdown,
        string $additionalNotes = ''
    ): array {
        $cleanOriginal = mb_substr(strip_tags(trim($originalText)), 0, 12000);
        $cleanEdited = mb_substr(strip_tags(trim($editedRecommendationsMarkdown)), 0, 16000);
        $extra = trim($additionalNotes) !== ''
            ? "\nARAHAN TAMBAHAN PENGGUNA:\n" . strip_tags(trim($additionalNotes))
            : '';

        $prompt = <<<PROMPT
Susun dokumen laporan analisis komprehensif berjudul "{$documentTitle}" dalam Bahasa Indonesia baku.

1. DATA / HASIL PEMBACAAN SUMBER ASLI (TAHAP 1):
{$cleanOriginal}

2. KERANGKA ANALISIS & RANCANGAN REVISI:
{$cleanEdited}
{$extra}

PRINSIP PENYUSUNAN ORGANIK & PENILAIAN KETUNTASAN:
- Tentukan sendiri struktur bab dan sub-bab (`###`) yang paling alami mengikuti substansi dokumen sumber di atas.
- Variasikan bentuk penyajian secara alami sesuai karakter tiap bab: gunakan narasi analitis mendalam, daftar poin terstruktur (`-` atau `1.`), dan gunakan tabel Markdown **hanya pada bab yang memang menyajikan perbandingan data/angka/matriks**.
- DILARANG membuat grafik ASCII/teks menggunakan simbol kotak blok (`█`, `▓`, `▒`, `░`, atau `===`) di dalam blok kode; sajikan perbandingan angka menggunakan tabel Markdown rapi atau narasi terstruktur.
- Pastikan bab penutup (`Kesimpulan` / `Rekomendasi Tindak Lanjut`) selalu ditempatkan sebagai item terakhir di dalam `sections`.
- Evaluasi terhadap seluruh isi DATA SUMBER ASLI (TAHAP 1): set `is_complete = true` jika seluruh aspek utama sudah terbahas tuntas, atau `false` jika masih ada aspek penting tersisa beserta catatan singkat pada `status_note`.
PROMPT;

        return $this->executeSectionsRequest($prompt);
    }

    /**
     * Memperdalam & memperkaya satu bab spesifik yang dipilih pengguna
     * tanpa mengubah struktur bab-bab lainnya.
     */
    public function deepenSpecificSection(
        string $documentTitle,
        string $originalText,
        string $existingDocumentMarkdown,
        int $sectionIndex,
        string $sectionFocus = ''
    ): string {
        $blocks = $this->parseMarkdownBlocks($existingDocumentMarkdown);
        if (! isset($blocks[$sectionIndex])) {
            throw new RuntimeException('Bab yang dipilih tidak ditemukan.');
        }

        $targetBlock = $blocks[$sectionIndex];
        $cleanOriginal = mb_substr(strip_tags(trim($originalText)), 0, 10000);
        $focusNote = trim($sectionFocus) !== ''
            ? "\nARAHAN KHUSUS PENGGUNA UNTUK BAB INI:\n" . strip_tags(trim($sectionFocus))
            : "\nARAHAN PENDALAMAN: Perkaya narasi bab ini agar lebih komprehensif, tajam, tambahkan sub-bab (`###`), data pendukung dari dokumen sumber, serta analisis mendalam.";

        $prompt = <<<PROMPT
Anda sedang memperdalam dan menyempurnakan **SATU BAB SPESIFIK** dari dokumen laporan berjudul "{$documentTitle}".

1. DATA SUMBER ASLI:
{$cleanOriginal}

2. ISI BAB SAAT INI YANG AKAN DIPERKAYA:
{$targetBlock}
{$focusNote}

ATURAN PENULISAN:
- Pertahankan judul utama bab (`## ...`) dan nomor babnya agar tetap konsisten dengan dokumen induk.
- Kembangkan isi bab tersebut menjadi jauh lebih mendalam, kaya substansi, dan berbasis fakta/angka dari DATA SUMBER ASLI (gunakan sub-bab `###`, paragraf analitis utuh, poin rincian, atau tabel Markdown bila relevan).
- DILARANG membuat grafik ASCII/teks menggunakan simbol kotak blok (`█`, `▓`, `▒`, `░`).
- Kembalikan HANYA hasil Markdown lengkap untuk bab ini saja (dimulai dari baris `## ...`).
PROMPT;

        $enrichedBlock = $this->clientService->askText($prompt, null, (float) config('gemini.default_temperature', 0.35));
        if (trim($enrichedBlock) === '') {
            throw new RuntimeException('Gemini AI gagal memperdalam bab yang dipilih.');
        }

        $blocks[$sectionIndex] = $this->normalizeTables(trim($enrichedBlock));

        return implode("\n\n---\n\n", $blocks);
    }
    /**
     * Menyisipkan bab baru SEBELUM bab Kesimpulan/Penutup di bagian akhir dokumen.
     *
     * @return array{markdown: string, is_complete: bool, status_note: string}
     */
    public function continueAndDeepenDocument(
        string $documentTitle,
        string $originalText,
        string $existingDocumentMarkdown,
        string $continuationFocus = ''
    ): array {
        $cleanOriginal = mb_substr(strip_tags(trim($originalText)), 0, 8000);
        [$bodyWithoutConclusion, $oldConclusion, $lastBodyNumber] = $this->splitBodyAndConclusion($existingDocumentMarkdown);

        $nextNumber = $lastBodyNumber + 1;
        $focusNote = trim($continuationFocus) !== ''
            ? "\nFOKUS BAB BARU YANG DIMINTA PENGGUNA:\n" . strip_tags(trim($continuationFocus))
            : "\nFOKUS BAB BARU: Lanjutkan pembahasan aspek tersisa dari DATA SUMBER ASLI yang belum dibahas di bab-bab utama di atas.";

        $oldConclusionContext = $oldConclusion !== ''
            ? "\n3. KESIMPULAN SEBELUMNYA (UNTUK DIPERBARUI DI BAGIAN PALING AKHIR):\n" . mb_substr($oldConclusion, 0, 3500)
            : '';

        $prompt = <<<PROMPT
Anda sedang menambahkan bab baru sebelum bab penutup pada laporan berjudul "{$documentTitle}".

1. DATA SUMBER ASLI (TAHAP 1):
{$cleanOriginal}

2. BAB-BAB UTAMA YANG SUDAH ADA (JANGAN DIULANG):
{$bodyWithoutConclusion}
{$oldConclusionContext}
{$focusNote}

ATURAN STRUKTUR & URUTAN BAB:
- Susun **1 sampai 2 Bab Baru** dimulai dari nomor **{$nextNumber}** untuk mengupas fokus di atas secara mendalam.
- DILARANG membuat grafik ASCII/teks menggunakan simbol kotak blok (`█`, `▓`, `▒`, `░`).
- Akhiri array `sections` dengan **1 Bab Penutup** di urutan paling terakhir (bernomor urut setelah bab baru, berjudul misal: `{$nextNumber}+1. Kesimpulan dan Rekomendasi Tindak Lanjut`) yang merangkum keseluruhan isi laporan.
- Set `is_complete = true` jika seluruh substansi dokumen sumber sudah tuntas dibahas, atau `false` jika masih ada aspek penting tersisa.
PROMPT;

        $newPart = $this->executeSectionsRequest($prompt);

        $mergedMarkdown = trim($bodyWithoutConclusion) !== ''
            ? trim($bodyWithoutConclusion) . "\n\n---\n\n" . trim($newPart['markdown'])
            : trim($newPart['markdown']);

        return [
            'markdown' => $this->normalizeTables($mergedMarkdown),
            'is_complete' => $newPart['is_complete'],
            'status_note' => $newPart['status_note'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function parseMarkdownBlocks(string $markdown): array
    {
        $trimmed = trim($markdown);
        if ($trimmed === '') {
            return [];
        }

        $blocks = preg_split('/\n\s*---\s*\n/', $trimmed) ?: [$trimmed];
        if (count($blocks) === 1) {
            $blocks = preg_split('/(?=\n##\s+)/', $trimmed) ?: [$trimmed];
        }

        return array_values(array_filter(array_map('trim', $blocks), fn (string $b): bool => $b !== ''));
    }

    /**
     * @return array{0: string, 1: string, 2: int}
     */
    private function splitBodyAndConclusion(string $markdown): array
    {
        $blocks = $this->parseMarkdownBlocks($markdown);
        $conclusionBlock = '';
        $bodyBlocks = [];

        foreach ($blocks as $idx => $block) {
            $isLast = ($idx === count($blocks) - 1);
            $firstLine = strtok($block, "\n") ?: '';

            if ($isLast && preg_match('/^##\s+.*(kesimpulan|simpulan|penutup|rekomendasi\s+tindak\s+lanjut|rekomendasi\s+akhir)/i', $firstLine)) {
                $conclusionBlock = $block;
            } else {
                $bodyBlocks[] = $block;
            }
        }

        $bodyText = implode("\n\n---\n\n", $bodyBlocks);
        $lastNumber = 0;

        if (preg_match_all('/^##\s+(?:BAB\s+)?(\d+)[\.\:\-\s]/mi', $bodyText, $matches) && ! empty($matches[1])) {
            $lastNumber = (int) end($matches[1]);
        } else {
            $lastNumber = count($bodyBlocks);
        }

        return [$bodyText, $conclusionBlock, max(1, $lastNumber)];
    }

    /**
     * @return array{markdown: string, is_complete: bool, status_note: string}
     */
    private function executeSectionsRequest(string $prompt): array
    {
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
                        'sections' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'heading' => ['type' => 'STRING'],
                                    'body_markdown' => ['type' => 'STRING'],
                                ],
                                'required' => ['heading', 'body_markdown'],
                            ],
                        ],
                        'is_complete' => ['type' => 'BOOLEAN'],
                        'status_note' => ['type' => 'STRING'],
                    ],
                    'required' => ['sections', 'is_complete', 'status_note'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $rawJson = (string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $parsed = json_decode($rawJson, true);
        $sections = $parsed['sections'] ?? [];

        if (empty($sections) || ! is_array($sections)) {
            throw new RuntimeException('Gemini AI gagal menyusun bagian dokumen.');
        }

        $parts = [];
        foreach ($sections as $sec) {
            $heading = trim((string) ($sec['heading'] ?? ''));
            $body = trim((string) ($sec['body_markdown'] ?? ''));

            if ($heading === '' && $body === '') {
                continue;
            }

            $cleanHeading = ltrim($heading, "# \t");
            $parts[] = ($cleanHeading !== '' ? "## {$cleanHeading}\n\n" : '') . $body;
        }

        $combined = implode("\n\n---\n\n", $parts);
        $isComplete = (bool) ($parsed['is_complete'] ?? false);
        $statusNote = trim((string) ($parsed['status_note'] ?? ($isComplete
            ? 'Seluruh substansi dokumen telah tuntas dibahas.'
            : 'Masih tersedia aspek lanjutan yang dapat diperdalam.')));

        return [
            'markdown' => $this->normalizeTables($combined),
            'is_complete' => $isComplete,
            'status_note' => $statusNote,
        ];
    }

    private function normalizeTables(string $markdown): string
    {
        $fixed = preg_replace('/\|\s*\|\s*(?=\d+\s*\||[A-Za-z0-9_]+\s*\||:---)/', "|\n|", $markdown);
        $fixed = preg_replace('/\|\s*\|/', "|\n|", (string) $fixed);

        return trim((string) $fixed);
    }
}
