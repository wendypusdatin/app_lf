<?php

namespace App\Filament\Resources\PolicyTopics;

use App\Filament\Resources\PolicyTopics\Pages\ManagePolicyTopics;
use App\Models\PolicyTopic;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PolicyTopicResource extends Resource
{
    protected static ?string $model = PolicyTopic::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTag;

    protected static string | UnitEnum | null $navigationGroup = 'Media & Policy Intelligence';

    protected static ?string $navigationLabel = 'Master Fokus Kebijakan';

    protected static ?string $modelLabel = 'Fokus Kebijakan';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Definisi Topik / Aspek Kebijakan Dinamis')
                    ->description('Tambahkan fokus pemantauan kebijakan baru (Kemensos atau Pemerintah Umum) tanpa mengubah kode program.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Fokus Kebijakan')
                            ->placeholder('Contoh: Akurasi Data DTKS & DTSEN')
                            ->required()
                            ->string()
                            ->minLength(3)
                            ->maxLength(150)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state, '_')))
                            ->dehydrateStateUsing(fn (string $state): string => strip_tags(trim($state))),

                        TextInput::make('slug')
                            ->label('Kode Slug (Otomatis)')
                            ->required()
                            ->string()
                            ->maxLength(160)
                            ->unique(PolicyTopic::class, 'slug', ignoreRecord: true),

                        Select::make('scope')
                            ->label('Cakupan Instansi')
                            ->options([
                                'kemensos' => 'Khusus Kementerian Sosial (Kemensos)',
                                'general_gov' => 'Kebijakan Pemerintah Umum',
                            ])
                            ->default('kemensos')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Aktif Dipantau AI')
                            ->default(true)
                            ->required(),

                        Textarea::make('description')
                            ->label('Kata Kunci / Kriteria Deteksi AI')
                            ->placeholder('Jelaskan ciri berita yang masuk ke fokus ini agar Gemini AI semakin akurat...')
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull()
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state ? strip_tags(trim($state)) : null),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Fokus Kebijakan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('scope')
                    ->label('Cakupan')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'kemensos' ? 'primary' : 'warning')
                    ->formatStateUsing(fn (string $state): string => $state === 'kemensos' ? 'Khusus Kemensos' : 'Pemerintah Umum')
                    ->sortable(),

                TextColumn::make('articles_count')
                    ->label('Jumlah Artikel')
                    ->counts('articles')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('scope')
                    ->label('Cakupan')
                    ->options([
                        'kemensos' => 'Khusus Kemensos',
                        'general_gov' => 'Pemerintah Umum',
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
            'index' => ManagePolicyTopics::route('/'),
        ];
    }
}
