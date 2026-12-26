<?php

namespace App\Services\Ekinerja;

use App\Services\Gemini\GeminiClientService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EkinerjaAnnualAiService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * Menyusun Laporan Tahunan (Januari - Desember) sesuai format output eKinerja BKN (1 Laporan/bulan = 12 Laporan/tahun).
     *
     * @param  array<int, array<string, mixed>>  $activeRhks
     * @param  array<int, array<string, mixed>>  $currentDailyEntries
     */
    public function buildAnnualReport(
        int $userId,
        int $year,
        string $jabatan,
        string $unitKerja,
        array $activeRhks,
        string $currentPeriodLabel = '',
        array $currentDailyEntries = []
    ): array {
        @set_time_limit(300);

        $realMonths = $this->collectMonthlyDataFromDatabase($userId, $year, $currentPeriodLabel, $currentDailyEntries);

        $rhkTitles = array_values(array_filter(array_map(
            fn (array $r): string => trim((string) ($r['rhk_title'] ?? '')),
            $activeRhks
        )));

        if (empty($rhkTitles)) {
            $rhkTitles = ['Pelaksanaan Pengelolaan Sistem Infrastruktur TI dan Layanan Digital'];
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $missingMonthsSpec = [];
        foreach ($monthNames as $mNum => $mName) {
            if (! isset($realMonths[$mNum])) {
                $estDays = $this->countWeekdaysInMonth($year, $mNum);
                $missingMonthsSpec[] = "Bulan {$mNum} ({$mName} {$year}) — estimasi {$estDays} hari kerja efektif";
            }
        }

        $aiProjected = [];
        if (! empty($missingMonthsSpec)) {
            $aiProjected = $this->projectMissingMonthsWithAi($year, $jabatan, $rhkTitles, $missingMonthsSpec);
        }

        $monthsMatrix = [];
        $rhkMonthlyStatus = [];
        foreach ($rhkTitles as $title) {
            $rhkMonthlyStatus[$title] = array_fill(1, 12, '1 Lap');
        }

        foreach ($monthNames as $mNum => $mName) {
            if (isset($realMonths[$mNum])) {
                $monthsMatrix[$mNum] = $realMonths[$mNum];
            } else {
                $proj = $aiProjected[$mNum] ?? null;
                $estDays = $this->countWeekdaysInMonth($year, $mNum);

                $monthsMatrix[$mNum] = [
                    'month_num' => $mNum,
                    'month_name' => "{$mName} {$year}",
                    'source_type' => 'Proyeksi RHK',
                    'total_activities' => $estDays,
                    'summary' => trim((string) ($proj['summary'] ?? "Mengecek kesehatan layanan, memantau trafik dan metrik sistem, serta menyesuaikan konfigurasi kapasitas sesuai RHK bulan {$mName} {$year}.")),
                    'evidence' => trim((string) ($proj['evidence'] ?? "Laporan Bulanan & Log Teknis {$mName} {$year}")),
                ];
            }
        }

        $markdown = $this->renderAnnualMarkdown(
            $year,
            $jabatan,
            $unitKerja,
            $monthsMatrix,
            $rhkMonthlyStatus
        );

        return [
            'markdown' => $markdown,
            'real_months_count' => count($realMonths),
            'projected_months_count' => 12 - count($realMonths),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function collectMonthlyDataFromDatabase(
        int $userId,
        int $year,
        string $currentPeriodLabel,
        array $currentDailyEntries
    ): array {
        $collected = [];

        if (Schema::hasTable('ekinerja_reports')) {
            $rows = DB::table('ekinerja_reports')
                ->where('user_id', $userId)
                ->orderBy('updated_at')
                ->get();

            foreach ($rows as $row) {
                $payload = json_decode((string) ($row->draft_payload ?? ''), true);
                if (! is_array($payload)) {
                    continue;
                }

                $startDate = (string) ($payload['start_date'] ?? '');
                $entries = is_array($payload['daily_entries'] ?? null) ? $payload['daily_entries'] : [];
                $parsedMonth = $this->resolveMonthFromPayload($startDate, (string) ($payload['period_label'] ?? ''), $year);

                if ($parsedMonth !== null && ! empty($entries)) {
                    $summarized = $this->summarizeEntriesForMonth($parsedMonth, $year, $entries);
                    if ($summarized !== null) {
                        $collected[$parsedMonth] = $summarized;
                    }
                }
            }
        }

        if (! empty($currentDailyEntries)) {
            $firstDate = (string) ($currentDailyEntries[0]['date'] ?? '');
            $activeMonth = $this->resolveMonthFromPayload($firstDate, $currentPeriodLabel, $year);
            if ($activeMonth !== null) {
                $summarized = $this->summarizeEntriesForMonth($activeMonth, $year, $currentDailyEntries);
                if ($summarized !== null) {
                    $collected[$activeMonth] = $summarized;
                }
            }
        }

        return $collected;
    }
    private function summarizeEntriesForMonth(int $monthNum, int $year, array $entries): ?array
    {
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $validCount = 0;
        $snippets = [];
        $shotTotal = 0;

        foreach ($entries as $e) {
            $narr = trim((string) ($e['narrative'] ?? ''));
            if ($narr === '') {
                continue;
            }

            $validCount++;

            $shots = ! empty($e['screenshots']) && is_array($e['screenshots'])
                ? count($e['screenshots'])
                : (! empty($e['screenshot_path']) ? 1 : 0);
            $shotTotal += $shots;

            if (count($snippets) < 3) {
                $firstSentence = strtok($narr, '.') ?: mb_substr($narr, 0, 110);
                $snippets[] = trim($firstSentence);
            }
        }

        // Abaikan draf bulan kosong (0 kegiatan terisi) agar diproyeksikan otomatis
        if ($validCount === 0) {
            return null;
        }

        $mName = $monthNames[$monthNum] ?? "Bulan {$monthNum}";

        return [
            'month_num' => $monthNum,
            'month_name' => "{$mName} {$year}",
            'source_type' => 'Data Riil Tersimpan',
            'total_activities' => $validCount,
            'summary' => implode('. ', $snippets) . '.',
            'evidence' => "1 Laporan Bulanan ({$validCount} Catatan Harian & {$shotTotal} Lampiran Gambar)",
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function projectMissingMonthsWithAi(int $year, string $jabatan, array $rhkTitles, array $missingMonthsSpec): array
    {
        $rhkList = implode("\n- ", $rhkTitles);
        $monthsList = implode("\n- ", $missingMonthsSpec);

        $prompt = <<<PROMPT
Anda adalah praktisi IT ASN ({$jabatan}) yang menyusun ringkasan rekapitulasi laporan kinerja tahunan tahun {$year}.
Daftar RHK Pegawai:
- {$rhkList}

Bulan-bulan berikut belum memiliki catatan harian di database sehingga perlu disusun ringkasan proyeksi bulanan yang realistis, bervariasi antarbulan, dan bergaya bahasa manusia biasa (lugas, langsung ke inti teknis, tanpa kata klise AI seperti 'komprehensif', 'guna memastikan', 'secara dini', 'optimal', atau 'kontinuitas'):
- {$monthsList}

Tugas Anda:
Untuk setiap bulan pada daftar di atas, tuliskan:
1. `summary`: 2 kalimat ringkas aktivitas teknis utama bulan tersebut sesuai RHK dengan gaya bahasa manusia biasa.
2. `evidence`: Nama kumpulan dokumen bukti dukung bulanan (contoh: "1 Laporan Bulanan & Dokumentasi Teknis").
PROMPT;

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 4096,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'months' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'month_num' => ['type' => 'INTEGER'],
                                    'summary' => ['type' => 'STRING'],
                                    'evidence' => ['type' => 'STRING'],
                                ],
                                'required' => ['month_num', 'summary', 'evidence'],
                            ],
                        ],
                    ],
                    'required' => ['months'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true) ?: [];

        $mapped = [];
        foreach ($parsed['months'] ?? [] as $m) {
            $num = (int) ($m['month_num'] ?? 0);
            if ($num >= 1 && $num <= 12) {
                $mapped[$num] = $m;
            }
        }

        return $mapped;
    }

    private function renderAnnualMarkdown(
        int $year,
        string $jabatan,
        string $unitKerja,
        array $monthsMatrix,
        array $rhkMonthlyStatus
    ): string {
        $md = "## Bagian I. Matriks Realisasi Output Bulanan per RHK (Januari – Desember {$year})\n\n";
        $md .= "| No | Butir Rencana Hasil Kerja (RHK) | Jan | Feb | Mar | Apr | Mei | Jun | Jul | Agu | Sep | Okt | Nov | Des | Total Setahun |\n";
        $md .= "| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |\n";

        $no = 1;
        foreach ($rhkMonthlyStatus as $title => $cols) {
            $safeTitle = str_replace('|', '-', $title);
            $monthCells = [];
            for ($m = 1; $m <= 12; $m++) {
                $monthCells[] = (string) ($cols[$m] ?? '1 Lap');
            }
            $md .= "| {$no} | {$safeTitle} | " . implode(' | ', $monthCells) . " | **12 Laporan** |\n";
            $no++;
        }

        $md .= "\n## Bagian II. Ringkasan Pelaksanaan & Bukti Dukung Bulanan ({$year})\n\n";
        $md .= "| Bulan | Sumber Data | Hari Kerja | Ringkasan Kegiatan Teknis | Bukti Dukung |\n";
        $md .= "| :--- | :--- | :---: | :--- | :--- |\n";

        foreach ($monthsMatrix as $mData) {
            $mName = str_replace('|', '-', (string) $mData['month_name']);
            $src = str_replace('|', '-', (string) $mData['source_type']);
            $vol = (int) $mData['total_activities'] . ' Hari';
            $sum = str_replace(['|', "\r", "\n"], ['-', ' ', ' '], (string) $mData['summary']);
            $ev = str_replace('|', '-', (string) $mData['evidence']);
            $md .= "| {$mName} | {$src} | {$vol} | {$sum} | {$ev} |\n";
        }

        $safeJabatan = trim($jabatan) !== '' ? trim($jabatan) : 'Pegawai';
        $safeUnit = trim($unitKerja) !== '' ? trim($unitKerja) : 'Tim Kerja';

        $md .= "\n## Bagian III. Penutup\n\n";
        $md .= "Demikian rekapitulasi laporan pelaksanaan tugas {$safeJabatan} ({$safeUnit}) selama tahun {$year} ini disusun sebagai bahan pertanggungjawaban kinerja tahunan.\n";

        return $md;
    }

    private function countWeekdaysInMonth(int $year, int $month): int
    {
        $cursor = Carbon::create($year, $month, 1);
        $end = $cursor->copy()->endOfMonth();
        $days = 0;

        while ($cursor->lte($end)) {
            if (! $cursor->isWeekend()) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days;
    }

    private function resolveMonthFromPayload(string $dateStr, string $periodLabel, int $targetYear): ?int
    {
        if ($dateStr !== '') {
            try {
                $dt = Carbon::parse($dateStr);
                if ($dt->year === $targetYear) {
                    return $dt->month;
                }
            } catch (\Throwable) {
                // Lanjut cek periodLabel
            }
        }

        $lower = mb_strtolower($periodLabel);
        if (! str_contains($lower, (string) $targetYear)) {
            return null;
        }

        $map = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];

        foreach ($map as $name => $num) {
            if (str_contains($lower, $name)) {
                return $num;
            }
        }

        return null;
    }
}
