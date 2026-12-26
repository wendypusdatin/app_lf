<?php

namespace App\Filament\Resources\AiTemplates\Pages;

use App\Filament\Resources\AiTemplates\AiTemplateResource;
use App\Services\AiTemplate\AiTemplateStudioService;
use App\Services\Document\UniversalDocumentExportService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RunAiTemplate extends Page
{
    use InteractsWithRecord;

    protected static string $resource = AiTemplateResource::class;

    protected string $view = 'filament.resources.ai-templates.pages.run-ai-template';

    protected static ?string $title = 'Jalankan Template Prompt AI';

    public string $inputData = '';

    /** @var array<int, string> */
    public array $selectedWidgets = [];

    public string $customStructure = '';

    public string $resultHtml = '';

    public string $deepenTargetSection = 'new_section';

    public string $deepenInstruction = '';

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $savedRun = $this->resolveUserRunDraft();

        $this->inputData = (string) ($savedRun['input_data'] ?? '');
        $this->selectedWidgets = is_array($savedRun['selected_widgets'] ?? null) && ! empty($savedRun['selected_widgets'])
            ? $savedRun['selected_widgets']
            : (is_array($this->record->output_widgets) && ! empty($this->record->output_widgets)
                ? $this->record->output_widgets
                : ['executive_summary', 'narrative', 'table']);
        $this->customStructure = (string) ($savedRun['custom_structure'] ?? $this->record->custom_output_structure ?? '');
        $this->resultHtml = (string) ($savedRun['result_html'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveUserRunDraft(): array
    {
        $allDrafts = is_array($this->record->last_run_draft) ? $this->record->last_run_draft : [];
        $userKey = 'user_' . (int) auth()->id();

        if (isset($allDrafts[$userKey]) && is_array($allDrafts[$userKey])) {
            return $allDrafts[$userKey];
        }

        // Kompatibilitas mundur jika draf lama tersimpan tanpa kunci user_X
        return isset($allDrafts['result_html']) ? $allDrafts : [];
    }

    /**
     * @return array<string, string>
     */
    public function getSectionOptionsProperty(): array
    {
        if (trim($this->resultHtml) === '') {
            return ['new_section' => 'Tambah Bab Baru (Otomatis Sebelum Kesimpulan)'];
        }

        return app(AiTemplateStudioService::class)->extractSectionHeadings($this->resultHtml);
    }

    public function useExampleInput(): void
    {
        $example = trim((string) ($this->record->input_data_example ?? ''));
        if ($example === '') {
            Notification::make()->title('Template ini belum memiliki contoh input')->warning()->send();
            return;
        }

        $this->inputData = $example;
    }

    public function saveRunDraft(bool $silent = false): void
    {
        $allDrafts = is_array($this->record->last_run_draft) ? $this->record->last_run_draft : [];
        $userKey = 'user_' . (int) auth()->id();

        $allDrafts[$userKey] = [
            'input_data' => $this->inputData,
            'selected_widgets' => $this->selectedWidgets,
            'custom_structure' => $this->customStructure,
            'result_html' => $this->resultHtml,
            'saved_at' => now()->toDateTimeString(),
        ];

        $this->record->last_run_draft = $allDrafts;
        $this->record->save();

        if (! $silent) {
            Notification::make()
                ->title('Draf Eksekusi Tersimpan')
                ->body('Data input, konfigurasi visual, dan hasil analisis aman tersimpan untuk akun Anda.')
                ->success()
                ->send();
        }
    }

    public function resetRunDraft(): void
    {
        $this->resultHtml = '';
        $this->deepenInstruction = '';
        $this->deepenTargetSection = 'new_section';

        $this->saveRunDraft(silent: true);

        Notification::make()
            ->title('Hasil Eksekusi Sebelumnya Dibersihkan')
            ->body('Bahan mentah input Anda tetap dipertahankan agar siap dijalankan ulang.')
            ->info()
            ->send();
    }

    public function executePrompt(AiTemplateStudioService $studio): void
    {
        if (trim($this->inputData) === '') {
            Notification::make()->title('Isi Data Input Terlebih Dahulu')->warning()->send();
            return;
        }

        @set_time_limit(300);

        try {
            $this->resultHtml = $studio->executeTemplate(
                $this->record,
                $this->inputData,
                $this->selectedWidgets,
                $this->customStructure
            );
            $this->deepenTargetSection = 'new_section';
            $this->saveRunDraft(silent: true);

            Notification::make()->title('Hasil Berhasil Dirakit AI & Otomatis Tersimpan')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Menjalankan Template')->body($e->getMessage())->danger()->send();
        }
    }

    public function deepenResult(AiTemplateStudioService $studio): void
    {
        if (trim($this->resultHtml) === '') {
            Notification::make()->title('Jalankan Template Terlebih Dahulu')->warning()->send();
            return;
        }

        @set_time_limit(300);

        try {
            $options = $this->sectionOptions;
            $rawLabel = (string) ($options[$this->deepenTargetSection] ?? '');
            $sectionTitle = preg_replace('/^Perdalam Bagian:\s*/u', '', $rawLabel) ?? '';

            $addition = $studio->deepenExecutionResult(
                $this->record,
                $this->inputData,
                $this->resultHtml,
                $this->deepenInstruction,
                $this->deepenTargetSection,
                $sectionTitle
            );

            $this->resultHtml = $studio->mergeDeepenedResult(
                $this->resultHtml,
                $addition,
                $this->deepenTargetSection
            );
            $this->deepenInstruction = '';
            $this->saveRunDraft(silent: true);

            $notifTitle = $this->deepenTargetSection === 'new_section'
                ? 'Bab Baru Ditambahkan & Draf Otomatis Tersimpan'
                : "Pembahasan pada '{$sectionTitle}' Diperdalam & Tersimpan";

            Notification::make()->title($notifTitle)->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal Memperdalam Hasil')->body($e->getMessage())->danger()->send();
        }
    }

    public function downloadResultWord(UniversalDocumentExportService $exporter): ?StreamedResponse
    {
        if (trim($this->resultHtml) === '') {
            Notification::make()->title('Belum Ada Hasil untuk Diunduh')->warning()->send();
            return null;
        }

        return $exporter->streamWordDocument(
            (string) $this->record->name,
            $this->resultHtml,
            ['Kategori' => (string) ($this->record->category ?? 'Umum')]
        );
    }
}
