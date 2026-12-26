<?php

namespace App\Filament\Resources\MonitoredArticles\Pages;

use App\Filament\Resources\MonitoredArticles\MonitoredArticleResource;
use App\Models\MediaSource;
use App\Services\Media\SmartTrendingDiscoveryService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ListMonitoredArticles extends ListRecords
{
    protected static string $resource = MonitoredArticleResource::class;

    /** @var array<int, array<string, string>> */
    public array $syncLogs = [];

    /** @var array<string, int>|null */
    public ?array $syncSummary = null;

    public function getHeader(): ?View
    {
        return view('filament.resources.monitored-articles.header-with-progress', [
            'actions' => $this->getCachedHeaderActions(),
            'syncSummary' => $this->syncSummary,
            'syncLogs' => $this->syncLogs,
        ]);
    }

    public function clearSyncProgress(): void
    {
        $this->syncSummary = null;
        $this->syncLogs = [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncMediaFeeds')
                ->label('Radar AI: Pindai Tren & Analisis')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('success')
                ->modalHeading('Radar Otomatis Gemini AI (Pemindaian Tren, Portal & Sosmed)')
                ->modalDescription('Gemini AI akan memindai puluhan berita & postingan publik terbaru, menyaring otomatis isu kebijakan pemerintah dan sentimen publik kuat, lalu menganalisisnya.')
                ->modalSubmitActionLabel('Mulai Pemindaian AI')
                ->form([
                    Select::make('media_source_id')
                        ->label('Pilih Kanal Sumber')
                        ->placeholder('Semua Kanal Aktif (Portal, Tren & Sosial Media)')
                        ->options(fn () => MediaSource::where('is_active', true)
                            ->whereNotNull('url')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                        )
                        ->searchable()
                        ->nullable(),

                    TextInput::make('scan_window')
                        ->label('Jumlah Item Trending yang Dipindai AI (Per Kanal)')
                        ->helperText('AI akan menyaring dari 5–30 item terbaru dan hanya menyimpan yang relevan dengan kebijakan/sentimen publik.')
                        ->numeric()
                        ->integer()
                        ->default(20)
                        ->minValue(5)
                        ->maxValue(30)
                        ->required(),
                ])
                ->action(function (array $data, SmartTrendingDiscoveryService $discoveryService): void {
                    $userId = (int) auth()->id();
                    $rateLimitKey = "sync-media-feeds:{$userId}";

                    if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
                        $seconds = RateLimiter::availableIn($rateLimitKey);

                        Notification::make()
                            ->title('Cooldown Aktif')
                            ->body("Silakan tunggu {$seconds} detik lagi sebelum pemindaian berikutnya.")
                            ->warning()
                            ->send();

                        return;
                    }

                    RateLimiter::hit($rateLimitKey, 30);
                    @set_time_limit(180);

                    $query = MediaSource::where('is_active', true)
                        ->whereNotNull('url');

                    if (! empty($data['media_source_id'])) {
                        $query->where('id', (int) $data['media_source_id']);
                    }

                    $sources = $query->get();

                    if ($sources->isEmpty()) {
                        Notification::make()
                            ->title('Sumber Media Tidak Tersedia')
                            ->body('Pastikan minimal ada 1 sumber aktif dengan URL/kata kunci terisi.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $scanWindow = max(5, min(30, (int) ($data['scan_window'] ?? 20)));

                    $totalScanned = 0;
                    $totalAnalyzed = 0;
                    $totalSkipped = 0;
                    $collectedLogs = [];

                    foreach ($sources as $source) {
                        try {
                            $stats = $discoveryService->discoverAndAnalyze($source, $userId, $scanWindow);
                            $totalScanned += $stats['scanned'];
                            $totalAnalyzed += $stats['analyzed'];
                            $totalSkipped += $stats['skipped'];

                            foreach ($stats['logs'] as $logItem) {
                                $collectedLogs[] = $logItem;
                            }
                        } catch (Throwable $e) {
                            $collectedLogs[] = [
                                'status' => 'failed',
                                'source' => $source->name,
                                'title' => 'Koneksi Sumber',
                                'detail' => $e->getMessage(),
                            ];
                        }
                    }

                    $this->syncSummary = [
                        'fetched' => $totalScanned,
                        'analyzed' => $totalAnalyzed,
                        'failed' => 0,
                        'skipped' => $totalSkipped,
                    ];
                    $this->syncLogs = $collectedLogs;

                    Notification::make()
                        ->title('Pemindaian Radar AI Selesai')
                        ->body("Dipindai: {$totalScanned} item | Lolos seleksi & dianalisis AI: {$totalAnalyzed} item.")
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('Input Manual'),
        ];
    }
}
