<?php

namespace App\Services\Ekinerja;

use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use RuntimeException;

class EkinerjaDutyMergerService
{
    /**
     * Mendukung input multi-baris (Enter per kegiatan) maupun banyak rentang sekaligus:
     * 1) Per baris dengan titik dua:
     *    6-9: Melaksanakan Kegiatan Rekonsiliasi...
     *    16-19: Melaksanakan Kegiatan Monev di Kab. Pasuruan, Jawa Timur
     * 2) Angka tanggal saja (6-9, 10-12, 16-19) dengan uraian cadangan pada $defaultActivityDescription
     *
     * @param  array<int, array<string, mixed>>  $existingEntries
     * @return array<int, array<string, mixed>>
     */
    public function mergeDutyRange(
        array $existingEntries,
        string $startDate,
        string $endDate,
        string $dutyRangeRaw,
        string $defaultActivityDescription = ''
    ): array {
        $rawClean = trim($dutyRangeRaw);
        $defaultActivity = trim($defaultActivityDescription);

        if ($rawClean === '') {
            throw new RuntimeException('Masukkan rentang tanggal tugas kedinasan terlebih dahulu.');
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $periodDates = iterator_to_array(CarbonPeriod::create($start, $end));

        $segments = $this->splitIntoSegments($rawClean);
        if (empty($segments)) {
            throw new RuntimeException('Format rentang tanggal tidak valid.');
        }

        $allDatesToRemove = [];
        $newDutyBlocks = [];

        foreach ($segments as $seg) {
            $dateExpr = $seg;
            $activityText = $defaultActivity;

            if (str_contains($seg, ':')) {
                [$left, $right] = explode(':', $seg, 2);
                $dateExpr = trim($left);
                $specificText = trim($right);
                if ($specificText !== '') {
                    $activityText = $specificText;
                }
            }

            if ($activityText === '') {
                throw new RuntimeException("Uraian kegiatan untuk tanggal '{$dateExpr}' belum diisi (tambahkan ': Uraian Kegiatan' setelah tanggal atau isi kotak kanan).");
            }

            $matched = $this->resolveDatesFromExpression($dateExpr, $periodDates);
            if (empty($matched)) {
                throw new RuntimeException("Rentang tanggal '{$dateExpr}' tidak ditemukan di dalam periode laporan.");
            }

            $first = $matched[0];
            $last = $matched[count($matched) - 1];

            foreach ($matched as $d) {
                $allDatesToRemove[] = $d->toDateString();
            }

            $isSingle = $first->isSameDay($last);
            $rangeShort = $isSingle ? (string) $first->day : "{$first->day} s/d {$last->day}";
            $fullLabel = $isSingle
                ? 'Tanggal ' . $first->translatedFormat('d F Y')
                : "Tanggal {$first->day} s/d " . $last->translatedFormat('d F Y');

            $newDutyBlocks[] = [
                'date' => $first->toDateString(),
                'day_label' => $fullLabel,
                'range_short' => $rangeShort,
                'is_duty' => true,
                'rhk_reference' => 'Pelaksanaan Tugas Kedinasan / Direktif Pimpinan',
                'narrative' => $activityText,
                'output_doc' => EkinerjaStepAiService::DUTY_OUTPUT_TEXT,
                'screenshot_path' => null,
                'screenshot_caption' => '',
            ];
        }

        $filtered = [];
        foreach ($existingEntries as $entry) {
            $entryDate = (string) ($entry['date'] ?? '');
            if (in_array($entryDate, $allDatesToRemove, true)) {
                continue;
            }
            $filtered[] = $entry;
        }

        foreach ($newDutyBlocks as $block) {
            $filtered[] = $block;
        }

        usort($filtered, fn (array $a, array $b): int => strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? '')));

        return array_values($filtered);
    }

    /**
     * Memecah berdasarkan baris baru (\n) atau titik koma (;).
     * Jika dalam 1 baris tidak ada titik dua (:), koma juga diizinkan (misal: "6-9, 10-12, 16-19").
     *
     * @return array<int, string>
     */
    private function splitIntoSegments(string $raw): array
    {
        $lines = preg_split('/[\r\n;]+/', $raw) ?: [];
        $segments = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (str_contains($line, ':')) {
                $segments[] = $line;
                continue;
            }

            foreach (explode(',', $line) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $segments[] = $part;
                }
            }
        }

        return $segments;
    }

    /**
     * @param  array<int, Carbon>  $periodDates
     * @return array<int, Carbon>
     */
    private function resolveDatesFromExpression(string $expr, array $periodDates): array
    {
        $matched = [];

        if (preg_match('/^(\d{1,2})\s*(?:s\/d|sd|to|-)\s*(\d{1,2})$/i', $expr, $m)) {
            $minDay = min((int) $m[1], (int) $m[2]);
            $maxDay = max((int) $m[1], (int) $m[2]);
            foreach ($periodDates as $d) {
                if ($d->day >= $minDay && $d->day <= $maxDay) {
                    $matched[] = $d->copy();
                }
            }

            return $matched;
        }

        if (preg_match('/^(\d{1,2})$/', $expr, $m)) {
            $targetDay = (int) $m[1];
            foreach ($periodDates as $d) {
                if ($d->day === $targetDay) {
                    $matched[] = $d->copy();
                }
            }

            return $matched;
        }

        if (preg_match('/(\d{4}-\d{2}-\d{2})\s*(?:s\/d|sd|to|-)\s*(\d{4}-\d{2}-\d{2})/i', $expr, $m)) {
            try {
                foreach (CarbonPeriod::create(Carbon::parse($m[1]), Carbon::parse($m[2])) as $d) {
                    $matched[] = $d->copy();
                }
            } catch (\Throwable) {
            }

            return $matched;
        }

        try {
            $matched[] = Carbon::parse($expr)->startOfDay();
        } catch (\Throwable) {
        }

        return $matched;
    }
}
