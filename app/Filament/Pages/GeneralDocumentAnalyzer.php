<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasSequentialStepGuard;
use App\Filament\Pages\Concerns\InteractsWithGeneralDocSteps;
use App\Services\Gemini\GeminiClientService;
use App\Services\General\GeneralDraftService;
use App\Services\General\GeneralFinalDocumentService;
use App\Services\General\GeneralSampleDocumentService;
use App\Services\General\ImageDocumentExtractorService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

class GeneralDocumentAnalyzer extends Page
{
    use WithFileUploads;
    use HasSequentialStepGuard;
    use InteractsWithGeneralDocSteps;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCpuChip;
    protected static string | UnitEnum | null $navigationGroup = 'Analisis & Kajian Dokumen';
    protected static ?string $navigationLabel = 'Analisis Dokumen, Data & Visual';
    protected static ?string $title = 'Analisis Dokumen, Spreadsheet & Visual Berbasis AI (4 Tahap)';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.general-document-analyzer';

    public ?int $draftReportId = null;
    public int $currentStep = 1;

    /** @var TemporaryUploadedFile|null */
    public $uploadedFile = null;
    public ?string $sampleImagePath = null;
    public string $documentTitle = '';
    public string $inputText = '';
    public string $userFocus = '';

    public string $domainClassification = '';
    public string $executiveAnalysisMarkdown = '';
    public string $executiveAnalysisHtml = '';
    public string $recommendationsSopMarkdown = '';
    public string $recommendationsSopHtml = '';

    public string $userAdditionalNotes = '';
    public string $continuationFocus = '';

    /** @var array<int, string> */
    public array $sectionDeepenNotes = [];

    public bool $isDocumentComplete = false;
    public string $documentCompletionNote = '';

    public string $finalDocumentMarkdown = '';
    public string $finalDocumentHtml = '';

    /** @var array{has_chart: bool, title: string, type: string, labels: array<int, string>, values: array<int, float|int>} */
    public array $finalChartData = [
        'has_chart' => false,
        'title' => '',
        'type' => 'bar',
        'labels' => [],
        'values' => [],
    ];

    /**
     * @return array<int, array{index: int, title: string, html: string}>
     */
    public function getFinalDocumentBlocksProperty(): array
    {
        if (trim($this->finalDocumentMarkdown) === '') {
            return [];
        }

        $builder = app(GeneralFinalDocumentService::class);
        $client = app(GeminiClientService::class);
        $rawBlocks = $builder->parseMarkdownBlocks($this->finalDocumentMarkdown);

        $result = [];
        foreach ($rawBlocks as $idx => $mdBlock) {
            $firstLine = trim((string) (strtok($mdBlock, "\n") ?: ''));
            $cleanTitle = ltrim($firstLine, "# \t");

            $result[] = [
                'index' => $idx,
                'title' => $cleanTitle !== '' ? $cleanTitle : 'Bagian ' . ($idx + 1),
                'html' => $client->formatSafeHtml($mdBlock),
            ];
        }

        return $result;
    }

    protected function resolveMaxUnlockedStep(): int
    {
        if (trim($this->finalDocumentMarkdown) !== '') {
            return 4;
        }
        if (trim($this->recommendationsSopMarkdown) !== '') {
            return 3;
        }
        if (trim($this->domainClassification) !== '' || trim($this->executiveAnalysisMarkdown) !== '') {
            return 2;
        }

        return 1;
    }

    public function mount(GeneralDraftService $draftService, GeminiClientService $client): void
    {
        $this->resetFormState();
        $draft = $draftService->getLatestDraftForUser((int) auth()->id());

        if ($draft && is_array($draft->draft_payload)) {
            $p = $draft->draft_payload;
            $this->draftReportId = $draft->id;
            $this->documentTitle = (string) ($p['document_title'] ?? $draft->document_title ?? '');
            $this->sampleImagePath = $p['sample_image_path'] ?? null;
            $this->inputText = (string) ($p['input_text'] ?? '');
            $this->userFocus = (string) ($p['user_focus'] ?? '');
            $this->domainClassification = (string) ($p['domain_classification'] ?? $draft->domain_classification ?? '');
            $this->executiveAnalysisMarkdown = (string) ($p['executive_analysis_markdown'] ?? '');
            $this->recommendationsSopMarkdown = (string) ($p['recommendations_sop_markdown'] ?? '');
            $this->userAdditionalNotes = (string) ($p['user_additional_notes'] ?? '');
            $this->isDocumentComplete = (bool) ($p['is_document_complete'] ?? ($draft->status === 'completed'));
            $this->documentCompletionNote = (string) ($p['document_completion_note'] ?? '');
            $this->finalDocumentMarkdown = (string) ($p['final_document_markdown'] ?? '');

            if (! empty($p['final_chart_data']) && is_array($p['final_chart_data'])) {
                $this->finalChartData = array_merge($this->finalChartData, $p['final_chart_data']);
            }

            if ($this->executiveAnalysisMarkdown !== '') {
                $this->executiveAnalysisHtml = $client->formatSafeHtml($this->executiveAnalysisMarkdown);
            }
            if ($this->recommendationsSopMarkdown !== '') {
                $this->recommendationsSopHtml = $client->formatSafeHtml($this->recommendationsSopMarkdown);
            }
            if ($this->finalDocumentMarkdown !== '') {
                $this->finalDocumentHtml = $client->formatSafeHtml($this->finalDocumentMarkdown);
            }

            $this->currentStep = $this->clampStepToUnlocked((int) ($p['current_step'] ?? 1), 4);
        }
    }
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newDraft')
                ->label('Dokumen Baru')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('gray')
                ->action(fn () => $this->startNewDraft()),

