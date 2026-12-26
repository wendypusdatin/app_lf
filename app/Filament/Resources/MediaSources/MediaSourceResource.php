<?php

namespace App\Filament\Resources\MediaSources;

use App\Filament\Resources\MediaSources\Pages\ManageMediaSources;
use App\Models\MediaSource;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MediaSourceResource extends Resource
{
    protected static ?string $model = MediaSource::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string | UnitEnum | null $navigationGroup = 'Media & Policy Intelligence';

    protected static ?string $navigationLabel = 'Sumber Media & Tren';

    protected static ?string $modelLabel = 'Sumber Media';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konfigurasi Sumber Monitoring')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Media / Kanal')
                            ->placeholder('Contoh: Kompas Nasional / X Trending / Google Trends ID')
                            ->required()
                            ->string()
                            ->minLength(3)
                            ->maxLength(150)
                            ->dehydrateStateUsing(fn (string $state): string => strip_tags(trim($state))),

                        Select::make('source_type')
                            ->label('Tipe Sumber')
                            ->options([
                                'web_url' => 'Portal Berita (Web URL)',
                                'rss' => 'RSS Feed Berita',
                                'social_media' => 'Sosial Media (X / TikTok / IG)',
                                'google_trends' => 'Google Trends',
                            ])
                            ->default('web_url')
                            ->required(),

                        TextInput::make('url')
                            ->label('URL Kanal / Feed')
                            ->placeholder('https://...')
                            ->url()
                            ->maxLength(500)
                            ->nullable()
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Aktif Dipantau')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Sumber')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('source_type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'rss' => 'warning',
                        'social_media' => 'info',
                        'google_trends' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'web_url' => 'Portal Berita',
                        'rss' => 'RSS Feed',
                        'social_media' => 'Sosial Media',
                        'google_trends' => 'Google Trends',
                        default => $state,
                    }),

                TextColumn::make('articles_count')
                    ->label('Total Artikel')
                    ->counts('articles')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('source_type')
                    ->label('Tipe Sumber')
                    ->options([
                        'web_url' => 'Portal Berita',
                        'rss' => 'RSS Feed',
                        'social_media' => 'Sosial Media',
                        'google_trends' => 'Google Trends',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMediaSources::route('/'),
        ];
    }
}
