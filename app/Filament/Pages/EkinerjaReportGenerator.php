<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasSequentialStepGuard;
use App\Filament\Pages\Concerns\InteractsWithEkinerjaStep1;
use App\Filament\Pages\Concerns\InteractsWithEkinerjaStep2;
use App\Filament\Pages\Concerns\InteractsWithEkinerjaStep3;
use App\Filament\Pages\Concerns\InteractsWithEkinerjaStep4;
use App\Filament\Pages\Concerns\InteractsWithEkinerjaStep5;
use App\Services\Ekinerja\EkinerjaDraftService;
use App\Services\Ekinerja\EkinerjaNarrativeBuilderService;
use App\Services\Gemini\GeminiClientService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

class EkinerjaReportGenerator extends Page
{
    use WithFileUploads;
    use HasSequentialStepGuard;
    use InteractsWithEkinerjaStep1;
    use InteractsWithEkinerjaStep2;
    use InteractsWithEkinerjaStep3;
    use InteractsWithEkinerjaStep4;
    use InteractsWithEkinerjaStep5;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentChartBar;
    protected static string | UnitEnum | null $navigationGroup = 'Pelaporan & Audit eKinerja';
    protected static ?string $navigationLabel = 'Generator eKinerja (5 Tahap)';
    protected static ?string $title = 'Generator Laporan Kinerja Harian, Bulanan & Tahunan (eKinerja BKN)';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.ekinerja-report-generator';

    public ?int $draftReportId = null;
    public int $currentStep = 1;

    public string $period_label = '';
    public string $start_date = '';
    public string $end_date = '';
    public string $jabatan = 'Pranata Komputer Ahli Pertama';
    public string $unit_kerja = 'Bidang Infrastruktur TI & SPBE';
    public string $holidays_raw = '';
    public string $duty_dates_raw = '';
    public int $workingDaysCount = 0;

    /** @var array<int, array<string, mixed>> */
    public array $workScopes = [];

    public bool $includeDirectiveRhk = false;

    /** @var array<int, array{rhk_title: string, work_details: string, output_doc: string}> */
    public array $rhkItems = [];

    /** @var array<int, array<string, mixed>> */
    public array $dailyEntries = [];

    /** @var array<int, TemporaryUploadedFile|null> */
    public array $entryScreenshots = [];

    public string $newDutyRange = '';
    public string $newDutyActivity = '';

    public string $narrativeMarkdown = '';
    public string $narrativeHtml = '';
    public string $evidenceMarkdown = '';
    public string $evidenceHtml = '';

    protected function resolveMaxUnlockedStep(): int
    {
        if (trim($this->annualMarkdown) !== '' || trim($this->evidenceMarkdown) !== '') {
            return 5;
        }
        if (! empty($this->dailyEntries)) {
            return 3;
        }
        if (! empty($this->rhkItems) && trim((string) ($this->rhkItems[0]['rhk_title'] ?? '')) !== '') {
            return 2;
        }

        return 1;
    }

    public function mount(EkinerjaDraftService $draftService, GeminiClientService $client): void
    {
        $this->resetFormDefaults();
        $this->loadReusableWorkScopes();

        $draft = $draftService->getLatestDraftForUser((int) auth()->id());

        if ($draft && is_array($draft->draft_payload)) {
            $p = $draft->draft_payload;
            $this->draftReportId = $draft->id;
            $this->period_label = (string) ($p['period_label'] ?? $draft->period_label ?? $this->period_label);
            $this->start_date = (string) ($p['start_date'] ?? $this->start_date);
            $this->end_date = (string) ($p['end_date'] ?? $this->end_date);
            $this->jabatan = (string) ($p['jabatan'] ?? $draft->jabatan ?? $this->jabatan);
            $this->unit_kerja = (string) ($p['unit_kerja'] ?? $draft->unit_kerja ?? $this->unit_kerja);
            $this->holidays_raw = (string) ($p['holidays_raw'] ?? '');
            $this->duty_dates_raw = (string) ($p['duty_dates_raw'] ?? '');
            $this->workingDaysCount = (int) ($p['working_days_count'] ?? 0);
            $this->includeDirectiveRhk = (bool) ($p['include_directive_rhk'] ?? false);
            $this->rhkItems = is_array($p['rhk_items'] ?? null) ? $p['rhk_items'] : [];
            $this->dailyEntries = is_array($p['daily_entries'] ?? null) ? $p['daily_entries'] : [];
            $this->evidenceMarkdown = (string) ($p['evidence_markdown'] ?? '');
            $this->annualYear = (int) ($p['annual_year'] ?? now()->year);
            $this->annualMarkdown = (string) ($p['annual_markdown'] ?? '');
            $this->annualRealMonthsCount = (int) ($p['annual_real_months_count'] ?? 0);
            $this->annualProjectedMonthsCount = (int) ($p['annual_projected_months_count'] ?? 0);

            if (! empty($this->dailyEntries)) {
                $this->syncNarrativeOutputs();
            } else {
                $this->narrativeMarkdown = (string) ($p['narrative_markdown'] ?? '');
                if ($this->narrativeMarkdown !== '') {
                    $this->narrativeHtml = $client->formatSafeHtml($this->narrativeMarkdown);
                }
            }

            if ($this->evidenceMarkdown !== '') {
                $this->evidenceHtml = $client->formatSafeHtml($this->evidenceMarkdown);
            }

            if ($this->annualMarkdown !== '') {
                $this->annualHtml = $client->formatSafeHtml($this->annualMarkdown);
            }

            $this->currentStep = $this->clampStepToUnlocked((int) ($p['current_step'] ?? 1), 5);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newDraft')
                ->label('Laporan Baru')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('gray')
                ->action(fn () => $this->startNewDraft()),
        ];
    }