            Action::make('samplePolicyLegal')
                ->label('Contoh 1: Kajian Regulasi')
                ->icon(Heroicon::OutlinedScale)
                ->color('info')
                ->action(fn (GeneralSampleDocumentService $samples) => $this->applySample($samples, 'policy_legal')),

            Action::make('sampleSocialSurvey')
                ->label('Contoh 2: Survei Publik')
                ->icon(Heroicon::OutlinedChartPie)
                ->color('warning')
                ->action(fn (GeneralSampleDocumentService $samples) => $this->applySample($samples, 'social_survey')),

            Action::make('sampleSecurityIncident')
                ->label('Contoh 3: Insiden TI')
                ->icon(Heroicon::OutlinedShieldExclamation)
                ->color('danger')
                ->action(fn (GeneralSampleDocumentService $samples) => $this->applySample($samples, 'security')),

            Action::make('sampleEpidemiology')
                ->label('Contoh 4: Data Kesehatan')
                ->icon(Heroicon::OutlinedHeart)
                ->color('success')
                ->action(fn (GeneralSampleDocumentService $samples) => $this->applySample($samples, 'epidemiology')),

            Action::make('sampleLogisticsImage')
                ->label('Contoh 5: Gambar Logistik')
                ->icon(Heroicon::OutlinedPhoto)
                ->color('primary')
                ->action(fn (GeneralSampleDocumentService $samples, ImageDocumentExtractorService $imageExtractor) => $this->applyStatisticalImageSample($samples, $imageExtractor)),
        ];
    }

    protected function resetFormState(): void
    {
        $this->draftReportId = null;
        $this->currentStep = 1;
        $this->uploadedFile = null;
        $this->sampleImagePath = null;
        $this->documentTitle = '';
        $this->inputText = '';
        $this->userFocus = '';
        $this->domainClassification = '';
        $this->executiveAnalysisMarkdown = '';
        $this->executiveAnalysisHtml = '';
        $this->recommendationsSopMarkdown = '';
        $this->recommendationsSopHtml = '';
        $this->userAdditionalNotes = '';
        $this->continuationFocus = '';
        $this->sectionDeepenNotes = [];
        $this->isDocumentComplete = false;
        $this->documentCompletionNote = '';
        $this->finalDocumentMarkdown = '';
        $this->finalDocumentHtml = '';
        $this->finalChartData = [
            'has_chart' => false,
            'title' => '',
            'type' => 'bar',
            'labels' => [],
            'values' => [],
        ];
    }

    protected function injectVisualsNaturally(string $finalHtml): string
    {
        $visualHtml = $this->renderVisualAttachmentsHtml();
        if ($visualHtml === '') {
            return $finalHtml;
        }

        // Sisipkan grafik/lampiran visual setelah Bab 1 (tepat sebelum Bab 2), bukan di paling atas
        $pos = strpos($finalHtml, '<h2', 10);
        if ($pos !== false) {
            return substr($finalHtml, 0, $pos) . $visualHtml . substr($finalHtml, $pos);
        }

        return $finalHtml . $visualHtml;
    }

    protected function renderVisualAttachmentsHtml(): string
    {
        $html = '';

        if (! empty($this->sampleImagePath) && Storage::disk('public')->exists($this->sampleImagePath)) {
            $binary = Storage::disk('public')->get($this->sampleImagePath);
            $ext = strtolower(pathinfo($this->sampleImagePath, PATHINFO_EXTENSION));
            $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');
            $dataUri = 'data:' . $mime . ';base64,' . base64_encode($binary);

            $html .= "<div style='border:1px solid #cbd5e1;padding:10px;border-radius:6px;margin:14px 0;background:#f8fafc;text-align:center;'>"
                . "<img src='{$dataUri}' alt='Objek Visual Sumber Analisis' style='max-width:100%;max-height:360px;height:auto;border:1px solid #94a3b8;'>"
                . "<div style='font-size:9pt;font-style:italic;color:#475569;margin-top:6px;'>Lampiran Objek Visual / Gambar Sumber Analisis</div>"
                . "</div>";
        }

        if (! empty($this->finalChartData['has_chart']) && ! empty($this->finalChartData['values'])) {
            $labels = $this->finalChartData['labels'];
            $values = $this->finalChartData['values'];
            $maxVal = max(1, (float) max($values));
            $title = e($this->finalChartData['title']);
            $bars = '';

            foreach ($labels as $idx => $label) {
                $val = (float) ($values[$idx] ?? 0);
                $pct = min(100, max(3, round(($val / $maxVal) * 100, 1)));
                $safeLabel = e($label);
                $formattedVal = number_format($val, 0, ',', '.');

                $bars .= "<div style='margin-bottom:8px;'><div style='font-size:9.5pt;font-weight:bold;'>{$safeLabel}: {$formattedVal}</div><div style='width:100%;height:12px;background:#e2e8f0;border-radius:4px;'><div style='width:{$pct}%;height:12px;background:#4f46e5;border-radius:4px;'></div></div></div>";
            }

            $html .= "<div style='border:1px solid #cbd5e1;padding:12px;border-radius:6px;margin:14px 0;background:#f8fafc;'><div style='font-weight:bold;margin-bottom:8px;'>{$title}</div>{$bars}</div>";
        }

        return $html;
    }
}
