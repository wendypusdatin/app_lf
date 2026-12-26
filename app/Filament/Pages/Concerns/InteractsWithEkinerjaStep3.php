<?php

namespace App\Filament\Pages\Concerns;

use App\Services\Ekinerja\EkinerjaCalendarService;
use App\Services\Ekinerja\EkinerjaDraftService;
use App\Services\Ekinerja\EkinerjaDutyMergerService;
use App\Services\Ekinerja\EkinerjaScreenshotAiService;
use App\Services\Ekinerja\EkinerjaStepAiService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

trait InteractsWithEkinerjaStep3
{
    /** @var array<int, string> */
    public array $entryDeepenInstructions = [];

    /** @var array<int, string> */
    public array $entryScreenshotThemes = [];

    /** @var array<int, string> */
    public array $entryScreenshotHints = [];

    public function runStep3GenerateNarrative(
        EkinerjaCalendarService $calendar,
        EkinerjaStepAiService $ai
    ): void {
        $this->validate([
            'period_label' => ['required', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'rhkItems.*.rhk_title' => ['required', 'string', 'min:5'],
            'rhkItems.*.work_details' => ['required', 'string', 'min:5'],
        ]);

        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $days = $calendar->getWorkingDays($this->start_date, $this->end_date, $this->holidays_raw, $this->duty_dates_raw);
            $this->workingDaysCount = count($days);
            $this->entryScreenshots = [];
            $this->entryDeepenInstructions = [];
            $this->entryScreenshotThemes = [];
            $this->entryScreenshotHints = [];

            $skeleton = $ai->buildInitialSkeletonEntries($days);
            $batchResult = $ai->fillNextBatchNarratives($this->period_label, $this->jabatan, $skeleton, $this->rhkItems, 7);

            $this->dailyEntries = $batchResult['entries'];
            $this->syncNarrativeOutputs();
            $this->currentStep = 3;
            $this->saveDraft(silent: true);

            $remaining = $this->unfilledEntriesCount;
            $msg = $remaining > 0
                ? "{$batchResult['filled_count']} hari pertama terisi uraian teknis. Masih ada {$remaining} hari — klik 'Generate 7 Hari Berikutnya (AI)'."
                : 'Seluruh uraian harian sudah terisi lengkap.';

            Notification::make()->title('Tahap 3 Siap')->body($msg)->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Menyusun Uraian Harian (Draf Aman Tersimpan)')->body($e->getMessage())->danger()->send();
        }
    }

