<?php

namespace App\Services\Document;

use App\Services\Ekinerja\EkinerjaHtmlScreenshotService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class UniversalDocumentExportService
{
    /**
     * @param  array<string, string>  $metadata
     */
    public function buildPrintablePdfHtml(
        string $documentTitle,
        string $bodyHtml,
        array $metadata = []
    ): string {
        $safeTitle = e(mb_strtoupper($documentTitle ?: 'DOKUMEN HASIL ANALISIS'));
        $safeRawTitle = e($documentTitle ?: 'Dokumen Hasil Analisis');
        $metaLine = $this->formatMetadataLine($metadata);
        $cleanBody = $this->inlineImagesForPreview($bodyHtml);

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{$safeRawTitle}</title>
    <style>
        @page { size: A4 portrait; margin: 1.8cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; line-height: 1.55; color: #0f172a; background: #e2e8f0; margin: 0; padding: 0; }
        .toolbar { position: sticky; top: 0; z-index: 50; background: #1e293b; color: #f8fafc; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; }
        .btn-print { background: #16a34a; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; }
        .paper { max-width: 210mm; margin: 24px auto; background: #ffffff; padding: 20mm 18mm; box-shadow: 0 4px 20px rgba(15,23,42,0.15); }
        .doc-header { text-align: center; border-bottom: 2px solid #1e293b; padding-bottom: 12px; margin-bottom: 18px; }
        .doc-header h1 { font-size: 14pt; margin: 0 0 4px 0; text-transform: uppercase; }
        .doc-header p { margin: 2px 0; font-size: 9.5pt; color: #334155; text-align: center; }
        h2 { font-size: 12pt; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin-top: 18px; }
        h3 { font-size: 11pt; color: #0f172a; margin-top: 14px; }
        h4 { font-size: 10.5pt; color: #1e293b; margin-top: 10px; }
        p { text-align: justify; margin: 6px 0; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 9.5pt; }
        th, td { border: 1px solid #475569; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
        svg { max-width: 100%; height: auto; }
        @media print {
            body { background: #ffffff; }
            .toolbar { display: none !important; }
            .paper { margin: 0; padding: 0; box-shadow: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Pratinjau Dokumen: {$safeRawTitle}</strong></div>
        <button class="btn-print" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>
    <div class="paper">
        <div class="doc-header">
            <h1>{$safeTitle}</h1>
            <p>{$metaLine}</p>
        </div>
        {$cleanBody}
    </div>
</body>
</html>
HTML;
    }
    /**
     * @param  array<string, string>  $metadata
     */
    public function streamWordDocument(
        string $documentTitle,
        string $bodyHtml,
        array $metadata = []
    ): StreamedResponse {
        $slug = Str::slug($documentTitle ?: 'dokumen-ai');
        $filename = "{$slug}_" . now()->format('Ymd_His') . '.doc';

        $safeTitle = e(mb_strtoupper($documentTitle ?: 'DOKUMEN HASIL ANALISIS'));
        $safeRawTitle = e($documentTitle ?: 'Dokumen Hasil Analisis');
        $metaLine = $this->formatMetadataLine($metadata);

        $embeddedParts = [];
        $cleanBody = $this->embedVisualsForWord($bodyHtml, $embeddedParts);
        $mainLocation = 'http://document.local';

        $wordHtml = <<<HTML
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://w3.org">
<head>
    <meta charset="utf-8">
    <title>{$safeRawTitle}</title>
    <style>
        @page { size: A4 portrait; margin: 2cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.5; color: #111827; }
        h1 { font-size: 14pt; text-align: center; text-transform: uppercase; margin-bottom: 4pt; }
        .subtitle { text-align: center; font-size: 10pt; color: #334155; margin-bottom: 14pt; border-bottom: 2px solid #1e293b; padding-bottom: 8pt; }
        h2 { font-size: 12pt; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3pt; margin-top: 14pt; }
        h3 { font-size: 11pt; color: #0f172a; margin-top: 10pt; margin-bottom: 4pt; }
        h4 { font-size: 10.5pt; color: #1e293b; margin-top: 8pt; margin-bottom: 3pt; }
        p { margin: 4pt 0 8pt 0; text-align: justify; }
        table { border-collapse: collapse; width: 100%; margin: 10pt 0; font-size: 9.5pt; }
        th, td { border: 1px solid #475569; padding: 6pt 8pt; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{$safeTitle}</h1>
    <div class="subtitle">{$metaLine}</div>
    {$cleanBody}
</body>
</html>
HTML;

        $boundary = '----=_NextPart_' . strtoupper(Str::random(16));
        $mhtml = "MIME-Version: 1.0\r\n";
        $mhtml .= "Content-Type: multipart/related; boundary=\"{$boundary}\"\r\n\r\n";

        $mhtml .= "--{$boundary}\r\n";
        $mhtml .= "Content-Location: {$mainLocation}\r\n";
        $mhtml .= "Content-Transfer-Encoding: 8bit\r\n";
        $mhtml .= "Content-Type: text/html; charset=\"utf-8\"\r\n\r\n";
        $mhtml .= $wordHtml . "\r\n\r\n";

        foreach ($embeddedParts as $part) {
            $mhtml .= "--{$boundary}\r\n";
            $mhtml .= "Content-Location: {$part['location']}\r\n";
            $mhtml .= "Content-Transfer-Encoding: base64\r\n";
            $mhtml .= "Content-Type: {$part['mime']}\r\n\r\n";
            $mhtml .= chunk_split(base64_encode($part['binary'])) . "\r\n";
        }

        $mhtml .= "--{$boundary}--\r\n";

        return response()->streamDownload(function () use ($mhtml): void {
            echo $mhtml;
        }, $filename, [
            'Content-Type' => 'application/msword; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @param  array<string, string>  $metadata
     */
    private function formatMetadataLine(array $metadata): string
    {
        $parts = [];
        foreach ($metadata as $label => $value) {
            if (trim((string) $value) !== '') {
                $parts[] = '<strong>' . e((string) $label) . ':</strong> ' . e((string) $value);
            }
        }
        $parts[] = '<strong>Dicetak pada:</strong> ' . e(now()->translatedFormat('d F Y H:i'));

        return implode(' | ', $parts);
    }

    private function inlineImagesForPreview(string $html): string
    {
        return (string) preg_replace_callback(
            '/<img\b[^>]*>/i',
            function (array $matches): string {
                $tag = $matches[0];
                if (preg_match('/data-storage-path\s*=\s*["\']([^"\']+)["\']/i', $tag, $pathMatch)) {
                    $storagePath = $pathMatch[1];
                    if ($storagePath !== '' && Storage::disk('public')->exists($storagePath)) {
                        $binary = Storage::disk('public')->get($storagePath);
                        $ext = strtolower(pathinfo($storagePath, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'svg' => 'image/svg+xml',
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            default => 'image/jpeg',
                        };
                        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($binary);

                        return (string) preg_replace('/\bsrc\s*=\s*["\'][^"\']*["\']/i', 'src="' . $dataUri . '"', $tag);
                    }
                }

                return $tag;
            },
            $html
        );
    }
    /**
     * @param  array<int, array{location: string, mime: string, binary: string}>  $embeddedParts
     */
    private function embedVisualsForWord(string $html, array &$embeddedParts): string
    {
        // 1. Konversi inline <svg> menjadi PNG agar tampil tajam di Microsoft Word
        $html = (string) preg_replace_callback(
            '/<svg\b[\s\S]*?<\/svg>/i',
            function (array $matches) use (&$embeddedParts): string {
                $svg = $matches[0];
                $png = $this->renderSvgToPngBinary($svg);
                if ($png === null) {
                    return $svg;
                }

                $idx = count($embeddedParts) + 1;
                $location = "http://document.local_{$idx}.png";
                $embeddedParts[] = [
                    'location' => $location,
                    'mime' => 'image/png',
                    'binary' => $png,
                ];

                return '<p style="text-align:center;"><img src="' . $location . '" width="500" height="290" style="width:500px;height:290px;border:1px solid #cbd5e1;" /></p>';
            },
            $html
        );

        // 2. Sematkan tag <img> dari storage lokal ke MHTML
        return (string) preg_replace_callback(
            '/<img\b[^>]*>/i',
            function (array $matches) use (&$embeddedParts): string {
                $tag = $matches[0];
                if (preg_match('/data-storage-path\s*=\s*["\']([^"\']+)["\']/i', $tag, $pathMatch)) {
                    $storagePath = $pathMatch[1];
                    if ($storagePath !== '' && Storage::disk('public')->exists($storagePath)) {
                        $binary = Storage::disk('public')->get($storagePath);
                        $ext = strtolower(pathinfo($storagePath, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            default => 'image/jpeg',
                        };

                        $idx = count($embeddedParts) + 1;
                        $location = "http://document.local_{$idx}.{$ext}";
                        $embeddedParts[] = [
                            'location' => $location,
                            'mime' => $mime,
                            'binary' => $binary,
                        ];

                        return (string) preg_replace('/\bsrc\s*=\s*["\'][^"\']*["\']/i', 'src="' . $location . '"', $tag);
                    }
                }

                return $tag;
            },
            $html
        );
    }

    private function renderSvgToPngBinary(string $svgContent): ?string
    {
        try {
            $tempRel = 'ekinerja-screenshots/tmp-svg-' . Str::random(10) . '.png';
            $wrapper = '<!DOCTYPE html><html><head><style>html,body{margin:0;padding:0;width:960px;height:560px;background:#fff;display:flex;align-items:center;justify-content:center;}svg{max-width:100%;max-height:100%;}</style></head><body>' . $svgContent . '</body></html>';

            app(EkinerjaHtmlScreenshotService::class)->captureHtmlToPng($wrapper, $tempRel);

            if (Storage::disk('public')->exists($tempRel)) {
                $bin = Storage::disk('public')->get($tempRel);
                Storage::disk('public')->delete($tempRel);

                return $bin;
            }
        } catch (Throwable) {
            // Abaikan jika gagal
        }

        return null;
    }
}
