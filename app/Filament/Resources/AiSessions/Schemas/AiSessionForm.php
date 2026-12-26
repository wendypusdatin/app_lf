<?php

namespace App\Filament\Resources\AiSessions\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class AiSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Sesi Percakapan')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Sesi')
                            ->required()
                            ->string()
                            ->minLength(2)
                            ->maxLength(200)
                            ->dehydrateStateUsing(fn (string $state): string => strip_tags(trim($state))),

                        Select::make('ai_template_id')
                            ->label('Template AI')
                            ->relationship('template', 'name', fn (Builder $query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        KeyValue::make('context_data')
                            ->label('Metadata Konteks (PostgreSQL JSONB)')
                            ->disabled()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
