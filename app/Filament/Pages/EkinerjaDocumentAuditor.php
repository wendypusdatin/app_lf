<?php

namespace App\Filament\Pages;

use App\Services\Ekinerja\DocumentTextExtractorService;
use App\Services\Ekinerja\EkinerjaDocumentAuditService;
use App\Services\Ekinerja\EkinerjaExportService;
use App\Services\Gemini\GeminiClientService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

class EkinerjaDocumentAuditor extends Page
{
    use WithFileUploads;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;
    protected static string | UnitEnum | null $navigationGroup = 'Pelaporan & Audit eKinerja'; 
    protected static ?string $title = 'Audit Format Dokumen & Rekomendasi Laporan eKinerja AI';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.pages.ekinerja-document-auditor';

    /** @var TemporaryUploadedFile|null */
    public $uploadedDocument = null;

    public string $pastedContent = '';

    public string $customInstruction = '';

    public string $detectedFormatSummary = '';

    public string $auditRecommendationsHtml = '';

    public string $regeneratedReportMarkdown = '';

    public string $regeneratedReportHtml = '';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('loadSampleWeakDocument')
                ->label('Muat Contoh Dokumen (Simulasi Audit)')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->action(function (): void {
                    $this->uploadedDocument = null;
                    $this->detectedFormatSummary = '';
                    $this->auditRecommendationsHtml = '';
                    $this->regeneratedReportMarkdown = '';
                    $this->regeneratedReportHtml = '';

                    $this->pastedContent = <<<TEXT
LAPORAN KINERJA BULANAN PEGAWAI
Periode: Desember 2026
Jabatan: Pranata Komputer / Pengelola Sistem Informasi

RHK 1: Pengelolaan sistem informasi dan database
RHK 2: Pemeliharaan jaringan dan perangkat TI

Rincian Kegiatan Harian:
1. Selasa, 01 Desember 2026: Mengecek server dan database. Output: Laporan.
2. Rabu, 02 Desember 2026: Memperbaiki jaringan internet yang lambat di ruang rapat. Output: Foto.
3. Kamis, 03 Desember 2026: Input data dan backup file ke komputer. Output: File.
4. Jumat, 04 Desember 2026: Rapat koordinasi dengan pimpinan terkait aplikasi baru. Output: Dokumen.
5. Sabtu, 05 Desember 2026: Monitoring aplikasi dari rumah secara berkala. Output: Screenshot.
6. Minggu, 06 Desember 2026: Pengecekan status server akhir pekan. Output: Log.
7. Senin, 07 Desember 2026: Melakukan update aplikasi dan perbaikan bug ringan. Output: Laporan.
TEXT;

                    $this->customInstruction = 'Audit seluruh aspek kelemahan (termasuk hari Sabtu/Minggu yang terisi, uraian terlalu singkat tanpa SOP/standar, dan bukti dukung yang tidak spesifik), lalu susun ulang menjadi laporan eKinerja BKN yang lengkap dan profesional.';

                    Notification::make()
                        ->title('Contoh Dokumen Simulasi Berhasil Dimuat')
                        ->body('Contoh draf di Opsi B sengaja memuat beberapa kelemahan umum. Klik tombol ungu di bawah untuk mulai mengaudit.')
                        ->info()
                        ->send();
                }),
        ];
    }

    public function analyzeAndRegenerate(
        DocumentTextExtractorService $extractor,
        EkinerjaDocumentAuditService $auditor,
        GeminiClientService $clientService
    ): void {
        $this->validate([
            'uploadedDocument' => ['nullable', 'file', 'mimes:pdf,docx,doc,txt,md', 'max:10240'],
            'pastedContent' => ['nullable', 'string', 'max:30000'],
            'customInstruction' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->uploadedDocument === null && trim($this->pastedContent) === '') {
            Notification::make()
                ->title('Input Dokumen Masih Kosong')
                ->body('Silakan unggah file (PDF / DOCX / DOC / TXT) atau tempelkan teks laporan pada kotak input.')
                ->warning()
                ->send();

            return;
        }

        @set_time_limit(180);

        try {
            $sourceText = $this->uploadedDocument !== null
                ? $extractor->extractFromUploadedFile($this->uploadedDocument)
                : trim($this->pastedContent);

            $result = $auditor->auditAndRegenerate($sourceText, $this->customInstruction);

            $this->detectedFormatSummary = $result['detected_format_summary'];
            $this->auditRecommendationsHtml = $clientService->formatSafeHtml($result['audit_and_recommendations_markdown']);
            $this->regeneratedReportMarkdown = $result['regenerated_report_markdown'];
            $this->regeneratedReportHtml = $clientService->formatSafeHtml($result['regenerated_report_markdown']);

            Notification::make()
                ->title('Audit Dokumen & Penyusunan Ulang Selesai')
                ->body('Hasil analisis struktur, rekomendasi perbaikan, dan laporan versi baru siap dilihat di bawah.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menganalisis Dokumen')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function downloadImprovedWord(EkinerjaExportService $exporter): ?StreamedResponse
    {
        if ($this->regeneratedReportHtml === '') {
            return null;
        }

        return $exporter->streamWordDocument('Revisi-Audit-eKinerja-' . now()->format('Y-m'), 0, $this->regeneratedReportHtml);
    }

    public function downloadImprovedMarkdown(EkinerjaExportService $exporter): ?StreamedResponse
    {
        if ($this->regeneratedReportMarkdown === '') {
            return null;
        }

        return $exporter->streamMarkdownDocument('Revisi-Audit-eKinerja-' . now()->format('Y-m'), $this->regeneratedReportMarkdown);
    }
}
