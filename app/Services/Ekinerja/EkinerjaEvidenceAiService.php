<?php

namespace App\Services\Ekinerja;

class EkinerjaEvidenceAiService
{
    /**
     * Tahap 4: Merakit Rekapitulasi Pelaksanaan Harian, Rekap per RHK, & Penutup Laporan
     * secara instan dengan bahasa laporan ASN yang lugas dan natural (tanpa kalimat klise AI).
     *
     * @param  array<int, array<string, mixed>>  $dailyEntries
     */
    public function generatePhysicalEvidence(string $periodLabel, string $jabatan, array $dailyEntries): string
    {
        $dutyOutput = EkinerjaStepAiService::DUTY_OUTPUT_TEXT;
        $tableRows = [];
        $rhkCounter = [];
        $rowNo = 1;

        foreach ($dailyEntries as $entry) {
            $dayLabel = str_replace('|', '-', (string) ($entry['day_label'] ?? $entry['date'] ?? ''));
            $isDuty = (bool) ($entry['is_duty'] ?? false);
            $rhk = str_replace('|', '-', trim((string) ($entry['rhk_reference'] ?? '')));
            $narrative = str_replace(['|', "\r", "\n"], ['-', ' ', ' '], trim((string) ($entry['narrative'] ?? '')));

            if ($narrative === '') {
                continue;
            }

            if ($rhk === '') {
                $rhk = $isDuty ? 'Pelaksanaan Tugas Kedinasan / Direktif Pimpinan' : 'Pelaksanaan Tugas Teknis Jabatan';
            }

            $summary = mb_substr($narrative, 0, 220) . (mb_strlen($narrative) > 220 ? '...' : '');

            $shotCount = ! empty($entry['screenshots']) && is_array($entry['screenshots'])
                ? count($entry['screenshots'])
                : (! empty($entry['screenshot_path']) ? 1 : 0);

            $docName = $isDuty
                ? $dutyOutput
                : str_replace('|', '-', (string) ($entry['output_doc'] ?? 'Laporan Teknis Harian'))
                    . ($shotCount > 0 ? " ({$shotCount} Lampiran Gambar)" : '');

            $tableRows[] = "| {$rowNo} | {$dayLabel} | {$rhk} | {$summary} | {$docName} |";
            $rhkCounter[$rhk] = ($rhkCounter[$rhk] ?? 0) + 1;
            $rowNo++;
        }

        if (empty($tableRows)) {
            return "Belum ada uraian kegiatan harian yang terisi pada Tahap 3.";
        }

        $rekapRows = [];
        $rNo = 1;
        foreach ($rhkCounter as $rhkTitle => $count) {
            if (trim((string) $rhkTitle) === '') {
                continue;
            }
            $rekapRows[] = "| {$rNo} | {$rhkTitle} | {$count} Kegiatan | Terlaksana |";
            $rNo++;
        }

        $safePeriod = trim($periodLabel) !== '' ? trim($periodLabel) : 'berjalan';
        $safeJabatan = trim($jabatan) !== '' ? trim($jabatan) : 'Pegawai';

        $md = "## Lampiran 1: Rekapitulasi Pelaksanaan Kegiatan Harian\n\n";
        $md .= "| No | Tanggal | RHK Acuan | Ringkasan Kegiatan | Output / Bukti Dukung |\n";
        $md .= "| :--- | :--- | :--- | :--- | :--- |\n";
        $md .= implode("\n", $tableRows) . "\n\n";

        $md .= "## Lampiran 2: Rekapitulasi Jumlah Kegiatan per Butir RHK\n\n";
        $md .= "| No | Butir Rencana Hasil Kerja (RHK) | Jumlah Kegiatan | Keterangan |\n";
        $md .= "| :--- | :--- | :--- | :--- |\n";
        $md .= implode("\n", $rekapRows) . "\n\n";

        $md .= "## Lampiran 3: Penutup\n\n";
        $md .= "Demikian laporan pelaksanaan kegiatan harian {$safeJabatan} untuk periode {$safePeriod} ini disusun sesuai dengan pekerjaan teknis yang telah dilaksanakan beserta lampiran dokumentasinya sebagai bahan pertanggungjawaban kinerja.";

        return $md;
    }
}