    public function generateNextBatchNarrative(EkinerjaStepAiService $ai): void
    {
        if (empty($this->dailyEntries)) {
            return;
        }

        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $batchResult = $ai->fillNextBatchNarratives($this->period_label, $this->jabatan, $this->dailyEntries, $this->rhkItems, 7);

            $this->dailyEntries = $batchResult['entries'];
            $this->syncNarrativeOutputs();
            $this->saveDraft(silent: true);

            $remaining = $this->unfilledEntriesCount;
            $msg = $remaining > 0
                ? "+{$batchResult['filled_count']} hari berhasil diisi uraian teknis. Sisa {$remaining} hari belum terisi."
                : 'Seluruh hari kerja dalam bulan ini sudah terisi uraian teknis & berbobot!';

            Notification::make()->title('Batch Uraian Berhasil Digenerate')->body($msg)->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Generate Batch Berikutnya (Draf Aman Tersimpan)')->body($e->getMessage())->danger()->send();
        }
    }
    public function regenerateSingleEntryNarrative(int $index, EkinerjaStepAiService $ai): void
    {
        if (! isset($this->dailyEntries[$index]) || ($this->dailyEntries[$index]['is_duty'] ?? false)) {
            return;
        }

        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $this->dailyEntries[$index] = $ai->regenerateSingleDayNarrative(
                $this->period_label,
                $this->jabatan,
                $this->dailyEntries[$index],
                $this->rhkItems
            );

            $this->syncNarrativeOutputs();
            $this->saveDraft(silent: true);

            Notification::make()->title('Uraian Hari Ini Diperbarui AI')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Generate Ulang Uraian')->body($e->getMessage())->danger()->send();
        }
    }

    public function deepenSingleEntryNarrative(int $index, EkinerjaStepAiService $ai): void
    {
        if (! isset($this->dailyEntries[$index]) || ($this->dailyEntries[$index]['is_duty'] ?? false)) {
            return;
        }

        $currentNarrative = trim((string) ($this->dailyEntries[$index]['narrative'] ?? ''));
        if ($currentNarrative === '') {
            Notification::make()
                ->title('Uraian Awal Masih Kosong')
                ->body('Klik "Generate Uraian (AI)" terlebih dahulu sebelum memperdalam bahasan.')
                ->warning()
                ->send();

            return;
        }

        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $instruction = trim((string) ($this->entryDeepenInstructions[$index] ?? ''));

            $this->dailyEntries[$index] = $ai->deepenSingleDayNarrative(
                $this->period_label,
                $this->jabatan,
                $this->dailyEntries[$index],
                $this->rhkItems,
                $instruction
            );

            $this->entryDeepenInstructions[$index] = '';
            $this->syncNarrativeOutputs();
            $this->saveDraft(silent: true);

            Notification::make()
                ->title('+1 Paragraf Teknis Lanjutan Ditambahkan')
                ->body('Bahasan telah diperdalam tanpa mengubah paragraf sebelumnya.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Memperdalam Uraian')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function applyDynamicDutyRange(EkinerjaDutyMergerService $merger): void
    {
        try {
            $this->dailyEntries = $merger->mergeDutyRange(
                $this->dailyEntries,
                $this->start_date,
                $this->end_date,
                $this->newDutyRange,
                $this->newDutyActivity
            );

            $this->workingDaysCount = count($this->dailyEntries);
            $this->newDutyRange = '';
            $this->newDutyActivity = '';

            $this->syncNarrativeOutputs();
            $this->saveDraft(silent: true);

            Notification::make()->title('Tugas Kedinasan Berhasil Digabungkan')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Menggabungkan Tugas Kedinasan')->body($e->getMessage())->danger()->send();
        }
    }
    public function generateEntryScreenshotAi(
        int $index,
        EkinerjaScreenshotAiService $screenshotAi
    ): void {
        if (! isset($this->dailyEntries[$index]) || (bool) ($this->dailyEntries[$index]['is_duty'] ?? false)) {
            return;
        }

        $narrative = trim((string) ($this->dailyEntries[$index]['narrative'] ?? ''));
        if ($narrative === '') {
            Notification::make()->title('Isi atau Generate Uraian Pekerjaan Terlebih Dahulu')->warning()->send();
            return;
        }

        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $existingShots = $this->normalizeEntryShotsArray($index);
            $startingNumber = count($existingShots) + 1;
            $themeMode = (string) ($this->entryScreenshotThemes[$index] ?? 'auto');
            $toolHint = trim((string) ($this->entryScreenshotHints[$index] ?? ''));
            $existingCaptions = array_values(array_filter(array_map(
                fn (array $s): string => trim((string) ($s['caption'] ?? '')),
                $existingShots
            )));

            $newPack = $screenshotAi->generatePackFromNarrative(
                (string) ($this->dailyEntries[$index]['day_label'] ?? $this->dailyEntries[$index]['date']),
                (string) ($this->dailyEntries[$index]['rhk_reference'] ?? ''),
                $narrative,
                $startingNumber,
                1,
                $themeMode,
                $existingCaptions,
                $toolHint
            );

            $mergedShots = array_values(array_merge($existingShots, $newPack));

            $this->dailyEntries[$index]['screenshots'] = $mergedShots;
            $this->dailyEntries[$index]['screenshot_path'] = $mergedShots[0]['path'] ?? null;
            $this->dailyEntries[$index]['screenshot_caption'] = $mergedShots[0]['caption'] ?? '';
            $this->entryScreenshotHints[$index] = '';

            $this->syncNarrativeOutputs();
            $this->saveDraft(silent: true);

            $totalCount = count($mergedShots);

            Notification::make()
                ->title("+1 Screenshot AI Ditambahkan (Total {$totalCount} Gambar)")
                ->body($toolHint !== '' ? "Tampilan disesuaikan dengan acuan: {$toolHint}." : 'Tools & sudut pandang otomatis berbeda dari bukti yang sudah ada.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Generate Screenshot AI')->body($e->getMessage())->danger()->send();
        }
    }

    public function updatedEntryScreenshots($file, string $key): void
    {
        $index = (int) $key;
        if (! isset($this->dailyEntries[$index]) || ! ($file instanceof TemporaryUploadedFile)) {
            return;
        }

        $this->validate(["entryScreenshots.{$index}" => ['image', 'max:5120']]);
        $storedPath = $file->store('ekinerja-screenshots', 'public');

        $shots = $this->normalizeEntryShotsArray($index);
        $nextNo = count($shots) + 1;
        $shots[] = [
            'path' => $storedPath,
            'caption' => "Gambar {$nextNo}. Dokumentasi Bukti Pekerjaan — " . $this->dailyEntries[$index]['day_label'],
        ];

        $this->dailyEntries[$index]['screenshots'] = $shots;
        $this->dailyEntries[$index]['screenshot_path'] = $shots[0]['path'] ?? null;
        $this->dailyEntries[$index]['screenshot_caption'] = $shots[0]['caption'] ?? '';

        unset($this->entryScreenshots[$index]);
        $this->syncNarrativeOutputs();
        $this->saveDraft(silent: true);

        $totalCount = count($shots);
        Notification::make()->title("+1 Screenshot Manual Ditambahkan (Total {$totalCount} Gambar)")->success()->send();
    }

    public function removeEntryScreenshot(int $index, int $shotIndex = 0, ?EkinerjaDraftService $draftService = null): void
    {
        if (! isset($this->dailyEntries[$index])) {
            return;
        }

        $draftService ??= app(EkinerjaDraftService::class);
        $shots = $this->normalizeEntryShotsArray($index);

        if (isset($shots[$shotIndex])) {
            $draftService->deletePublicFile($shots[$shotIndex]['path'] ?? null);
            unset($shots[$shotIndex]);
            $shots = array_values($shots);
        }

        foreach ($shots as $i => &$shot) {
            $newNo = $i + 1;
            $shot['caption'] = preg_replace('/^Gambar\s+\d+\./i', "Gambar {$newNo}.", (string) ($shot['caption'] ?? '')) ?: "Gambar {$newNo}. Dokumentasi Bukti";
        }
        unset($shot);

        $this->dailyEntries[$index]['screenshots'] = $shots;
        $this->dailyEntries[$index]['screenshot_path'] = $shots[0]['path'] ?? null;
        $this->dailyEntries[$index]['screenshot_caption'] = $shots[0]['caption'] ?? '';

        $this->syncNarrativeOutputs();
        $this->saveDraft(silent: true);

        $totalCount = count($shots);
        Notification::make()->title("Screenshot Dihapus (Sisa {$totalCount} Gambar)")->info()->send();
    }

    /**
     * @return array<int, array{path: string, caption: string}>
     */
    private function normalizeEntryShotsArray(int $index): array
    {
        $entry = $this->dailyEntries[$index] ?? [];
        $valid = [];

        if (! empty($entry['screenshots']) && is_array($entry['screenshots'])) {
            foreach ($entry['screenshots'] as $shot) {
                $path = (string) ($shot['path'] ?? '');
                if ($path !== '' && Storage::disk('public')->exists($path)) {
                    $valid[] = [
                        'path' => $path,
                        'caption' => (string) ($shot['caption'] ?? ''),
                    ];
                }
            }

            return $valid;
        }

        $legacyPath = (string) ($entry['screenshot_path'] ?? '');
        if ($legacyPath !== '' && Storage::disk('public')->exists($legacyPath)) {
            $valid[] = [
                'path' => $legacyPath,
                'caption' => (string) ($entry['screenshot_caption'] ?? ''),
            ];
        }

        return $valid;
    }
}
