<?php

namespace App\Services\Ekinerja;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EkinerjaExportService
{
    public function buildPrintablePdfHtml(
        string $periodLabel,
        string $jabatan,
        string $unitKerja,
        string $narrativeHtml,
        string $evidenceHtml
    ): string {
        $safePeriod = e($periodLabel);
        $safeJabatan = e($jabatan);
        $safeUnit = e($unitKerja);
        $generatedAt = now()->translatedFormat('d F Y H:i');

        $cleanNarrative = $this->inlineImagesForPreview($narrativeHtml);
        $cleanEvidence = trim($this->inlineImagesForPreview($evidenceHtml));

        $isAnnual = $cleanEvidence === '';
        $mainTitle = $isAnnual
            ? 'LAPORAN REKAPITULASI KINERJA TAHUNAN (eKINERJA)'
            : 'LAPORAN KINERJA HARIAN &amp; BUKTI FISIK (eKINERJA)';
        $sectionOneHeading = $isAnnual
            ? ''
            : '<h2>BAGIAN I. URAIAN PELAKSANAAN TUGAS HARIAN &amp; DOKUMENTASI</h2>';
        $sectionTwoBlock = $isAnnual
            ? ''
            : "<div class=\"section-break\"></div>\n<h2>BAGIAN II. REKAPITULASI RHK &amp; MATRIKS BUKTI FISIK</h2>\n{$cleanEvidence}";

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kinerja &amp; Bukti Fisik - {$safePeriod}</title>
    <style>
        @page { size: A4 portrait; margin: 1.8cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; line-height: 1.55; color: #0f172a; background: #e2e8f0; margin: 0; padding: 0; }
        .toolbar { position: sticky; top: 0; z-index: 50; background: #1e293b; color: #f8fafc; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; }
        .btn-print { background: #16a34a; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; }
        .paper { max-width: 210mm; margin: 24px auto; background: #ffffff; padding: 20mm 18mm; box-shadow: 0 4px 20px rgba(15,23,42,0.15); }
        .doc-header { text-align: center; border-bottom: 2px solid #1e293b; padding-bottom: 12px; margin-bottom: 18px; }
        .doc-header h1 { font-size: 13.5pt; margin: 0 0 4px 0; text-transform: uppercase; }
        .doc-header p { margin: 2px 0; font-size: 9.5pt; color: #334155; text-align: center; }
        h2 { font-size: 12pt; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin-top: 18px; }
        h3 { font-size: 11pt; color: #0f172a; margin-top: 14px; }
        p { text-align: justify; margin: 6px 0; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 9.5pt; }
        th, td { border: 1px solid #475569; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .section-break { page-break-before: always; margin-top: 24px; }
        @media print {
            body { background: #ffffff; }
            .toolbar { display: none !important; }
            .paper { margin: 0; padding: 0; box-shadow: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Pratinjau Laporan Kinerja: {$safePeriod}</strong></div>
        <button class="btn-print" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>
    <div class="paper">
        <div class="doc-header">
            <h1>{$mainTitle}</h1>
            <p><strong>Periode:</strong> {$safePeriod} | <strong>Jabatan:</strong> {$safeJabatan}</p>
            <p><strong>Tim Kerja:</strong> {$safeUnit} | Dicetak pada {$generatedAt}</p>
        </div>

        {$sectionOneHeading}
        {$cleanNarrative}

        {$sectionTwoBlock}
    </div>
</body>
</html>
HTML;
    }

    public function streamWordDocument(
        string $periodLabel,
        string $jabatan,
        string $unitKerja,
        string $narrativeHtml,
        string $evidenceHtml
    ): StreamedResponse {
        $slug = Str::slug($periodLabel ?: 'laporan-ekinerja');
        $filename = "Laporan_eKinerja_{$slug}_" . now()->format('Ymd_His') . '.doc';

        $safePeriod = e($periodLabel);
        $safeJabatan = e($jabatan);
        $safeUnit = e($unitKerja);

        $embeddedParts = [];
        $cleanNarrative = $this->extractMhtmlImagesForWord($narrativeHtml, $embeddedParts);
        $cleanEvidence = trim($this->extractMhtmlImagesForWord($evidenceHtml, $embeddedParts));

        $isAnnual = $cleanEvidence === '';
        $mainTitle = $isAnnual
            ? 'LAPORAN REKAPITULASI KINERJA TAHUNAN (eKINERJA)'
            : 'LAPORAN KINERJA HARIAN &amp; BUKTI FISIK (eKINERJA)';
        $sectionOneHeading = $isAnnual
            ? ''
            : '<h2>BAGIAN I. URAIAN PELAKSANAAN TUGAS HARIAN &amp; DOKUMENTASI</h2>';
        $sectionTwoBlock = $isAnnual
            ? ''
            : "<br clear=\"all\" style=\"page-break-before:always\" />\n<h2>BAGIAN II. REKAPITULASI RHK &amp; MATRIKS BUKTI FISIK</h2>\n{$cleanEvidence}";

        $mainLocation = 'http://ekinerja.local';

        $wordHtml = <<<HTML
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://w3.org">
<head>
    <meta charset="utf-8">
    <title>Laporan eKinerja - {$safePeriod}</title>
    <style>
        @page { size: A4 portrait; margin: 2cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.5; color: #111827; }
        h1 { font-size: 14pt; text-align: center; text-transform: uppercase; margin-bottom: 4pt; }
        .subtitle { text-align: center; font-size: 10pt; color: #334155; margin-bottom: 14pt; border-bottom: 2px solid #1e293b; padding-bottom: 8pt; }
        h2 { font-size: 12pt; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3pt; margin-top: 14pt; }
        h3 { font-size: 11pt; color: #0f172a; margin-top: 10pt; margin-bottom: 4pt; }
        p { margin: 4pt 0 8pt 0; text-align: justify; }
        table { border-collapse: collapse; width: 100%; margin: 10pt 0; font-size: 9.5pt; }
        th, td { border: 1px solid #475569; padding: 6pt 8pt; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{$mainTitle}</h1>
    <div class="subtitle">
        <strong>Periode:</strong> {$safePeriod} | <strong>Jabatan:</strong> {$safeJabatan} | <strong>Tim Kerja:</strong> {$safeUnit}
    </div>

    {$sectionOneHeading}
    {$cleanNarrative}

    {$sectionTwoBlock}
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
    public function streamMarkdown(string $periodLabel, string $markdown): StreamedResponse
    {
        $slug = Str::slug($periodLabel ?: 'laporan-ekinerja');
        $filename = "Laporan_eKinerja_{$slug}_" . now()->format('Ymd_His') . '.md';

        return response()->streamDownload(function () use ($markdown): void {
            echo $markdown;
        }, $filename, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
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
    private function extractMhtmlImagesForWord(string $html, array &$embeddedParts): string
    {
        return (string) preg_replace_callback(
            '/<img\b[^>]*>/i',
            function (array $matches) use (&$embeddedParts): string {
                $tag = $matches[0];

                if (preg_match('/data-storage-path\s*=\s*["\']([^"\']+)["\']/i', $tag, $pathMatch)) {
                    $storagePath = $pathMatch[1];
                    if ($storagePath !== '' && Storage::disk('public')->exists($storagePath)) {
                        $binary = Storage::disk('public')->get($storagePath);
                        $ext = strtolower(pathinfo($storagePath, PATHINFO_EXTENSION));

                        if ($ext === 'svg') {
                            $converted = $this->convertSvgToPngBinary($binary);
                            if ($converted !== null) {
                                $binary = $converted;
                                $ext = 'png';
                            }
                        }

                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            'gif' => 'image/gif',
                            default => 'image/jpeg',
                        };

                        $idx = count($embeddedParts) + 1;
                        $location = "http://ekinerja.local_{$idx}.{$ext}";

                        $embeddedParts[] = [
                            'location' => $location,
                            'mime' => $mime,
                            'binary' => $binary,
                        ];

                        $updatedTag = (string) preg_replace('/\bsrc\s*=\s*["\'][^"\']*["\']/i', 'src="' . $location . '"', $tag);
                        $updatedTag = (string) preg_replace('/\b(width|height|style)\s*=\s*["\'][^"\']*["\']/i', '', $updatedTag);

                        return rtrim($updatedTag, ' />') . ' width="510" height="287" style="width:510px;height:287px;border:1px solid #cbd5e1;" />';
                    }
                }

                return $tag;
            },
            $html
        );
    }

    private function convertSvgToPngBinary(string $svgContent): ?string
    {
        try {
            $tempPngRel = 'ekinerja-screenshots/tmp-conv-' . Str::random(10) . '.png';
            $wrapperHtml = '<!DOCTYPE html><html><head><style>html,body{margin:0;padding:0;width:1280px;height:720px;overflow:hidden;}svg{width:1280px;height:720px;display:block;}</style></head><body>' . $svgContent . '</body></html>';

            app(EkinerjaHtmlScreenshotService::class)->captureHtmlToPng($wrapperHtml, $tempPngRel);

            if (Storage::disk('public')->exists($tempPngRel)) {
                $pngBinary = Storage::disk('public')->get($tempPngRel);
                Storage::disk('public')->delete($tempPngRel);

                return $pngBinary;
            }
        } catch (Throwable) {
            // Abaikan jika gagal konversi
        }

        return null;
    }
}
