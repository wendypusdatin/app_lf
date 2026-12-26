<?php

namespace App\Services\General;

use App\Services\Gemini\GeminiClientService;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class ImageDocumentExtractorService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * Membaca file gambar dari objek TemporaryUploadedFile Livewire.
     */
    public function extractFromImage(TemporaryUploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('File gambar sementara tidak ditemukan.');
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';

        return $this->extractFromPath($realPath, $mime);
    }

    /**
     * Membaca file gambar dari path file lokal (dipakai untuk upload maupun contoh gambar).
     */
    public function extractFromPath(string $filePath, string $mime = 'image/png'): string
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File gambar tidak ditemukan di penyimpanan.');
        }

        $binary = file_get_contents($filePath);
        if ($binary === false || $binary === '') {
            throw new RuntimeException('Gagal membaca konten biner file gambar.');
        }

        $base64 = base64_encode($binary);

        $prompt = "Baca dan transkripsikan seluruh isi gambar dokumen/foto/tangkapan layar ini secara lengkap, akurat, dan terstruktur dalam Bahasa Indonesia:\n"
            . "1. Salin seluruh judul, paragraf teks, poin-poin, serta angka yang terlihat di gambar.\n"
            . "2. Jika di dalam gambar terdapat tabel data/anggaran/jadwal, ubah menjadi format tabel Markdown rapi.\n"
            . "3. Jika di dalam gambar terdapat bagan/flowchart/grafik, jelaskan alur dan nilai angkanya secara rinci.\n"
            . "4. Jangan menambahkan komentar pembuka/penutup—langsung berikan hasil transkripsi & deskripsi isi gambarnya.";

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inlineData' => [
                                'mimeType' => $mime,
                                'data' => $base64,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.15,
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $text = trim((string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? ''));

        if ($text === '') {
            throw new RuntimeException('Gemini Vision tidak menemukan teks atau informasi yang dapat dibaca pada gambar tersebut.');
        }

        return $text;
    }
}