    public function goToStep(int $step): void
    {
        if (! $this->canNavigateToStep($step, 5)) {
            return;
        }

        if ($step === 4) {
            $this->syncNarrativeOutputs();
        }
        $this->currentStep = max(1, min(5, $step));
        $this->saveDraft(silent: true);
    }
    public function startNewDraft(): void
    {
        $this->resetFormDefaults();
        $this->loadReusableWorkScopes();

        \Filament\Notifications\Notification::make()
            ->title('Lembar Laporan Baru Siap')
            ->body('Silakan atur bulan/tanggal, paket cakupan kerja, dan RHK pada Tahap 1.')
            ->info()
            ->send();
    }

    public function saveDraft(bool $silent = false, string $status = 'draft'): void
    {
        $userId = (int) auth()->id();
        if ($userId <= 0) {
            return;
        }

        $this->persistWorkScopesToDatabase();

        if (! empty($this->dailyEntries)) {
            $this->syncNarrativeOutputs();
        }

        $this->draftReportId = app(EkinerjaDraftService::class)->persistDraft($userId, $this->draftReportId, [
            'current_step' => $this->currentStep,
            'period_label' => $this->period_label,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'jabatan' => $this->jabatan,
            'unit_kerja' => $this->unit_kerja,
            'holidays_raw' => $this->holidays_raw,
            'duty_dates_raw' => $this->duty_dates_raw,
            'working_days_count' => $this->workingDaysCount,
            'include_directive_rhk' => $this->includeDirectiveRhk,
            'work_scopes' => $this->workScopes,
            'rhk_items' => $this->rhkItems,
            'daily_entries' => $this->dailyEntries,
            'narrative_markdown' => $this->narrativeMarkdown,
            'evidence_markdown' => $this->evidenceMarkdown,
            'annual_year' => $this->annualYear,
            'annual_markdown' => $this->annualMarkdown,
            'annual_real_months_count' => $this->annualRealMonthsCount,
            'annual_projected_months_count' => $this->annualProjectedMonthsCount,
        ], $status);

        if (! $silent) {
            \Filament\Notifications\Notification::make()
                ->title("Draf Tahap {$this->currentStep} Tersimpan")
                ->body('Seluruh isian, paket cakupan kerja & lampiran aman tersimpan di PostgreSQL.')
                ->success()
                ->send();
        }
    }

    public function syncNarrativeOutputs(): void
    {
        if (empty($this->dailyEntries)) {
            return;
        }

        $built = app(EkinerjaNarrativeBuilderService::class)->build($this->dailyEntries);
        $this->narrativeMarkdown = $built['markdown'];
        $this->narrativeHtml = $built['html'];
    }

    public function getUnfilledEntriesCountProperty(): int
    {
        return collect($this->dailyEntries)->filter(function (array $entry): bool {
            return empty($entry['is_duty']) && trim((string) ($entry['narrative'] ?? '')) === '';
        })->count();
    }

    protected function resetFormDefaults(): void
    {
        $this->draftReportId = null;
        $this->currentStep = 1;
        $this->entryScreenshots = [];
        $this->newDutyRange = '';
        $this->newDutyActivity = '';
        $this->includeDirectiveRhk = false;

        $targetMonth = now()->subMonthNoOverflow();
        $this->period_label = $targetMonth->translatedFormat('F Y');
        $this->start_date = $targetMonth->copy()->startOfMonth()->toDateString();
        $this->end_date = $targetMonth->copy()->endOfMonth()->toDateString();
        $this->holidays_raw = '';
        $this->duty_dates_raw = '';
        $this->workingDaysCount = 0;

        $this->rhkItems = [
            ['rhk_title' => '', 'work_details' => '', 'output_doc' => ''],
        ];
        $this->dailyEntries = [];
        $this->narrativeMarkdown = '';
        $this->narrativeHtml = '';
        $this->evidenceMarkdown = '';
        $this->evidenceHtml = '';
        $this->annualYear = (int) $targetMonth->year;
        $this->annualMarkdown = '';
        $this->annualHtml = '';
        $this->annualRealMonthsCount = 0;
        $this->annualProjectedMonthsCount = 0;
    }
}
