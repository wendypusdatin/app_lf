<?php

namespace App\Services\Ekinerja;

use App\Services\Gemini\GeminiClientService;
use RuntimeException;

class EkinerjaDocumentAuditService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @return array{
     *     detected_format_summary: string,
     *     audit_and_recommendations_markdown: string,
     *     regenerated_report_markdown: string
     * }
     */
    public function auditAndRegenerate(string $documentText, string $customInstruction = ''): array
    {
        $cleanDoc = mb_substr(strip_tags(trim($documentText)), 0, 24000);
        $extraFocus = trim($customInstruction) !== ''
            ? "\nARAHAN KHUSUS DARI PENGGUNA:\n" . strip_tags(trim($customInstruction))
            : '';

        $prompt = <<<PROMPT
Anda adalah Auditor Kinerja ASN (eKinerja BKN) & Konsultan Penyusunan Laporan Kinerja.
Pengguna mengunggah/memasukkan dokumen laporan bulanan eKinerja yang sudah ada di bawah ini:

--- AWAL DOKUMEN PENGGUNA ---
{$cleanDoc}
--- AKHIR DOKUMEN PENGGUNA ---
{$extraFocus}

Lakukan 3 tugas analisis & penyusunan ulang secara mendalam dalam Bahasa Indonesia baku:

1. 'detected_format_summary': Jelaskan secara ringkas (1 paragraf) bentuk dan struktur dokumen ini (format penyajian, periode bulan yang terdeteksi, perkiraan jumlah hari kerja, serta daftar RHK yang teridentifikasi).
2. 'audit_and_recommendations_markdown': Susun dalam format Markdown rapi berisi:
   - **Hasil Analisis Struktur & Kualitas Dokumen** (kelebihan dan kelemahan dokumen asli).
   - **Rekomendasi Penyempurnaan Strategis** (poin-poin konkret yang diperbaiki pada versi laporan baru).
3. 'regenerated_report_markdown': Susun ulang **DOKUMEN LAPORAN KINERJA HARIAN LENGKAP (VERSI DISEMPURNAKAN)** dalam format Markdown yang valid dan rapi dengan ATURAN KETAT:
   - **HAPUS TOTAL BARIS SABTU DAN MINGGU**: Jangan menampilkan baris tanggal hari Sabtu atau Minggu di dalam tabel (jangan ditulis "Hari Libur Mingguan", langsung lompat dari Jumat ke Senin berikutnya), kecuali jika secara eksplisit tertulis Tugas Kedinasan/Dinas Luar.
   - **FORMAT TABEL MARKDOWN WAJIB VALID**: Setiap baris tabel harus dipisahkan oleh baris baru (newline) dan didahului baris kosong sebelum header tabel agar ter-render menjadi tabel HTML yang rapi.
   - Perkaya setiap uraian kegiatan harian menjadi komprehensif (mencakup objek pemeriksaan, standar/SOP acuan, hasil temuan aktual, analisis, realisasi output, serta nama dokumen bukti dukung).
PROMPT;

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    [
                        'text' => 'Anda adalah Auditor Senior Kinerja ASN & eKinerja BKN. Hasilkan output JSON valid dengan format Markdown yang bersih, di mana setiap baris tabel wajib menggunakan karakter newline (\n) dan baris hari Sabtu/Minggu dihapus sepenuhnya.',
                    ],
                ],
            ],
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
                        'detected_format_summary' => ['type' => 'STRING'],
                        'audit_and_recommendations_markdown' => ['type' => 'STRING'],
                        'regenerated_report_markdown' => ['type' => 'STRING'],
                    ],
                    'required' => [
                        'detected_format_summary',
                        'audit_and_recommendations_markdown',
                        'regenerated_report_markdown',
                    ],
                ],
            ],
        ];

        $response = $this->clientService->generateContent($payload);
        $rawJson = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($rawJson, true);

        if (
            empty($parsed['detected_format_summary'])
            || empty($parsed['audit_and_recommendations_markdown'])
            || empty($parsed['regenerated_report_markdown'])
        ) {
            throw new RuntimeException('Gemini AI gagal menyelesaikan audit dan penyusunan ulang dokumen.');
        }

        return [
            'detected_format_summary' => $parsed['detected_format_summary'],
            'audit_and_recommendations_markdown' => $this->normalizeMarkdownTables($parsed['audit_and_recommendations_markdown']),
            'regenerated_report_markdown' => $this->normalizeMarkdownTables($parsed['regenerated_report_markdown']),
        ];
    }

    /**
     * Memperbaiki tabel Markdown yang menumpuk dalam satu baris (||) menjadi baris terpisah (\n).
     */
    private function normalizeMarkdownTables(string $markdown): string
    {
        $fixed = preg_replace('/\|\s*\|\s*(?=\d+\s*\||No\s*\||Hari|Tanggal|:---)/i', "|\n|", $markdown);
        $fixed = preg_replace('/\|\s*\|/', "|\n|", (string) $fixed);

        return trim((string) $fixed);
    }
}
