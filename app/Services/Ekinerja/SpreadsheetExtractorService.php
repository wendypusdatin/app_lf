<?php

namespace App\Services\Ekinerja;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SpreadsheetExtractorService
{
    public function extractXlsx(string $path): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak aktif di server untuk membaca file .xlsx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak dapat dibuka atau rusak.');
        }

        $sharedStrings = $this->readSharedStrings($zip);
        $sheetNames = $this->readSheetNames($zip);
        $outputBlocks = [];
        $sheetIndex = 0;

        while (($sheetXmlStr = $zip->getFromName('xl/worksheets/sheet' . ($sheetIndex + 1) . '.xml')) !== false) {
            $title = $sheetNames[$sheetIndex] ?? ('Sheet ' . ($sheetIndex + 1));
            $sheetIndex++;

            $parsedSheet = $this->parseWorksheetXml($sheetXmlStr, $title, $sharedStrings);
            if ($parsedSheet !== '') {
                $outputBlocks[] = $parsedSheet;
            }
        }

        $zip->close();

        if (empty($outputBlocks)) {
            throw new RuntimeException('Spreadsheet .xlsx kosong atau tidak memiliki sel data yang dapat dibaca.');
        }

        return mb_substr(implode("\n\n", $outputBlocks), 0, 28000);
    }

    public function extractCsv(string $path): string
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('File CSV tidak dapat dibuka.');
        }

        $lines = [];
        $rowNum = 0;

        while (($row = fgetcsv($handle, 4096, ',')) !== false) {
            $rowNum++;
            if ($rowNum > 150) {
                break;
            }

            if (count($row) === 1 && str_contains((string) $row[0], ';')) {
                $row = str_getcsv((string) $row[0], ';');
            }

            $cleaned = array_map(fn ($cell): string => trim(strip_tags((string) $cell)) ?: '-', $row);
            $prefix = $rowNum === 1 ? 'HEADER' : "Baris {$rowNum}";
            $lines[] = "[{$prefix}] " . implode(' | ', $cleaned);
        }

        fclose($handle);

        if (empty($lines)) {
            throw new RuntimeException('File CSV kosong.');
        }

        return mb_substr("=== DATA TABEL CSV ===\n" . implode("\n", $lines), 0, 28000);
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $strings = [];
        $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStr === false) {
            return $strings;
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlStr, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();

        if ($xml === false) {
            return $strings;
        }

        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $parts = [];
                foreach ($si->r as $r) {
                    $parts[] = (string) ($r->t ?? '');
                }
                $strings[] = implode('', $parts);
            }
        }

        return $strings;
    }

    /**
     * @return array<int, string>
     */
    private function readSheetNames(ZipArchive $zip): array
    {
        $names = [];
        $xmlStr = $zip->getFromName('xl/workbook.xml');
        if ($xmlStr === false) {
            return $names;
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlStr, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();

        if ($xml !== false && isset($xml->sheets->sheet)) {
            foreach ($xml->sheets->sheet as $sheet) {
                $names[] = (string) ($sheet['name'] ?? 'Sheet');
            }
        }

        return $names;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function parseWorksheetXml(string $xmlStr, string $title, array $sharedStrings): string
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlStr, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();

        if ($xml === false || ! isset($xml->sheetData->row)) {
            return '';
        }

        $rows = [];
        $rowCount = 0;

        foreach ($xml->sheetData->row as $row) {
            $rowCount++;
            if ($rowCount > 120) {
                break;
            }

            $cells = [];
            foreach ($row->c as $c) {
                $type = (string) ($c['t'] ?? '');
                $val = isset($c->v) ? (string) $c->v : '';

                if ($type === 's' && $val !== '') {
                    $val = $sharedStrings[(int) $val] ?? $val;
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string) $c->is->t;
                }

                $cleanVal = trim(preg_replace('/\s+/', ' ', strip_tags($val)));
                $cells[] = $cleanVal === '' ? '-' : $cleanVal;
            }

            if (! empty(array_filter($cells, fn (string $v): bool => $v !== '-'))) {
                $prefix = $rowCount === 1 ? 'HEADER' : "Baris {$rowCount}";
                $rows[] = "[{$prefix}] " . implode(' | ', $cells);
            }
        }

        if (empty($rows)) {
            return '';
        }

        return "=== SPREADSHEET SHEET: {$title} (Total Baris Terbaca: {$rowCount}) ===\n" . implode("\n", $rows);
    }
}
