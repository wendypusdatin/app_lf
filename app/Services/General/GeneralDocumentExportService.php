<?php

namespace App\Services\General;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeneralDocumentExportService
{
    public function buildPrintablePdfHtml(string $title, string $bodyHtml): string
    {
        $safeTitle = e($title ?: 'Laporan Analisis Dokumen');
        $generatedAt = now()->translatedFormat('d F Y H:i');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{$safeTitle}</title>
    <style>
        @page { size: A4 portrait; margin: 1.8cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; line-height: 1.55; color: #0f172a; background: #e2e8f0; margin: 0; padding: 0; }
        .toolbar { position: sticky; top: 0; z-index: 50; background: #1e293b; color: #f8fafc; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; }
        .btn-print { background: #16a34a; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; }
        .paper { max-width: 210mm; margin: 24px auto; background: #ffffff; padding: 20mm 18mm; box-shadow: 0 4px 20px rgba(15,23,42,0.15); }
        .doc-header { text-align: center; border-bottom: 2px solid #1e293b; padding-bottom: 12px; margin-bottom: 18px; }
        .doc-header h1 { font-size: 13.5pt; margin: 0 0 4px 0; text-transform: uppercase; }
        .doc-header p { margin: 0; font-size: 9pt; color: #475569; text-align: center; }
        h2 { font-size: 12pt; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin-top: 18px; }
        h3 { font-size: 11pt; color: #0f172a; margin-top: 14px; }
        p { text-align: justify; margin: 6px 0; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 9.5pt; }
        th, td { border: 1px solid #475569; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
        pre, code {
            font-family: Consolas, "Courier New", monospace;
            font-size: 9pt;
            background-color: #f8fafc !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            white-space: pre-wrap !important;
            word-break: break-word !important;
        }
        pre code { border: none; padding: 0; background: transparent !important; }
        @media print {
            body { background: #ffffff; }
            .toolbar { display: none !important; }
            .paper { margin: 0; padding: 0; box-shadow: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Pratinjau Dokumen: {$safeTitle}</strong></div>
        <button class="btn-print" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>
    <div class="paper">
        <div class="doc-header">
            <h1>{$safeTitle}</h1>
            <p>Disusun pada {$generatedAt}</p>
        </div>
        {$bodyHtml}
    </div>
</body>
</html>
HTML;
    }

    public function streamWordDocument(string $title, string $bodyHtml): StreamedResponse
    {
        $slug = Str::slug($title ?: 'laporan-analisis');
        $filename = "{$slug}_" . now()->format('Ymd_His') . '.doc';
        $safeTitle = e($title ?: 'Laporan Analisis Dokumen');
        $generatedAt = now()->translatedFormat('d F Y H:i');

        $wordHtml = <<<HTML
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://w3.org">
<head>
    <meta charset="utf-8">
    <title>{$safeTitle}</title>
    <style>
        @page { size: A4 portrait; margin: 2cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.5; color: #111827; }
        h1 { font-size: 14pt; text-align: center; text-transform: uppercase; margin-bottom: 4pt; }
        .subtitle { text-align: center; font-size: 9.5pt; color: #475569; margin-bottom: 14pt; border-bottom: 2px solid #1e293b; padding-bottom: 8pt; }
        h2 { font-size: 12pt; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3pt; margin-top: 14pt; }
        h3 { font-size: 11pt; color: #0f172a; margin-top: 10pt; margin-bottom: 4pt; }
        p { margin: 4pt 0 8pt 0; text-align: justify; }
        table { border-collapse: collapse; width: 100%; margin: 10pt 0; font-size: 9.5pt; }
        th, td { border: 1px solid #475569; padding: 6pt 8pt; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
        pre, code { font-family: Consolas, "Courier New", monospace; font-size: 9pt; background-color: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1; padding: 8pt; white-space: pre-wrap; }
    </style>
</head>
<body>
    <h1>{$safeTitle}</h1>
    <div class="subtitle">Disusun pada {$generatedAt}</div>
    {$bodyHtml}
</body>
</html>
HTML;

        return response()->streamDownload(function () use ($wordHtml): void {
            echo $wordHtml;
        }, $filename, [
            'Content-Type' => 'application/msword; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function streamMarkdown(string $title, string $markdown): StreamedResponse
    {
        $slug = Str::slug($title ?: 'laporan-analisis');
        $filename = "{$slug}_" . now()->format('Ymd_His') . '.md';

        return response()->streamDownload(function () use ($markdown): void {
            echo $markdown;
        }, $filename, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
