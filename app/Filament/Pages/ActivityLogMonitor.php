<?php

namespace App\Filament\Pages;

use App\Models\ActivityLog;
use App\Services\Gemini\GeminiClientService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class ActivityLogMonitor extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string | UnitEnum | null $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Log Aktivitas & Audit Error';

    protected static ?string $title = 'Log Aktivitas Global, Monitoring Error & Rekomendasi Sistem';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.pages.activity-log-monitor';

    public string $aiDiagnosticHtml = '';

    public int $totalLogs = 0;

    public int $totalSuccess = 0;

    public int $totalErrors = 0;

    public function mount(): void
    {
        $this->refreshCounters();
    }

    public function refreshCounters(): void
    {
        $this->totalLogs = ActivityLog::count();
        $this->totalSuccess = ActivityLog::where('status', 'success')->count();
        $this->totalErrors = ActivityLog::where('status', 'error')->count();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('diagnoseErrorsWithAi')
                ->label('Analisa Error & Rekomendasi Perbaikan (AI)')
                ->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('warning')
                ->action(function (GeminiClientService $client): void {
                    $recentErrors = ActivityLog::whereIn('status', ['error', 'warning'])
                        ->orderByDesc('created_at')
                        ->limit(15)
                        ->get(['module_name', 'title', 'description', 'metadata', 'created_at']);

                    if ($recentErrors->isEmpty()) {
                        $this->aiDiagnosticHtml = '<p><strong>Status Sistem Sehat:</strong> Tidak ditemukan catatan error atau peringatan pada log aktivitas saat ini. Seluruh modul berjalan normal.</p>';

                        Notification::make()->title('Tidak Ada Error Ditemukan')->success()->send();
                        return;
                    }

                    $errorLines = $recentErrors->map(function (ActivityLog $e, int $i): string {
                        $time = $e->created_at?->format('Y-m-d H:i') ?? '-';
                        return ($i + 1) . ". [{$time}] Menu: {$e->module_name} | Judul: {$e->title} | Detail: {$e->description}";
                    })->implode("\n");

                    $prompt = <<<PROMPT
Anda adalah Principal DevOps & Laravel System Architect.
Berikut adalah catatan log error terbaru dari aplikasi berbasis Laravel + Filament + PostgreSQL + Gemini AI:

{$errorLines}

Berikan laporan diagnosa singkat dan terstruktur dalam Bahasa Indonesia berisi:
1. **Identifikasi Pola & Akar Masalah Utama** (kelompokkan jenis error yang muncul).
2. **Rekomendasi Tindakan Perbaikan Konkret** (langkah teknis yang harus dilakukan pada `.env`, konfigurasi timeout, prompt, atau sumber data).
3. **Saran Pencegahan Jangka Panjang**.
PROMPT;

                    try {
                        $res = $client->generateContent([
                            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                            'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 2048],
                        ]);

                        $md = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
                        $this->aiDiagnosticHtml = $client->formatSafeHtml($md);
                        $this->refreshCounters();

                        Notification::make()->title('Diagnosa & Rekomendasi Sistem Selesai')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Gagal Menjalankan Diagnosa AI')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('clearOldLogs')
                ->label('Bersihkan Log Lama (> 7 Hari)')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (): void {
                    $deleted = ActivityLog::where('created_at', '<', now()->subDays(7))->delete();
                    $this->refreshCounters();

                    Notification::make()->title("{$deleted} log lama berhasil dibersihkan")->success()->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ActivityLog::query()->with('user:id,name')->orderByDesc('created_at'))
            ->defaultPaginationPageOption(15)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable()
                    ->description(fn (ActivityLog $record): string => $record->user?->name ?? 'Sistem / CLI'),

                TextColumn::make('module_name')
                    ->label('Menu Aplikasi')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('activity_type')
                    ->label('Jenis Aktivitas')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => ActivityLog::activityTypeOptions()[$state] ?? $state),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'warning' => 'warning',
                        'error' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'success' => 'Berhasil',
                        'warning' => 'Peringatan',
                        'error' => 'Error / Gagal',
                        default => $state,
                    })
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Ringkasan Aktivitas & Detail Error')
                    ->weight(FontWeight::SemiBold)
                    ->wrap()
                    ->searchable()
                    ->description(fn (ActivityLog $record): string => $record->description ?? '-'),
            ])
            ->filters([
                SelectFilter::make('module_name')
                    ->label('Filter Menu Aplikasi')
                    ->placeholder('Semua Menu Aplikasi')
                    ->options(ActivityLog::moduleOptions()),

                SelectFilter::make('activity_type')
                    ->label('Filter Jenis Aktivitas')
                    ->placeholder('Semua Aktivitas')
                    ->options(ActivityLog::activityTypeOptions()),

                SelectFilter::make('status')
                    ->label('Filter Status / Error')
                    ->placeholder('Semua Status')
                    ->options([
                        'error' => 'Hanya Error / Gagal',
                        'warning' => 'Peringatan (Warning)',
                        'success' => 'Berhasil (Success)',
                    ]),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3);
    }
}
