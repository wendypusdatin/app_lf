<?php

namespace App\Filament\Resources\AiTemplates\Tables;

use App\Filament\Resources\AiTemplates\AiTemplateResource;
use App\Models\AiTemplate;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AiTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Template')
                    ->description(fn (AiTemplate $record): string => Str::limit((string) ($record->role_prompt ?? ''), 65))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('output_widgets')
                    ->label('Grafik & Visual')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? count($state) . ' komponen' : '0 komponen')
                    ->badge()
                    ->color('success'),

                TextColumn::make('sessions_count')
                    ->label('Dipakai Chat')
                    ->counts('sessions')
                    ->suffix(' sesi')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(fn (): array => AiTemplate::query()
                        ->whereNotNull('category')
                        ->distinct()
                        ->pluck('category', 'category')
                        ->all()),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                Action::make('runTemplate')
                    ->label('Jalankan')
                    ->icon(Heroicon::OutlinedPlay)
                    ->color('success')
                    ->url(fn (AiTemplate $record): string => AiTemplateResource::getUrl('run', ['record' => $record])),

                Action::make('forkTemplate')
                    ->label('Buat Varian')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Buat Varian Kustom dari Template Ini')
                    ->modalDescription('Sistem akan menyalin seluruh 6 variabel dan grafik template ini ke varian baru milik Anda untuk dikustomisasi.')
                    ->action(function (AiTemplate $record): void {
                        $copy = $record->replicate(['slug', 'last_run_draft']);
                        $copy->name = $record->name . ' (Varian ' . now()->format('His') . ')';
                        $copy->slug = Str::slug($copy->name);
                        $copy->save();

                        Notification::make()
                            ->title('Varian Template Berhasil Dibuat')
                            ->body('Silakan sesuaikan nama dan tambahkan grafik/fitur yang Anda butuhkan.')
                            ->success()
                            ->send();

                        redirect(AiTemplateResource::getUrl('edit', ['record' => $copy]));
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
