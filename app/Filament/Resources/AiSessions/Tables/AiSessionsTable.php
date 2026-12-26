<?php

namespace App\Filament\Resources\AiSessions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AiSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Sesi')
                    ->searchable()
                    ->sortable()
                    ->limit(55)
                    ->weight('bold'),

                TextColumn::make('template.name')
                    ->label('Template')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Default Gemini'),

                TextColumn::make('messages_count')
                    ->label('Jumlah Pesan')
                    ->counts('messages')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Aktivitas Terakhir')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ai_template_id')
                    ->label('Filter Template')
                    ->relationship('template', 'name'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Buka & Lihat Pesan'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
