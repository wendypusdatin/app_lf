<?php

namespace App\Filament\Resources\AiSessions\RelationManagers;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Riwayat Pesan Percakapan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('role')
                    ->label('Pengirim')
                    ->disabled(),

                Textarea::make('content')
                    ->label('Isi Pesan')
                    ->rows(8)
                    ->disabled()
                    ->columnSpanFull(),

                KeyValue::make('metadata')
                    ->label('Metadata Token & Model')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('content')
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'user' => 'info',
                        'model' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'user' => 'User',
                        'model' => 'Gemini AI',
                        default => ucfirst($state),
                    }),

                TextColumn::make('content')
                    ->label('Isi Pesan')
                    ->wrap()
                    ->lineClamp(4)
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail'),
                DeleteAction::make(),
            ]);
    }
}
