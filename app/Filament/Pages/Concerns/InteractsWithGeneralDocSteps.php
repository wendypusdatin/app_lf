<?php

namespace App\Filament\Pages\Concerns;

use App\Services\Ekinerja\DocumentTextExtractorService;
use App\Services\Gemini\GeminiClientService;
use App\Services\General\GeneralDocumentExportService;
use App\Services\General\GeneralDraftAnalyzerService;
use App\Services\General\GeneralDraftService;
use App\Services\General\GeneralFinalDocumentService;
use App\Services\General\GeneralSampleDocumentService;
use App\Services\General\ImageDocumentExtractorService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

trait InteractsWithGeneralDocSteps
{
    public function updatedUploadedFile(
        DocumentTextExtractorService $docExtractor,
        ImageDocumentExtractorService $imageExtractor
    ): void {
        if (! ($this->uploadedFile instanceof TemporaryUploadedFile)) {
            return;
        }

        $this->validate([
            'uploadedFile' => ['file', 'mimes:pdf,docx,doc,xlsx,csv,txt,md,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        try {
            $this->sampleImagePath = null;
            $ext = strtolower($this->uploadedFile->getClientOriginalExtension());
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);

            if ($isImage) {
                $storedImage = $this->uploadedFile->store('general-uploads', 'public');
                $this->sampleImagePath = $storedImage;
                $extracted = trim($imageExtractor->extractFromPath(
                    Storage::disk('public')->path($storedImage),
                    $this->uploadedFile->getMimeType() ?: 'image/png'
                ));
            } else {
                $extracted = trim($docExtractor->extractFromUploadedFile($this->uploadedFile));
            }

            if ($extracted === '') {
                Notification::make()
                    ->title('File Terbaca Kosong')
                    ->body('File tidak mengandung teks. Unggah sebagai JPG/PNG untuk dibaca dengan Gemini Vision.')
                    ->warning()
                    ->send();
                return;
            }

            $this->inputText = $extracted;
            if (trim($this->documentTitle) === '') {
                $origName = pathinfo($this->uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
                $this->documentTitle = str_replace(['_', '-'], ' ', ucfirst($origName));
            }

            $this->saveDraft(silent: true);

            $sourceLabel = $isImage ? 'Pembacaan Gambar (Gemini Vision)' : 'Ekstraksi File';

            Notification::make()
                ->title("{$sourceLabel} Berhasil (" . number_format(mb_strlen($extracted)) . ' karakter)')
                ->body('Hasil pembacaan sudah tampil di kotak pratinjau bawah. Silakan periksa lalu lanjut ke Tahap 2.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Membaca File')->body($e->getMessage())->danger()->send();
        }
    }

    public function applySample(GeneralSampleDocumentService $samples, string $type): void
    {
        $sample = $samples->getSample($type);
        $this->uploadedFile = null;
        $this->sampleImagePath = null;
        $this->currentStep = 1;
        $this->documentTitle = $sample['title'];
        $this->userFocus = $sample['focus'];
        $this->inputText = $sample['text'];
        $this->saveDraft(silent: true);

        Notification::make()
            ->title('Contoh Dokumen Berhasil Dimuat & Disimpan')
            ->body('Klik tombol "Lanjut Tahap 2: Analisa Substansi & Susun Kerangka" di bawah.')
            ->info()
            ->send();
    }

    public function applyStatisticalImageSample(
        GeneralSampleDocumentService $samples,
        ImageDocumentExtractorService $imageExtractor
    ): void {
        try {
            $sample = $samples->generateStatisticalSampleImage();
            $fullPath = Storage::disk('public')->path($sample['storage_path']);
            $extracted = $imageExtractor->extractFromPath($fullPath, 'image/png');

            $this->uploadedFile = null;
            $this->sampleImagePath = $sample['storage_path'];
            $this->currentStep = 1;
            $this->documentTitle = $sample['title'];
            $this->userFocus = $sample['focus'];
            $this->inputText = $extracted;
            $this->saveDraft(silent: true);

            Notification::make()
                ->title('Contoh Gambar Berhasil Dibaca Gemini Vision!')
                ->body('Pratinjau gambar & hasil pembacaannya sudah tampil di Tahap 1. Klik "Lanjut Tahap 2".')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Memuat Contoh Gambar')->body($e->getMessage())->danger()->send();
        }
    }
    public function saveDraft(bool $silent = false, string $status = 'draft'): void
    {
        $userId = (int) auth()->id();
        if ($userId <= 0) {
            return;
        }

        $this->draftReportId = app(GeneralDraftService::class)->persistDraft($userId, $this->draftReportId, [
            'current_step' => $this->currentStep,
            'document_title' => $this->documentTitle,
            'sample_image_path' => $this->sampleImagePath,
            'input_text' => $this->inputText,
            'user_focus' => $this->userFocus,
            'domain_classification' => $this->domainClassification,
            'executive_analysis_markdown' => $this->executiveAnalysisMarkdown,
            'recommendations_sop_markdown' => $this->recommendationsSopMarkdown,
            'user_additional_notes' => $this->userAdditionalNotes,
            'is_document_complete' => $this->isDocumentComplete,
            'document_completion_note' => $this->documentCompletionNote,
            'final_document_markdown' => $this->finalDocumentMarkdown,
            'final_chart_data' => $this->finalChartData,
        ], $status);

        if (! $silent) {
            Notification::make()
                ->title("Draf Tahap {$this->currentStep} Tersimpan")
                ->body('Data aman tersimpan di database PostgreSQL.')
                ->success()
                ->send();
        }
    }

    public function startNewDraft(): void
    {
        $this->resetFormState();
        Notification::make()->title('Lembar Analisis Baru Siap')->info()->send();
    }

    public function goToStep(int $step): void
    {
        if (! $this->canNavigateToStep($step, 4)) {
            return;
        }

        $this->currentStep = max(1, min(4, $step));
        $this->saveDraft(silent: true);
    }

    public function updatedRecommendationsSopMarkdown(): void
    {
        $this->recommendationsSopHtml = app(GeminiClientService::class)->formatSafeHtml($this->recommendationsSopMarkdown);
    }

    public function runStep2Analyze(
        DocumentTextExtractorService $docExtractor,
        ImageDocumentExtractorService $imageExtractor,
        GeneralDraftAnalyzerService $draftAnalyzer,
        GeminiClientService $client
    ): void {
        $this->validate([
            'documentTitle' => ['nullable', 'string', 'max:180'],
            'uploadedFile' => ['nullable', 'file', 'mimes:pdf,docx,doc,xlsx,csv,txt,md,jpg,jpeg,png,webp', 'max:10240'],
            'inputText' => ['nullable', 'string', 'max:35000'],
            'userFocus' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->uploadedFile === null && trim($this->inputText) === '') {
            Notification::make()->title('Masukkan Dokumen, Gambar, Excel, atau Teks Terlebih Dahulu')->warning()->send();
            return;
        }

        $this->saveDraft(silent: true);

        try {
            if ($this->uploadedFile !== null && trim($this->inputText) === '') {
                $ext = strtolower($this->uploadedFile->getClientOriginalExtension());
                $this->inputText = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
                    ? $imageExtractor->extractFromImage($this->uploadedFile)
                    : $docExtractor->extractFromUploadedFile($this->uploadedFile);
            }

            $result = $draftAnalyzer->analyzeAndDraftSop($this->inputText, $this->userFocus);

            if (trim($this->documentTitle) === '' && ! empty($result['suggested_title'])) {
                $this->documentTitle = $result['suggested_title'];
            }

            $this->domainClassification = $result['domain_classification'];
            $this->executiveAnalysisMarkdown = $result['executive_analysis_markdown'];
            $this->executiveAnalysisHtml = $client->formatSafeHtml($this->executiveAnalysisMarkdown);
            $this->recommendationsSopMarkdown = $result['recommendations_sop_markdown'];
            $this->recommendationsSopHtml = $client->formatSafeHtml($this->recommendationsSopMarkdown);
            $this->finalChartData = $result['chart'];
            $this->currentStep = 2;
            $this->saveDraft(silent: true);

            Notification::make()->title('Tahap 2 Selesai: Analisis & Draf Tersimpan')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Menganalisis Dokumen (Draf Aman Tersimpan)')->body($e->getMessage())->danger()->send();
        }
    }
    public function runStep4GenerateFinal(
        GeneralFinalDocumentService $finalBuilder,
        GeminiClientService $client
    ): void {
        if (trim($this->recommendationsSopMarkdown) === '') {
            Notification::make()->title('Draf Kajian & Rancangan Masih Kosong')->warning()->send();
            return;
        }

        $this->saveDraft(silent: true);

        try {
            $res = $finalBuilder->buildFinalDocument(
                $this->documentTitle ?: 'Laporan Analisis Dokumen',
                $this->inputText,
                $this->recommendationsSopMarkdown,
                $this->userAdditionalNotes
            );
            $this->finalDocumentMarkdown = $res['markdown'];
            $this->finalDocumentHtml = $client->formatSafeHtml($this->finalDocumentMarkdown);
            $this->isDocumentComplete = $res['is_complete'];
            $this->documentCompletionNote = $res['status_note'];
            $this->continuationFocus = '';
            $this->sectionDeepenNotes = [];
            $this->currentStep = 4;
            $this->saveDraft(silent: true, status: $this->isDocumentComplete ? 'completed' : 'draft');

            Notification::make()
                ->title($this->isDocumentComplete ? 'Dokumen Final Tuntas & Lengkap' : 'Tahap 4 Tersusun — Tersedia Bahasan Lanjutan')
                ->body($this->documentCompletionNote)
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Menyusun Dokumen Final (Draf Aman Tersimpan)')->body($e->getMessage())->danger()->send();
        }
    }

    public function deepenSpecificSectionAt(
        int $sectionIndex,
        GeneralFinalDocumentService $finalBuilder,
        GeminiClientService $client
    ): void {
        if (trim($this->finalDocumentMarkdown) === '') {
            return;
        }

        $this->saveDraft(silent: true);

        try {
            $note = (string) ($this->sectionDeepenNotes[$sectionIndex] ?? '');
            $updatedMarkdown = $finalBuilder->deepenSpecificSection(
                $this->documentTitle ?: 'Laporan Analisis Dokumen',
                $this->inputText,
                $this->finalDocumentMarkdown,
                $sectionIndex,
                $note
            );

            $this->finalDocumentMarkdown = $updatedMarkdown;
            $this->finalDocumentHtml = $client->formatSafeHtml($this->finalDocumentMarkdown);
            unset($this->sectionDeepenNotes[$sectionIndex]);
            $this->saveDraft(silent: true, status: $this->isDocumentComplete ? 'completed' : 'draft');

            $babNo = $sectionIndex + 1;
            Notification::make()
                ->title("Bagian #{$babNo} Berhasil Diperdalam!")
                ->body('Isi bagian yang dipilih telah diperkaya secara mendalam dan disimpan otomatis.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Memperdalam Bagian')->body($e->getMessage())->danger()->send();
        }
    }

    public function continueStep4Deepen(
        GeneralFinalDocumentService $finalBuilder,
        GeminiClientService $client
    ): void {
        if (trim($this->finalDocumentMarkdown) === '') {
            Notification::make()->title('Susun Dokumen Awal Terlebih Dahulu')->warning()->send();
            return;
        }

        $this->saveDraft(silent: true);

        try {
            $res = $finalBuilder->continueAndDeepenDocument(
                $this->documentTitle ?: 'Laporan Analisis Dokumen',
                $this->inputText,
                $this->finalDocumentMarkdown,
                $this->continuationFocus
            );

            $this->finalDocumentMarkdown = trim($res['markdown']);
            $this->finalDocumentHtml = $client->formatSafeHtml($this->finalDocumentMarkdown);
            $this->isDocumentComplete = $res['is_complete'];
            $this->documentCompletionNote = $res['status_note'];
            $this->continuationFocus = '';
            $this->saveDraft(silent: true, status: $this->isDocumentComplete ? 'completed' : 'draft');

            Notification::make()
                ->title($this->isDocumentComplete ? 'Seluruh Pembahasan Dokumen Telah Tuntas!' : 'Bab Ekstra Disisipkan Sebelum Kesimpulan')
                ->body($this->documentCompletionNote)
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Melanjutkan Bahasan (Draf Aman Tersimpan)')->body($e->getMessage())->danger()->send();
        }
    }

    public function openPdfPreview(GeneralDocumentExportService $exporter): void
    {
        if ($this->finalDocumentHtml === '') {
            return;
        }

        $bodyHtml = $this->injectVisualsNaturally($this->finalDocumentHtml);
        $html = $exporter->buildPrintablePdfHtml($this->documentTitle ?: 'Laporan Analisis Dokumen', $bodyHtml);
        session()->put('general_doc_pdf_preview_html', $html);

        $this->dispatch('open-general-doc-pdf-preview', url: route('general-doc.pdf-preview'));
    }

    public function exportWordDoc(GeneralDocumentExportService $exporter): ?StreamedResponse
    {
        if ($this->finalDocumentHtml === '') {
            return null;
        }

        $bodyHtml = $this->injectVisualsNaturally($this->finalDocumentHtml);

        return $exporter->streamWordDocument($this->documentTitle ?: 'Laporan Analisis Dokumen', $bodyHtml);
    }

    public function exportMarkdown(GeneralDocumentExportService $exporter): ?StreamedResponse
    {
        if ($this->finalDocumentMarkdown === '') {
            return null;
        }

        return $exporter->streamMarkdown($this->documentTitle ?: 'Laporan Analisis Dokumen', $this->finalDocumentMarkdown);
    }
}
