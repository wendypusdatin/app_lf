<?php

namespace App\Filament\Resources\MonitoredArticles\Tables;

use App\Models\MonitoredArticle;
use App\Models\PolicyTopic;
use App\Services\Gemini\GeminiAnalysisService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Throwable;

class MonitoredArticleTableActions
{
    public static function make(): ActionGroup
    {
        return ActionGroup::make([
            EditAction::make()
                ->label('Lihat Detail & Ringkasan AI')
                ->icon(Heroicon::OutlinedEye),

            Action::make('openSourceUrl')
                ->label('Buka Tautan Berita Asli')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->visible(fn (MonitoredArticle $record): bool => ! empty($record->article_url))
                ->url(fn (MonitoredArticle $record): ?string => $record->article_url, shouldOpenInNewTab: true),

            self::promoteToMasterAction(),
            self::reanalyzeAction(),

            DeleteAction::make()
                ->label('Hapus'),
        ])->tooltip('Menu Aksi');
    }

    public static function bulkReanalyze(): BulkAction
    {
        return BulkAction::make('bulkReanalyzeAi')
            ->label('Analisis Ulang AI Terpilih')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Analisis Ulang Massal dengan Gemini AI')
            ->modalDescription('Sistem akan mengekstrak teks lengkap artikel yang dipilih (maksimal 15 item sekaligus) dan mengklasifikasikan ulang cakupan serta sentimennya.')
            ->action(function (Collection $records, GeminiAnalysisService $analysisService): void {
                @set_time_limit(180);

                $limited = $records->take(15);
                $success = 0;
                $failed = 0;

                foreach ($limited as $record) {
                    try {
                        $analysisService->analyzeArticle($record);
                        $success++;
                    } catch (Throwable) {
                        $failed++;
                    }
                }

                $skippedCount = max(0, $records->count() - 15);
                $extraNote = $skippedCount > 0 ? " ({$skippedCount} item selebihnya dilewati demi batas waktu)" : '';

                Notification::make()
                    ->title('Analisis Ulang Massal Selesai')
                    ->body("Berhasil diperbarui: {$success} | Gagal: {$failed}{$extraNote}")
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    private static function promoteToMasterAction(): Action
    {
        return Action::make('promoteToMaster')
            ->label('Jadikan Fokus Master')
            ->icon(Heroicon::OutlinedBookmarkSquare)
            ->color('warning')
            ->visible(fn (MonitoredArticle $record): bool => $record->policy_topic_id === null)
            ->modalHeading('Daftarkan ke Master Fokus Kebijakan')
            ->modalDescription('Topik berita ini akan masuk ke tabel Master Fokus Kebijakan dan grafik sentimen.')
            ->fillForm(fn (MonitoredArticle $record): array => [
                'name' => $record->ai_insights['policy_topic'] ?? $record->general_category ?? '',
                'scope' => 'general_gov',
                'description' => implode(', ', $record->ai_insights['trending_keywords'] ?? []),
            ])
            ->form([
                TextInput::make('name')
                    ->label('Nama Fokus Kebijakan Baru')
                    ->required()
                    ->maxLength(150)
                    ->dehydrateStateUsing(fn (string $state): string => strip_tags(trim($state))),

                Select::make('scope')
                    ->label('Kelompok Cakupan')
                    ->options([
                        'kemensos' => 'Khusus Kementerian Sosial (Kemensos)',
                        'general_gov' => 'Kebijakan Pemerintah Umum',
                    ])
                    ->required(),

                Textarea::make('description')
                    ->label('Kata Kunci Deteksi AI')
                    ->rows(2)
                    ->maxLength(500)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state ? strip_tags(trim($state)) : null),
            ])
            ->action(function (MonitoredArticle $record, array $data): void {
                $slug = Str::slug($data['name'], '_');

                $topic = PolicyTopic::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $data['name'],
                        'scope' => $data['scope'],
                        'description' => $data['description'] ?? null,
                        'is_active' => true,
                    ]
                );

                $record->update([
                    'policy_topic_id' => $topic->id,
                    'policy_scope' => $topic->scope,
                ]);

                Notification::make()
                    ->title('Berhasil Didaftarkan ke Master')
                    ->body("Topik '{$topic->name}' kini aktif dipantau di Master Fokus Kebijakan & Grafik.")
                    ->success()
                    ->send();
            });
    }

    private static function reanalyzeAction(): Action
    {
        return Action::make('analyzeWithAi')
            ->label('Analisis Ulang AI')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('primary')
            ->requiresConfirmation()
            ->action(function (MonitoredArticle $record, GeminiAnalysisService $analysisService): void {
                try {
                    $analysisService->analyzeArticle($record);

                    Notification::make()
                        ->title('Analisis Gemini AI Berhasil')
                        ->success()
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Gagal Menganalisis Artikel')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }
}
