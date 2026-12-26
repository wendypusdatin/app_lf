<?php

namespace App\Filament\Pages\Concerns;

use App\Services\Ekinerja\EkinerjaAnnualAiService;
use App\Services\Ekinerja\EkinerjaExportService;
use App\Services\Gemini\GeminiClientService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

trait InteractsWithEkinerjaStep5
{
    public int $annualYear = 2026;
    public string $annualMarkdown = '';
    public string $annualHtml = '';
    public int $annualRealMonthsCount = 0;
    public int $annualProjectedMonthsCount = 0;

    public function goToStep5Annual(
        EkinerjaAnnualAiService $annualAi,
        GeminiClientService $client
    ): void {
        if ($this->start_date !== '') {
            try {
                $this->annualYear = Carbon::parse($this->start_date)->year;
            } catch (Throwable) {
                $this->annualYear = (int) now()->year;
            }
        }

        $this->currentStep = 5;

        if (trim($this->annualMarkdown) === '') {
            $this->runStep5GenerateAnnual($annualAi, $client);
            return;
        }

        $this->saveDraft(silent: true);
    }

    public function runStep5GenerateAnnual(
        EkinerjaAnnualAiService $annualAi,
        GeminiClientService $client
    ): void {
        $year = $this->annualYear > 2000 ? $this->annualYear : (int) now()->year;
        $this->annualYear = $year;

        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $result = $annualAi->buildAnnualReport(
                (int) auth()->id(),
                $year,
                $this->jabatan,
                $this->unit_kerja,
                $this->rhkItems,
                $this->period_label,
                $this->dailyEntries
            );

            $this->annualMarkdown = (string) ($result['markdown'] ?? '');
            $this->annualHtml = $client->formatSafeHtml($this->annualMarkdown);
            $this->annualRealMonthsCount = (int) ($result['real_months_count'] ?? 0);
            $this->annualProjectedMonthsCount = (int) ($result['projected_months_count'] ?? 0);
            $this->currentStep = 5;

            $this->saveDraft(silent: true);

            Notification::make()
                ->title("Laporan Tahunan {$year} (Jan–Des) Siap")
                ->body("Menggabungkan {$this->annualRealMonthsCount} bulan data riil dan {$this->annualProjectedMonthsCount} bulan proyeksi RHK.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menyusun Laporan Tahunan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function openAnnualPdfPreview(EkinerjaExportService $exporter): void
    {
        if (trim($this->annualHtml) === '') {
            Notification::make()->title('Laporan Tahunan Masih Kosong')->warning()->send();
            return;
        }

        $html = $exporter->buildPrintablePdfHtml(
            "Tahun {$this->annualYear} (Januari – Desember)",
            $this->jabatan,
            $this->unit_kerja,
            $this->annualHtml,
            ''
        );

        session()->put('ekinerja_pdf_preview_html', $html);

        $this->dispatch('open-ekinerja-pdf-preview', url: route('ekinerja.pdf-preview'));
    }

    public function exportAnnualWordDoc(EkinerjaExportService $exporter): ?StreamedResponse
    {
        if (trim($this->annualHtml) === '') {
            Notification::make()->title('Laporan Tahunan Masih Kosong')->warning()->send();
            return null;
        }

        return $exporter->streamWordDocument(
            "Tahun_{$this->annualYear}_Jan_Des",
            $this->jabatan,
            $this->unit_kerja,
            $this->annualHtml,
            ''
        );
    }
}
