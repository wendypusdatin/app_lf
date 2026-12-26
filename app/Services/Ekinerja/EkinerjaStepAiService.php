<?php

namespace App\Services\Ekinerja;

use App\Services\Gemini\GeminiClientService;
use RuntimeException;

class EkinerjaStepAiService
{
    public const DUTY_NARRATIVE_TEXT = 'Melaksanakan kegiatan Tugas Kedinasan sesuai penugasan pimpinan';
    public const DUTY_OUTPUT_TEXT = 'ST dan Laporan dalam Cloud ini';

    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    public function expandKeywordsToScope(string $supervisorRhk, string $roleFocus, string $keywords): string
    {
        $prompt = <<<PROMPT
Anda adalah rekan kerja senior di bidang IT Pemerintahan (ASN) yang membantu menyusun cakupan kerja SKP.
Konteks penugasan pegawai:
- RHK Atasan Langsung: "{$supervisorRhk}"
- Fokus Peran / Spesialisasi: "{$roleFocus}"
- Kata Kunci Menu / Aktivitas Teknis di Layar: "{$keywords}"

Tugas Anda:
Terjemahkan kata kunci teknis di atas menjadi 1 paragraf ringkas (2-3 kalimat Bahasa Indonesia yang lugas dan natural, tidak kaku) yang menjelaskan batasan dan cakupan pekerjaan nyata pegawai tersebut agar siap dipakai sebagai acuan penyusunan RHK dan catatan kinerja harian. Hindari pekerjaan fisik yang tidak relevan dengan kata kunci.
PROMPT;

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 512,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'scope_description' => ['type' => 'STRING'],
                    ],
                    'required' => ['scope_description'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true);
        $result = trim((string) ($parsed['scope_description'] ?? ''));

        if ($result === '') {
            throw new RuntimeException('Gemini AI gagal merumuskan deskripsi cakupan kerja dari kata kunci.');
        }

