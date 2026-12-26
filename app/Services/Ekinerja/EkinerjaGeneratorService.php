<?php

namespace App\Services\Ekinerja;

use App\Models\AnalysisPromptTemplate;
use App\Models\EkinerjaReport;
use App\Services\Gemini\GeminiClientService;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use RuntimeException;

class EkinerjaGeneratorService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * Menghasilkan otomatis Detail Pekerjaan Harian & Dokumen Output dari Uraian RHK menggunakan Gemini AI.
     *
     * @return array{work_details: string, output_doc: string}
     */
    public function suggestRhkDetails(string $rhkTitle): array
    {
        $cleanTitle = strip_tags(trim($rhkTitle));

        $prompt = <<<PROMPT
Anda adalah Asisten Penyusun SKP & eKinerja BKN (ASN).
Berdasarkan Uraian Rencana Hasil Kerja (RHK) berikut:
"{$cleanTitle}"

Buatkan:
1. 'work_details': Rincian aktivitas teknis harian yang konkret, terukur, dan bertahap (2-3 kalimat padat dalam Bahasa Indonesia baku) yang dikerjakan pegawai untuk mencapai RHK tersebut.
2. 'output_doc': Nama dokumen fisik/digital bukti dukung hasil kerja yang sesuai standar eKinerja BKN (contoh: Laporan Monitoring Sistem, Log Pemeliharaan, Berita Acara, atau Surat Tugas dan Laporan Tertulis Terlampir di Cloud jika terkait direktif/tugas kedinasan).
PROMPT;

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 512,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'work_details' => ['type' => 'STRING'],
                        'output_doc' => ['type' => 'STRING'],
                    ],
                    'required' => ['work_details', 'output_doc'],
                ],
            ],
        ];

        $response = $this->clientService->generateContent($payload);
        $rawJson = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($rawJson, true);

        if (empty($parsed['work_details']) || empty($parsed['output_doc'])) {
            throw new RuntimeException('Gemini AI gagal menyusun detail pekerjaan dan bukti dukung.');
        }

        return [
            'work_details' => strip_tags(trim($parsed['work_details'])),
            'output_doc' => strip_tags(trim($parsed['output_doc'])),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function extractEffectiveWorkingDays(
        string $startDate,
        string $endDate,
        string $holidaysRaw = '',
        string $dutyDatesRaw = ''
    ): array {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start)) {
            throw new RuntimeException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        if ($start->diffInDays($end) > 62) {
            throw new RuntimeException('Rentang tanggal maksimal 62 hari per satu kali pembuatan dokumen.');
        }

        $holidayDates = $this->parseDateList($holidaysRaw);
        $dutyDates = $this->parseDateList($dutyDatesRaw);

        $daysIndonesian = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $workingDays = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $dateStr = $date->toDateString();
            $isDutyDay = in_array($dateStr, $dutyDates, true);

            if (in_array($dateStr, $holidayDates, true) && ! $isDutyDay) {
                continue;
            }

            if (($date->isSaturday() || $date->isSunday()) && ! $isDutyDay) {
                continue;
            }

            $dayName = $daysIndonesian[$date->dayOfWeek] ?? '';
            $baseLabel = "{$dayName}, " . $date->translatedFormat('d F Y') . " ({$dateStr})";

            if ($isDutyDay) {
                $workingDays[] = "{$baseLabel} -> [STATUS: TUGAS KEDINASAN / DINAS LUAR — Wajib tetap dicantumkan di laporan sesuai RHK tugas kedinasan/direktif pimpinan dengan Output/Bukti Dukung: 'Surat Tugas dan Laporan Tertulis Terlampir di Cloud']";
            } else {
                $workingDays[] = $baseLabel;
            }
        }

        if (empty($workingDays)) {
            throw new RuntimeException('Tidak ditemukan hari kerja efektif pada rentang tanggal yang dipilih.');
        }

        return $workingDays;
    }

    public function generateAndSaveReport(
        int $userId,
        string $periodLabel,
        string $startDate,
        string $endDate,
        string $rhkList,
        string $rawNotes = '',
        string $holidaysRaw = '',
        string $dutyDatesRaw = ''
    ): EkinerjaReport {
        $workingDays = $this->extractEffectiveWorkingDays($startDate, $endDate, $holidaysRaw, $dutyDatesRaw);
        $workingDaysCount = count($workingDays);
        $datesListText = implode("\n", array_map(fn (string $d, int $i): string => ($i + 1) . ". {$d}", $workingDays, array_keys($workingDays)));

        $template = AnalysisPromptTemplate::getActiveForModule('ekinerja_bkn');

        $dutyInstruction = trim($dutyDatesRaw) !== ''
            ? "\nATURAN KHUSUS TUGAS KEDINASAN: Pada tanggal yang bertanda [STATUS: TUGAS KEDINASAN / DINAS LUAR], tanggal tersebut TETAP MUNCUL dalam tabel laporan harian, diisi uraian pelaksanaan tugas kedinasan sesuai RHK terkait (seperti pemenuhan direktif pimpinan/perjalanan dinas), dan pada kolom Output / Bukti Dukung wajib ditulis: 'Surat Tugas dan Laporan Tertulis Terlampir di Cloud'.\n"
            : '';

        $enrichedNotes = "DAFTAR TANGGAL HARI KERJA EFEKTIF YANG WAJIB DIISI ({$workingDaysCount} HARI KERJA):\n{$datesListText}\n{$dutyInstruction}\nCATATAN / DETAIL PEKERJAAN TAMBAHAN:\n" . ($rawNotes !== '' ? $rawNotes : 'Sesuaikan aktivitas harian secara logis dan bertahap dengan RHK di atas.');

        $compiledPrompt = str_replace(
            ['{{periode}}', '{{rhk_list}}', '{{raw_notes}}'],
            [strip_tags(trim($periodLabel)), strip_tags(trim($rhkList)), strip_tags($enrichedNotes)],
            $template->user_prompt_template
        );

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $template->system_instruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $compiledPrompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => (float) ($template->temperature ?? 0.25),
                'maxOutputTokens' => 4096,
            ],
        ];

        $response = $this->clientService->generateContent($payload);
        $replyMarkdown = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';

        if (trim($replyMarkdown) === '') {
            throw new RuntimeException('Gemini AI tidak mengembalikan teks laporan eKinerja.');
        }

        return EkinerjaReport::create([
            'user_id' => $userId,
            'period_label' => strip_tags(trim($periodLabel)),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'working_days_count' => $workingDaysCount,
            'duty_dates_raw' => $dutyDatesRaw !== '' ? strip_tags(trim($dutyDatesRaw)) : null,
            'rhk_list' => strip_tags(trim($rhkList)),
            'raw_notes' => $rawNotes !== '' ? strip_tags(trim($rawNotes)) : null,
            'generated_markdown' => $replyMarkdown,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function parseDateList(string $raw): array
    {
        $dates = [];
        $segments = preg_split('/[,;\n]+/', trim($raw)) ?: [];

        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }

            if (preg_match('/(\d{4}-\d{2}-\d{2})\s*(?:s\/d|sd|to|-)\s*(\d{4}-\d{2}-\d{2})/i', $segment, $m)) {
                try {
                    foreach (CarbonPeriod::create(Carbon::parse($m[1]), Carbon::parse($m[2])) as $d) {
                        $dates[] = $d->toDateString();
                    }
                } catch (\Throwable) {
                }
                continue;
            }

            try {
                $dates[] = Carbon::parse($segment)->toDateString();
            } catch (\Throwable) {
            }
        }

        return array_values(array_unique($dates));
    }
}
