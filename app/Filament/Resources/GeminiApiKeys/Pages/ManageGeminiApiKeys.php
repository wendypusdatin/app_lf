<?php

namespace App\Filament\Resources\GeminiApiKeys\Pages;

use App\Filament\Resources\GeminiApiKeys\GeminiApiKeyResource;
use App\Services\Gemini\GeminiKeyTransferService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ManageGeminiApiKeys extends ManageRecords
{
    protected static string $resource = GeminiApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label('Template CSV')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->action(fn (GeminiKeyTransferService $transfer) => $transfer->exportCsv(onlyTemplate: true)),

            Action::make('exportKeys')
                ->label('Export CSV / Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(fn (GeminiKeyTransferService $transfer) => $transfer->exportCsv(onlyTemplate: false)),

            Action::make('importKeys')
                ->label('Import Excel / CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('info')
                ->modalHeading('Impor Daftar API Key Gemini (Excel / CSV)')
                ->modalDescription('Unggah file .xlsx, .xls, atau .csv dengan header: name, account_email, api_key, daily_quota_limit, priority, is_active.')
                ->modalSubmitActionLabel('Proses Impor Sekarang')
                ->schema([
                    FileUpload::make('import_file')
                        ->label('Pilih File Excel / CSV')
                        ->disk('local')
                        ->directory('temp-imports')
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(5120)
                        ->required(),
                ])
                ->action(function (array $data, GeminiKeyTransferService $transfer): void {
                    $relativePath = (string) ($data['import_file'] ?? '');
                    if ($relativePath === '' || ! Storage::disk('local')->exists($relativePath)) {
                        Notification::make()
                            ->title('File Tidak Ditemukan')
                            ->danger()
                            ->send();
                        return;
                    }

                    $fullPath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = $transfer->importFromFile($fullPath);

                        Notification::make()
                            ->title('Impor API Key Berhasil!')
                            ->body("Ditambahkan: {$result['created']} akun | Diperbarui: {$result['updated']} akun | Dilewati: {$result['skipped']} baris.")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gagal Mengimpor File')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }
                }),

            CreateAction::make()
                ->label('New API Key Gemini'),
        ];
    }
}
