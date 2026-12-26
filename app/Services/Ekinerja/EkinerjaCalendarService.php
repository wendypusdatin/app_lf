<?php

namespace App\Services\Ekinerja;

use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use RuntimeException;

class EkinerjaCalendarService
{
    /**
     * @return array<int, array{date: string, label: string, is_duty: bool}>
     */
    public function getWorkingDays(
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
            throw new RuntimeException('Rentang maksimal 62 hari per dokumen.');
        }

        $holidays = $this->parseDateList($holidaysRaw, $start, $end);
        $duties = $this->parseDateList($dutyDatesRaw, $start, $end);

        $daysId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $result = [];

        foreach (CarbonPeriod::create($start, $end) as $date) {
            $dateStr = $date->toDateString();
            $isDuty = in_array($dateStr, $duties, true);

            if (in_array($dateStr, $holidays, true) && ! $isDuty) {
                continue;
            }

            if (($date->isSaturday() || $date->isSunday()) && ! $isDuty) {
                continue;
            }

            $dayName = $daysId[$date->dayOfWeek] ?? '';
            $result[] = [
                'date' => $dateStr,
                'label' => "{$dayName}, " . $date->translatedFormat('d F Y'),
                'is_duty' => $isDuty,
            ];
        }

        if (empty($result)) {
            throw new RuntimeException('Tidak ada hari kerja efektif pada rentang tanggal tersebut.');
        }

        return $result;
    }

    /**
     * Mendukung input ringkas (contoh: "6, 7, 8" atau "6-9, 16-19" atau "6 s/d 10")
     * maupun format lengkap (contoh: "2026-12-10, 2026-12-11" atau "2026-12-10 s/d 2026-12-12").
     *
     * @return array<int, string>
     */
    private function parseDateList(string $raw, Carbon $start, Carbon $end): array
    {
        $dates = [];
        $periodDates = iterator_to_array(CarbonPeriod::create($start, $end));

        foreach (preg_split('/[,;\n]+/', trim($raw)) ?: [] as $seg) {
            $seg = trim($seg);
            if ($seg === '') {
                continue;
            }

            // 1. Rentang angka tanggal saja: misal "6-9", "16 - 19", "6 s/d 10"
            if (preg_match('/^(\d{1,2})\s*(?:s\/d|sd|to|-)\s*(\d{1,2})$/i', $seg, $m)) {
                $fromDay = (int) $m[1];
                $toDay = (int) $m[2];
                $minDay = min($fromDay, $toDay);
                $maxDay = max($fromDay, $toDay);

                foreach ($periodDates as $d) {
                    if ($d->day >= $minDay && $d->day <= $maxDay) {
                        $dates[] = $d->toDateString();
                    }
                }
                continue;
            }

            // 2. Angka tanggal tunggal saja: misal "6", "10", "25"
            if (preg_match('/^(\d{1,2})$/', $seg, $m)) {
                $targetDay = (int) $m[1];
                foreach ($periodDates as $d) {
                    if ($d->day === $targetDay) {
                        $dates[] = $d->toDateString();
                    }
                }
                continue;
            }

            // 3. Rentang tanggal lengkap: misal "2026-12-10 s/d 2026-12-12"
            if (preg_match('/(\d{4}-\d{2}-\d{2})\s*(?:s\/d|sd|to|-)\s*(\d{4}-\d{2}-\d{2})/i', $seg, $m)) {
                try {
                    foreach (CarbonPeriod::create(Carbon::parse($m[1]), Carbon::parse($m[2])) as $d) {
                        $dates[] = $d->toDateString();
                    }
                } catch (\Throwable) {
                }
                continue;
            }

            // 4. Tanggal lengkap tunggal: misal "2026-12-10"
            try {
                $dates[] = Carbon::parse($seg)->toDateString();
            } catch (\Throwable) {
            }
        }

        return array_values(array_unique($dates));
    }
}