        return strip_tags($result);
    }

    /**
     * @param  array<int, array<string, mixed>>  $selectedScopes
     * @return array<int, string>
     */
    public function generateRhksFromRole(
        string $jabatan,
        string $unitKerja,
        array $selectedScopes = [],
        bool $includeDirectiveRhk = false
    ): array {
        $contextBlock = '';
        if (! empty($selectedScopes)) {
            $contextBlock .= "\nPETA PENYELARASAN RHK ATASAN & CAKUPAN PEKERJAAN NYATA PEGAWAI:\n";
            foreach ($selectedScopes as $idx => $scope) {
                $num = $idx + 1;
                $sup = trim((string) ($scope['supervisor_rhk'] ?? ''));
                $focus = trim((string) ($scope['role_focus'] ?? ''));
                $kw = trim((string) ($scope['keywords'] ?? ''));
                $desc = trim((string) ($scope['scope_description'] ?? ''));

                $contextBlock .= "{$num}. RHK Atasan: {$sup}\n";
                if ($focus !== '') {
                    $contextBlock .= "   Fokus Peran Nyata: {$focus}\n";
                }
                if ($kw !== '') {
                    $contextBlock .= "   Kata Kunci Teknis/Tools: {$kw}\n";
                }
                if ($desc !== '') {
                    $contextBlock .= "   Batasan Cakupan Kerja: {$desc}\n";
                }
            }
            $contextBlock .= "\nATURAN WAJIB PENYUSUNAN RHK:\n"
                . "- Susun butir RHK SKP pegawai yang 100% selaras dengan RHK Atasan dan Batasan Cakupan Kerja nyata di atas (minimal 1 hingga 2 butir RHK per cakupan terpilih, total 2-4 butir RHK).\n"
                . "- JANGAN membuat RHK tentang pekerjaan fisik (seperti tarik kabel, switch fisik, atau perawatan ruang server fisik) apabila cakupan kerja pegawai berfokus pada sistem/aplikasi/container/trafik.\n";
        } else {
            $contextBlock = "\nSusun 3 butir Rencana Hasil Kerja (RHK) SKP eKinerja BKN yang paling relevan, terukur, dan baku sesuai jabatan dan unit kerja tersebut.\n";
        }

        $directiveRule = $includeDirectiveRhk
            ? "- Sertakan juga 1 butir RHK tambahan tentang pelaksanaan pemenuhan direktif pimpinan / tugas kedinasan."
            : "- JANGAN menyertakan RHK tentang direktif pimpinan / tugas kedinasan karena sedang tidak ada penugasan khusus.";

        $prompt = "Anda adalah Asisten Penyusun SKP & eKinerja BKN (ASN).\n"
            . "Jabatan Pegawai: '{$jabatan}'\n"
            . "Unit Kerja: '{$unitKerja}'\n"
            . "{$contextBlock}\n"
            . "{$directiveRule}\n"
            . "Gunakan bahasa baku SKP BKN (diawali kata seperti 'Terlaksananya...', 'Tersusunnya...', atau kata kerja operasional terukur).";

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.3,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'rhks' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                    ],
                    'required' => ['rhks'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true);

        return $parsed['rhks'] ?? [];
    }
    /**
     * @param  array<int, array<string, mixed>>  $rhkItems
     * @param  array<int, array<string, mixed>>  $selectedScopes
     * @return array<int, array<string, mixed>>
     */
    public function generateDetailsFromRhks(array $rhkItems, array $selectedScopes = []): array
    {
        $listText = '';
        foreach ($rhkItems as $i => $item) {
            $listText .= ($i + 1) . '. ' . $item['rhk_title'] . "\n";
        }

        $scopeContext = '';
        if (! empty($selectedScopes)) {
            $scopeContext = "\nKONTEKS CAKUPAN & TOOLS TEKNIS YANG DIGUNAKAN PEGAWAI:\n";
            foreach ($selectedScopes as $s) {
                $scopeContext .= '- ' . ($s['role_focus'] ?? '') . ' (' . ($s['keywords'] ?? '') . '): ' . ($s['scope_description'] ?? '') . "\n";
            }
        }

        $dutyOutput = self::DUTY_OUTPUT_TEXT;

        $prompt = "Berdasarkan daftar RHK berikut:\n{$listText}\n{$scopeContext}\n"
            . "Untuk setiap RHK, susun:\n"
            . "1. 'work_details': Rincian pekerjaan teknis (3-4 kalimat lugas dan natural seperti praktisi IT) meliputi menu/parameter apa saja yang dicek, indikator teknisnya, dan batas amannya sesuai konteks cakupan teknis di atas. (Khusus RHK tugas kedinasan/direktif pimpinan, jelaskan secara ringkas bahwa pelaksanaan tugas kedinasan didokumentasikan pada ST dan Laporan dalam Cloud ini).\n"
            . "2. 'output_doc': Nama dokumen bukti dukung resmi (jika terkait tugas kedinasan/direktif, wajib tulis persis: '{$dutyOutput}').";

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.3,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'items' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'rhk_title' => ['type' => 'STRING'],
                                    'work_details' => ['type' => 'STRING'],
                                    'output_doc' => ['type' => 'STRING'],
                                ],
                                'required' => ['rhk_title', 'work_details', 'output_doc'],
                            ],
                        ],
                    ],
                    'required' => ['items'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true);

        return $parsed['items'] ?? $rhkItems;
    }

    public function buildInitialSkeletonEntries(array $workingDays): array
    {
        $entries = [];

        foreach ($workingDays as $wd) {
            $isDuty = (bool) ($wd['is_duty'] ?? false);
            $rangeShort = (string) ($wd['range_short'] ?? '');

            if ($isDuty) {
                $note = trim((string) ($wd['activity_note'] ?? ''));
                $entries[] = [
                    'date' => $wd['date'],
                    'day_label' => $wd['label'],
                    'range_short' => $rangeShort,
                    'is_duty' => true,
                    'rhk_reference' => 'Pelaksanaan Tugas Kedinasan / Direktif Pimpinan',
                    'narrative' => $note !== '' ? $note : self::DUTY_NARRATIVE_TEXT,
                    'output_doc' => self::DUTY_OUTPUT_TEXT,
                    'screenshot_path' => null,
                    'screenshot_caption' => '',
                    'screenshots' => [],
                ];
                continue;
            }

            $entries[] = [
                'date' => $wd['date'],
                'day_label' => $wd['label'],
                'range_short' => $rangeShort,
                'is_duty' => false,
                'rhk_reference' => '',
                'narrative' => '',
                'output_doc' => '',
                'screenshot_path' => null,
                'screenshot_caption' => '',
                'screenshots' => [],
            ];
        }

        return $entries;
    }
    public function fillNextBatchNarratives(
        string $periodLabel,
        string $jabatan,
        array $entries,
        array $rhkItems,
        int $batchSize = 7,
        bool $preserveExistingRhk = false
    ): array {
        $targetIndices = [];
        foreach ($entries as $idx => $entry) {
            $isDuty = (bool) ($entry['is_duty'] ?? false);
            $isEmpty = trim((string) ($entry['narrative'] ?? '')) === '';

            if (! $isDuty && $isEmpty) {
                $targetIndices[] = $idx;
                if (count($targetIndices) >= $batchSize) {
                    break;
                }
            }
        }

        if (empty($targetIndices)) {
            return ['entries' => $entries, 'filled_count' => 0];
        }

        $assignedRhkMap = $this->assignBalancedRandomRhks($targetIndices, $entries, $rhkItems, $preserveExistingRhk);

        $rhkSpec = '';
        foreach ($rhkItems as $i => $r) {
            $rhkSpec .= 'RHK #' . ($i + 1) . ": {$r['rhk_title']}\nDetail Teknis: {$r['work_details']}\nOutput Acuan: {$r['output_doc']}\n\n";
        }

        $daysText = '';
        foreach ($targetIndices as $num => $idx) {
            $d = $entries[$idx];
            $assignedTitle = $assignedRhkMap[$idx] ?? ($rhkItems[0]['rhk_title'] ?? 'Pelaksanaan Tugas Jabatan');
            $daysText .= ($num + 1) . ". Date: {$d['date']} | Label: {$d['day_label']} | WAJIB RHK ACUAN: {$assignedTitle}\n";
        }

        $prompt = "Susun catatan laporan pekerjaan teknis harian (1 paragraf awal yang lugas, alami, dan tidak kaku) untuk:\n"
            . "Periode: {$periodLabel}\n"
            . "Jabatan: {$jabatan}\n\n"
            . "DAFTAR LENGKAP RHK & DETAIL TEKNIS:\n{$rhkSpec}\n"
            . "DAFTAR TANGGAL & PENUGASAN RHK MASING-MASING TANGGAL:\n{$daysText}\n"
            . "ATURAN GAYA BAHASA MANUSIA (WAJIB DIPATUHI AGAR TIDAK TERBACA SEPERTI AI):\n"
            . "1. Kembalikan JSON array entries dengan jumlah item PERSIS SAMA dengan daftar tanggal di atas.\n"
            . "2. Setiap tanggal WAJIB menggunakan `rhk_reference` dan membahas topik yang sesuai dengan `WAJIB RHK ACUAN` pada baris tanggal tersebut.\n"
            . "3. **Gaya Bahasa Praktisi Lapangan (Bukan Bahasa Buku/AI)**:\n"
            . "   - Tulis 3–4 kalimat pendek hingga menengah yang lugas, jujur, dan langsung ke inti pekerjaan.\n"
            . "   - Awali langsung dengan kata kerja sehari-hari seperti 'Mengecek...', 'Memantau...', 'Menjalankan...', 'Menyisir...', 'Menyesuaikan...', 'Menguji...' dan variasikan pembuka kalimat antar tanggal.\n"
            . "   - **BLACKLIST KATA AI**: DILARANG KERAS memakai kata/frasa klise AI seperti 'komprehensif', 'secara dini', 'optimal', 'signifikan', 'kontinuitas', 'berkesinambungan', 'guna memastikan', 'untuk menjamin', 'saya memulai', 'pada pagi/siang/sore hari', atau kata ganti 'saya'.\n"
            . "4. **Angka Metrik & Tindak Lanjut Nyata**:\n"
            . "   - Sebutkan nama tools/dashboard resmi yang dibuka, angka hasil pengecekan aktual dibanding batas amannya (threshold), serta keputusan teknis di lapangan (misalnya: karena metrik masih aman di bawah threshold maka belum perlu scaling, atau sempat ada kenaikan trafik/latensi lalu dilakukan penyesuaian parameter).\n"
            . "5. DILARANG KERAS menulis kalimat basa-basi pengunggahan ke eKinerja BKN.\n"
            . "6. Isi `output_doc` dengan nama dokumen bukti teknis/log yang spesifik dan wajar.";

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => 'Anda adalah praktisi Cloud & Network Engineer ASN yang menulis log pekerjaan harian untuk laporan kinerja. Gunakan bahasa Indonesia yang lugas, alami seperti tulisan manusia biasa di kantor, tidak bertele-tele, bebas dari kata-kata klise AI (seperti komprehensif, guna memastikan, secara dini, optimal, kontinuitas), dan selalu mencantumkan angka pengecekan beserta batas amannya.']],
            ],
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.45,
                'maxOutputTokens' => 8192,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'entries' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'date' => ['type' => 'STRING'],
                                    'day_label' => ['type' => 'STRING'],
                                    'rhk_reference' => ['type' => 'STRING'],
                                    'narrative' => ['type' => 'STRING'],
                                    'output_doc' => ['type' => 'STRING'],
                                ],
                                'required' => ['date', 'day_label', 'rhk_reference', 'narrative', 'output_doc'],
                            ],
                        ],
                    ],
                    'required' => ['entries'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true);
        $rawEntries = $parsed['entries'] ?? [];

        if (empty($rawEntries)) {
            throw new RuntimeException('Gemini AI gagal menyusun uraian kegiatan harian pada batch ini.');
        }

        $aiByDate = [];
        foreach ($rawEntries as $pos => $item) {
            $fallbackDate = isset($targetIndices[$pos]) ? ($entries[$targetIndices[$pos]]['date'] ?? '') : '';
            $keyDate = (string) ($item['date'] ?? $fallbackDate);
            if ($keyDate !== '') {
                $aiByDate[$keyDate] = $item;
            }
        }

        $filled = 0;
        foreach ($targetIndices as $pos => $idx) {
            $date = (string) ($entries[$idx]['date'] ?? '');
            $aiItem = $aiByDate[$date] ?? ($rawEntries[$pos] ?? null);
            $forcedRhk = $assignedRhkMap[$idx] ?? ($rhkItems[0]['rhk_title'] ?? 'Pelaksanaan Tugas Jabatan');

            if (is_array($aiItem) && trim((string) ($aiItem['narrative'] ?? '')) !== '') {
                $entries[$idx]['rhk_reference'] = $forcedRhk;
                $entries[$idx]['narrative'] = trim((string) $aiItem['narrative']);
                $entries[$idx]['output_doc'] = trim((string) ($aiItem['output_doc'] ?? 'Log & Dokumentasi Teknis Harian'));
                $filled++;
            }
        }

        return ['entries' => $entries, 'filled_count' => $filled];
    }

    private function assignBalancedRandomRhks(
        array $targetIndices,
        array $entries,
        array $rhkItems,
        bool $preserveExistingRhk
    ): array {
        $allTitles = array_values(array_filter(array_map(
            fn (array $r): string => trim((string) ($r['rhk_title'] ?? '')),
            $rhkItems
        )));

        $regularTitles = array_values(array_filter($allTitles, function (string $title): bool {
            $lower = mb_strtolower($title);

            return ! str_contains($lower, 'tugas kedinasan') && ! str_contains($lower, 'direktif');
        }));

        if (empty($regularTitles)) {
            $regularTitles = $allTitles ?: ['Pelaksanaan Tugas Teknis Jabatan'];
        }

        $pool = [];
        $assigned = [];

        foreach ($targetIndices as $idx) {
            $existing = trim((string) ($entries[$idx]['rhk_reference'] ?? ''));
            if ($preserveExistingRhk && $existing !== '') {
                $assigned[$idx] = $existing;
                continue;
            }

            if (empty($pool)) {
                $pool = $regularTitles;
                shuffle($pool);
            }

            $assigned[$idx] = array_pop($pool);
        }

        return $assigned;
    }
    public function regenerateSingleDayNarrative(
        string $periodLabel,
        string $jabatan,
        array $entry,
        array $rhkItems
    ): array {
        $currentRhk = trim((string) ($entry['rhk_reference'] ?? ''));
        $candidates = array_values(array_filter(array_map(
            fn (array $r): string => trim((string) ($r['rhk_title'] ?? '')),
            $rhkItems
        ), fn (string $t): bool => $t !== '' && ! str_contains(mb_strtolower($t), 'tugas kedinasan') && ! str_contains(mb_strtolower($t), 'direktif')));

        if (count($candidates) > 1 && $currentRhk !== '') {
            $others = array_values(array_filter($candidates, fn (string $t): bool => $t !== $currentRhk));
            if (! empty($others)) {
                $entry['rhk_reference'] = $others[array_rand($others)];
            }
        } else {
            $entry['rhk_reference'] = '';
        }

        $temp = [$entry];
        $temp[0]['narrative'] = '';
        $result = $this->fillNextBatchNarratives($periodLabel, $jabatan, $temp, $rhkItems, 1, preserveExistingRhk: true);

        return $result['entries'][0] ?? $entry;
    }

    public function deepenSingleDayNarrative(
        string $periodLabel,
        string $jabatan,
        array $entry,
        array $rhkItems,
        string $customInstruction = ''
    ): array {
        $dayLabel = (string) ($entry['day_label'] ?? $entry['date'] ?? '');
        $rhkRef = trim((string) ($entry['rhk_reference'] ?? ''));
        $existingNarrative = trim((string) ($entry['narrative'] ?? ''));
        $existingOutput = trim((string) ($entry['output_doc'] ?? ''));

        $existingParagraphs = array_values(array_filter(
            preg_split("/\r\n\r\n|\n\n/", $existingNarrative) ?: [],
            fn (string $p): bool => trim($p) !== ''
        ));
        $nextParagraphNumber = count($existingParagraphs) + 1;

        $matchedDetails = '';
        foreach ($rhkItems as $r) {
            if (trim((string) ($r['rhk_title'] ?? '')) === $rhkRef) {
                $matchedDetails = trim((string) ($r['work_details'] ?? ''));
                break;
            }
        }

        $directiveBlock = trim($customInstruction) !== ''
            ? "\nTOPIK / ARAHAN KHUSUS PEGAWAI UNTUK PARAGRAF TAMBAHAN INI:\n\"{$customInstruction}\"\n"
            : '';

        $prompt = <<<PROMPT
Anda adalah praktisi Cloud & Network Engineer ASN.
Pegawai sudah menulis catatan pekerjaan berikut dan ingin menambahkan 1 paragraf lanjutan agar bahasannya lebih lengkap:
- Periode: {$periodLabel}
- Tanggal / Hari: {$dayLabel}
- RHK Acuan: {$rhkRef}
- Konteks Teknis RHK: {$matchedDetails}
- Paragraf yang SUDAH ADA sebelumnya (JANGAN diubah dan JANGAN diulang):
"{$existingNarrative}"
{$directiveBlock}
TUGAS ANDA:
Tulis **HANYA 1 PARAGRAF TAMBAHAN BARU (Paragraf ke-{$nextParagraphNumber})** berisi 3 hingga 4 kalimat yang lugas, mengalir, dan natural seperti tulisan manusia biasa.

ATURAN WAJIB:
1. Kembalikan HANYA teks paragraf baru pada field `new_paragraph` (JANGAN menyalin ulang paragraf sebelumnya).
2. Awali langsung dengan kata kerja sehari-hari (contoh: 'Lanjut mengecek...', 'Menarik data...', 'Menguji ulang...', 'Menyesuaikan parameter...').
3. **BLACKLIST KATA AI**: DILARANG KERAS memakai kata 'komprehensif', 'secara dini', 'optimal', 'signifikan', 'kontinuitas', 'berkesinambungan', 'guna memastikan', 'untuk menjamin', 'pada siang/sore hari', atau kata ganti 'saya'.
4. Cantumkan tools yang dipakai, angka pengecekan vs batas amannya (threshold), serta tindakan korektif/pencegahan di lapangan.
5. DILARANG menulis kalimat klise pengunggahan eKinerja BKN.
PROMPT;

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => 'Anda adalah praktisi Cloud & Network Engineer ASN. Tulis tepat 1 paragraf lanjutan teknis (3-4 kalimat lugas dan natural seperti tulisan manusia), menyambung logis dengan paragraf sebelumnya, penuh angka metrik vs batas aman, tanpa kata ganti saya, dan bebas kata-kata klise AI.']],
            ],
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.45,
                'maxOutputTokens' => 1024,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'new_paragraph' => ['type' => 'STRING'],
                        'output_doc' => ['type' => 'STRING'],
                    ],
                    'required' => ['new_paragraph', 'output_doc'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true);
        $addedParagraph = trim((string) ($parsed['new_paragraph'] ?? ''));

        if ($addedParagraph === '') {
            throw new RuntimeException('Gemini AI gagal menyusun paragraf pendalaman teknis berikutnya.');
        }

        $entry['narrative'] = $existingNarrative !== ''
            ? $existingNarrative . "\n\n" . $addedParagraph
            : $addedParagraph;

        $newOutput = trim((string) ($parsed['output_doc'] ?? ''));
        if ($newOutput !== '') {
            $entry['output_doc'] = $newOutput;
        } elseif ($existingOutput !== '') {
            $entry['output_doc'] = $existingOutput;
        }

        return $entry;
    }
}
