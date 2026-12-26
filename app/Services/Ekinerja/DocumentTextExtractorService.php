<?php

namespace App\Services\Ekinerja;

use App\Services\Gemini\GeminiClientService;
use DOMDocument;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

class DocumentTextExtractorService
{
    public function __construct(
        private readonly GeminiClientService $clientService,
        private readonly SpreadsheetExtractorService $spreadsheetExtractor
    ) {}

    public function extractFromUploadedFile(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $realPath = $file->getRealPath();

        if ($realPath === false || ! file_exists($realPath)) {
            throw new RuntimeException('File sementara tidak ditemukan atau gagal diunggah.');
        }

        return match ($extension) {
            'xlsx' => $this->spreadsheetExtractor->extractXlsx($realPath),
            'csv' => $this->spreadsheetExtractor->extractCsv($realPath),
            'docx' => $this->extractDocx($realPath),
            'pdf' => $this->extractPdfViaGemini($realPath),
            'doc', 'html', 'htm' => $this->extractHtmlOrLegacyDoc($realPath),
            'txt', 'md' => $this->extractPlainText($realPath),
            default => throw new RuntimeException("Format file .{$extension} belum didukung. Gunakan PDF, DOCX, DOC, XLSX, CSV, TXT, atau MD."),
        };
    }

    private function extractDocx(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .docx tidak dapat dibuka atau rusak.');
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false) {
            throw new RuntimeException('Struktur XML di dalam file .docx tidak ditemukan.');
        }

        $xmlContent = str_replace(['</w:p>', '</w:tr>', '</w:tc>'], ["\n", "\n", " | "], $xmlContent);
        $cleanText = strip_tags(html_entity_decode($xmlContent, ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $normalized = trim(preg_replace("/\n{3,}/", "\n\n", $cleanText));

        if ($normalized === '') {
            throw new RuntimeException('Teks di dalam file .docx kosong.');
        }

        return mb_substr($normalized, 0, 28000);
    }

    private function extractPdfViaGemini(string $path): string
    {
        $binary = file_get_contents($path);
        if ($binary === false || $binary === '') {
            throw new RuntimeException('File PDF kosong atau gagal dibaca.');
        }

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['inline_data' => ['mime_type' => 'application/pdf', 'data' => base64_encode($binary)]],
                    ['text' => 'Ekstrak seluruh teks, tanggal, tabel kegiatan, dan keterangan dari dokumen PDF ini secara lengkap tanpa meringkas.'],
                ],
            ]],
            'generationConfig' => ['temperature' => 0.1, 'maxOutputTokens' => 8192],
        ];

        $response = $this->clientService->generateContent($payload);
        $extracted = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';

        if (trim($extracted) === '') {
            throw new RuntimeException('Gagal mengekstrak teks dari file PDF.');
        }

        return mb_substr(trim($extracted), 0, 28000);
    }

    private function extractHtmlOrLegacyDoc(string $path): string
    {
        $raw = file_get_contents($path) ?: '';

        if (str_contains(strtolower($raw), '<html') || str_contains(strtolower($raw), '<body')) {
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $raw, LIBXML_NONET);
            libxml_clear_errors();

            $text = trim(preg_replace('/\s+/', ' ', $dom->textContent ?? ''));
            if ($text !== '') {
                return mb_substr($text, 0, 28000);
            }
        }

        $readable = preg_replace('/[^\x20-\x7E\r\n\t]/', ' ', $raw);
        $cleaned = trim(preg_replace('/\s{2,}/', ' ', (string) $readable));

        if (mb_strlen($cleaned) < 30) {
            throw new RuntimeException('File .doc biner lama tidak terbaca jelas. Silakan simpan ulang sebagai .docx atau .pdf terlebih dahulu.');
        }

        return mb_substr($cleaned, 0, 28000);
    }

    private function extractPlainText(string $path): string
    {
        $clean = trim(strip_tags(file_get_contents($path) ?: ''));
        if ($clean === '') {
            throw new RuntimeException('File teks kosong.');
        }

        return mb_substr($clean, 0, 28000);
    }
}
