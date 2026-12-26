<?php

namespace App\Filament\Pages\Concerns;

use App\Services\Ekinerja\EkinerjaEvidenceAiService;
use App\Services\Ekinerja\EkinerjaExportService;
use App\Services\Gemini\GeminiClientService;
use Filament\Notifications\Notification;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

trait InteractsWithEkinerjaStep4
{
    public function runStep4GenerateEvidence(
        EkinerjaEvidenceAiService $evidenceAi,
        GeminiClientService $client
    ): void {
        if (empty($this->dailyEntries)) {
            Notification::make()
                ->title('Data Uraian Harian Tahap 3 Masih Kosong')
                ->body('Selesaikan penyusunan uraian harian pada Tahap 3 terlebih dahulu.')
                ->warning()
                ->send();
            return;
        }

        $this->syncNarrativeOutputs();
        $this->saveDraft(silent: true);
        @set_time_limit(300);

        try {
            $this->evidenceMarkdown = $evidenceAi->generatePhysicalEvidence(
                $this->period_label,
                $this->jabatan,
                $this->dailyEntries
            );

            $this->evidenceHtml = $client->formatSafeHtml($this->evidenceMarkdown);
            $this->currentStep = 4;
            $this->saveDraft(silent: true, status: 'completed');

            Notification::make()
                ->title('Tahap 4 Selesai: Matriks Bukti Fisik & Rekap RHK Siap')
                ->body('Seluruh dokumen bukti fisik beserta lampiran screenshot siap dipratinjau atau diunduh.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menyusun Bukti Fisik (Draf Aman Tersimpan)')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function openEkinerjaPdfPreview(EkinerjaExportService $exporter): void
    {
        $this->syncNarrativeOutputs();

        if (trim($this->narrativeHtml) === '' && trim($this->evidenceHtml) === '') {
            Notification::make()->title('Dokumen Masih Kosong')->warning()->send();
            return;
        }

        $html = $exporter->buildPrintablePdfHtml(
            $this->period_label,
            $this->jabatan,
            $this->unit_kerja,
            $this->narrativeHtml,
            $this->evidenceHtml
        );

        session()->put('ekinerja_pdf_preview_html', $html);

        $this->dispatch('open-ekinerja-pdf-preview', url: route('ekinerja.pdf-preview'));
    }

    public function exportEkinerjaWordDoc(EkinerjaExportService $exporter): ?StreamedResponse
    {
        $this->syncNarrativeOutputs();

        if (trim($this->narrativeHtml) === '' && trim($this->evidenceHtml) === '') {
            Notification::make()->title('Dokumen Masih Kosong')->warning()->send();
            return null;
        }

        return $exporter->streamWordDocument(
            $this->period_label,
            $this->jabatan,
            $this->unit_kerja,
            $this->narrativeHtml,
            $this->evidenceHtml
        );
    }

    public function exportEkinerjaMarkdown(EkinerjaExportService $exporter): ?StreamedResponse
    {
        $this->syncNarrativeOutputs();

        $combinedMd = trim($this->narrativeMarkdown);
        if (trim($this->evidenceMarkdown) !== '') {
            $combinedMd .= "\n\n---\n\n" . trim($this->evidenceMarkdown);
        }

        if ($combinedMd === '') {
            Notification::make()->title('Dokumen Masih Kosong')->warning()->send();
            return null;
        }

        return $exporter->streamMarkdown($this->period_label, $combinedMd);
    }
}
