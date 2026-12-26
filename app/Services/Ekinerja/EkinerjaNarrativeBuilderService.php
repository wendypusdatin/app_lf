<?php

namespace App\Services\Ekinerja;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class EkinerjaNarrativeBuilderService
{
    /**
     * Merakit array dailyEntries (termasuk blok gabungan tugas kedinasan & multi-screenshot)
     * menjadi string Markdown dan HTML yang siap dirender di pratinjau PDF maupun ekspor Word.
     *
     * @param  array<int, array<string, mixed>>  $dailyEntries
     * @return array{markdown: string, html: string}
     */
    public function build(array $dailyEntries): array
    {
        $mdParts = [];
        $htmlParts = [];

        foreach ($dailyEntries as $idx => $entry) {
            $no = $idx + 1;
            $dayLabel = (string) ($entry['day_label'] ?? $entry['date'] ?? '');
            $isDuty = (bool) ($entry['is_duty'] ?? false);
            $rhkRef = trim((string) ($entry['rhk_reference'] ?? ''));

            $rangeShort = trim((string) ($entry['range_short'] ?? ''));
            if ($rangeShort === '' && ! empty($entry['date'])) {
                try {
                    $rangeShort = (string) Carbon::parse((string) $entry['date'])->day;
                } catch (\Throwable) {
                    $rangeShort = '';
                }
            }

            $narrative = trim((string) ($entry['narrative'] ?? ''));
            if ($isDuty && $narrative === '') {
                $narrative = EkinerjaStepAiService::DUTY_NARRATIVE_TEXT;
            }

            $outputDoc = $isDuty
                ? EkinerjaStepAiService::DUTY_OUTPUT_TEXT
                : trim((string) ($entry['output_doc'] ?? ''));

            $screenshots = $this->normalizeEntryScreenshots($entry, $dayLabel);

            $mdParts[] = $this->buildMarkdownItem(
                $no,
                $dayLabel,
                $rangeShort,
                $isDuty,
                $rhkRef,
                $narrative,
                $outputDoc,
                $screenshots
            );

            $htmlParts[] = $this->buildHtmlItem(
                $no,
                $dayLabel,
                $rangeShort,
                $isDuty,
                $rhkRef,
                $narrative,
                $outputDoc,
                $screenshots
            );
        }

        return [
            'markdown' => implode("\n---\n\n", $mdParts),
            'html' => implode("\n", $htmlParts),
        ];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<int, array{path: string, caption: string}>
     */
    private function normalizeEntryScreenshots(array $entry, string $dayLabel): array
    {
        $list = [];

        if (! empty($entry['screenshots']) && is_array($entry['screenshots'])) {
            foreach ($entry['screenshots'] as $i => $shot) {
                $path = (string) ($shot['path'] ?? '');
                if ($path !== '' && Storage::disk('public')->exists($path)) {
                    $cap = trim((string) ($shot['caption'] ?? ''));
                    $list[] = [
                        'path' => $path,
                        'caption' => $cap !== '' ? $cap : 'Gambar ' . ($i + 1) . ". Dokumentasi Bukti Pekerjaan - {$dayLabel}",
                    ];
                }
            }

            return $list;
        }

        $legacyPath = (string) ($entry['screenshot_path'] ?? '');
        if ($legacyPath !== '' && Storage::disk('public')->exists($legacyPath)) {
            $legacyCap = trim((string) ($entry['screenshot_caption'] ?? ''));
            $list[] = [
                'path' => $legacyPath,
                'caption' => $legacyCap !== '' ? $legacyCap : "Dokumentasi Bukti Pekerjaan - {$dayLabel}",
            ];
        }

        return $list;
    }

    /**
     * @param  array<int, array{path: string, caption: string}>  $screenshots
     */
    private function buildMarkdownItem(
        int $no,
        string $dayLabel,
        string $rangeShort,
        bool $isDuty,
        string $rhkRef,
        string $narrative,
        string $outputDoc,
        array $screenshots
    ): string {
        if ($isDuty) {
            $prefix = $rangeShort !== '' ? "{$rangeShort} " : '';
            $md = "### {$no}. {$prefix}{$narrative}\n";
            $md .= "{$outputDoc}\n";

            return $md;
        }

        $md = "### {$no}. {$dayLabel}\n";
        if ($rhkRef !== '') {
            $md .= "**RHK Acuan:** {$rhkRef}\n\n";
        }

        $md .= "{$narrative}\n\n";
        $md .= "**Output / Bukti Dukung:** {$outputDoc}\n";

        foreach ($screenshots as $shot) {
            $publicUrl = Storage::disk('public')->url($shot['path']);
            $md .= "\n![{$shot['caption']}]({$publicUrl})\n*{$shot['caption']}*\n";
        }

        return $md;
    }

    /**
     * @param  array<int, array{path: string, caption: string}>  $screenshots
     */
    private function buildHtmlItem(
        int $no,
        string $dayLabel,
        string $rangeShort,
        bool $isDuty,
        string $rhkRef,
        string $narrative,
        string $outputDoc,
        array $screenshots
    ): string {
        if ($isDuty) {
            $prefix = $rangeShort !== '' ? e($rangeShort) . ' ' : '';
            $safeNarrative = e($narrative);
            $safeOutput = e($outputDoc);

            $html = '<div style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #cbd5e1;">';
            $html .= "<h3 style=\"margin:0 0 4px 0;font-size:11.5pt;color:#0f172a;\">{$no}. {$prefix}{$safeNarrative}</h3>";
            $html .= "<p style=\"margin:0 0 0 22px;font-size:10.5pt;color:#1e293b;\">{$safeOutput}</p>";
            $html .= '</div>';

            return $html;
        }

        $safeLabel = e($dayLabel);
        $safeRhk = e($rhkRef);
        $safeNarrative = nl2br(e($narrative));
        $safeOutput = e($outputDoc);

        $html = '<div style="margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid #cbd5e1;">';
        $html .= "<h3 style=\"margin:0 0 6px 0;font-size:11.5pt;color:#0f172a;\">{$no}. {$safeLabel}</h3>";

        if ($safeRhk !== '') {
            $html .= "<p style=\"margin:0 0 6px 0;font-size:10pt;color:#475569;\"><strong>RHK Acuan:</strong> {$safeRhk}</p>";
        }

        $html .= "<p style=\"margin:0 0 8px 0;text-align:justify;\">{$safeNarrative}</p>";
        $html .= "<p style=\"margin:0 0 8px 0;\"><strong>Output / Bukti Dukung:</strong> {$safeOutput}</p>";

        foreach ($screenshots as $shot) {
            $imgUrl = e(Storage::disk('public')->url($shot['path']));
            $storageAttr = e($shot['path']);
            $safeCaption = e($shot['caption']);

            $html .= '<div style="margin-top:10px;padding:8px;border:1px solid #cbd5e1;background:#f8fafc;text-align:center;">';
            $html .= "<img src=\"{$imgUrl}\" data-storage-path=\"{$storageAttr}\" alt=\"{$safeCaption}\" style=\"max-width:520px;width:100%;height:auto;border:1px solid #94a3b8;\">";
            $html .= "<div style=\"margin-top:4px;font-size:9.5pt;font-style:italic;color:#334155;\">{$safeCaption}</div>";
            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }
}
