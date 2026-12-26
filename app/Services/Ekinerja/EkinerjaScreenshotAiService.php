<?php

namespace App\Services\Ekinerja;

use Illuminate\Support\Str;
use RuntimeException;

class EkinerjaScreenshotAiService
{
    public function __construct(
        private readonly EkinerjaUiBlueprintService $blueprintService,
        private readonly EkinerjaHtmlScreenshotService $htmlScreenshotService
    ) {}

    /**
     * @param  array<int, string>  $existingCaptions
     * @return array<int, array{path: string, caption: string}>
     */
    public function generatePackFromNarrative(
        string $dayLabel,
        string $rhkReference,
        string $narrative,
        int $startingNumber = 1,
        int $count = 1,
        string $themeMode = 'auto',
        array $existingCaptions = [],
        string $toolHint = ''
    ): array {
        @set_time_limit(300);

        $plan = $this->blueprintService->buildOfficialToolHtml(
            $dayLabel,
            $rhkReference,
            $narrative,
            $startingNumber,
            $themeMode,
            $existingCaptions,
            $toolHint
        );

        $htmlCode = trim((string) ($plan['html_code'] ?? ''));
        if ($htmlCode === '') {
            throw new RuntimeException('Gemini AI gagal menyusun antarmuka HTML dari uraian pekerjaan tersebut.');
        }

        $prefix = 'ekinerja-screenshots/ai-' . now()->format('Ymd-His') . '-' . Str::random(5);
        $filename = "{$prefix}-{$startingNumber}.png";

        $this->htmlScreenshotService->captureHtmlToPng($htmlCode, $filename);

        $captionText = trim((string) ($plan['caption'] ?? "Dokumentasi Bukti Pekerjaan — {$dayLabel}"));

        return [[
            'path' => $filename,
            'caption' => "Gambar {$startingNumber}. {$captionText}",
        ]];
    }
}
