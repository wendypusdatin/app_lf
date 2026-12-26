<?php

namespace App\Filament\Resources\AnalysisPromptTemplates;

use App\Filament\Resources\AnalysisPromptTemplates\Pages\ManageAnalysisPromptTemplates;
use App\Models\AnalysisPromptTemplate;
use App\Services\Gemini\PromptGeneratorService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class AnalysisPromptTemplateResource extends Resource
{
    protected static ?string $model = AnalysisPromptTemplate::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static string | UnitEnum | null $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Template Prompt AI';

    protected static ?string $modelLabel = 'Template Prompt AI';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        $defaults = AnalysisPromptTemplate::defaultTemplateForModule('media_policy');

        return $schema
            ->components([
                Section::make('1. Pilih Modul & Asisten Generator Prompt Otomatis')
                    ->description('Pilih target modul aplikasi, ketik arahan singkat Anda, lalu klik Susun Prompt Lengkap AI.')
                    ->headerActions([
                        Action::make('generatePromptWithAi')
                            ->label('Susun Prompt Lengkap AI')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->color('primary')
                            ->action(function (Get $get, Set $set, PromptGeneratorService $generator): void {
                                $idea = trim((string) $get('custom_idea'));
                                $module = (string) ($get('module_code') ?? 'general_custom');

                                if ($idea === '') {
                                    Notification::make()->title('Isi Arahan Terlebih Dahulu')->warning()->send();
                                    return;
                                }

                                try {
                                    $result = $generator->generateFromIdea($idea, $module);
                                    $set('system_instruction', $result['system_instruction']);
                                    $set('user_prompt_template', $result['user_prompt_template']);
                                    $set('placeholders_hint', $result['placeholders_hint']);

                                    Notification::make()->title('Prompt Lengkap Berhasil Disusun AI')->success()->send();
                                } catch (Throwable $e) {
                                    Notification::make()->title('Gagal Menyusun Prompt')->body($e->getMessage())->danger()->send();
                                }
                            }),
                    ])
                    ->schema([
                        Select::make('module_code')
                            ->label('Target Modul / Kebutuhan Aplikasi')
                            ->options(AnalysisPromptTemplate::availableModules())
                            ->default('media_policy')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $tpl = AnalysisPromptTemplate::defaultTemplateForModule((string) $state);
                                $set('system_instruction', $tpl['system_instruction']);
                                $set('user_prompt_template', $tpl['user_prompt_template']);
                                $set('placeholders_hint', $tpl['placeholders_hint']);
                                $set('temperature', $tpl['temperature']);
                            }),

                        Textarea::make('custom_idea')
                            ->label('Kata-Kata / Arahan Singkat Anda')
                            ->placeholder('Contoh untuk eKinerja: Buat laporan bulanan pekerjaan harian dari RHK saya dalam satu file utuh, lewati hari Sabtu dan Minggu, sertakan output dokumen tiap kegiatan.')
                            ->rows(2)
                            ->dehydrated(false),
                    ]),

                Section::make('2. Hasil Prompt Akhir (Siap Pakai)')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Template Prompt')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('temperature')
                            ->label('Temperature AI (0.00 - 1.00)')
                            ->numeric()
                            ->step(0.05)
                            ->minValue(0)
                            ->maxValue(1)
                            ->default(0.10)
                            ->required(),

                        TextInput::make('placeholders_hint')
                            ->label('Variabel Placeholder Aktif')
                            ->default($defaults['placeholders_hint'])
                            ->readOnly()
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Jadikan Template Aktif Utama pada Modul Ini')
                            ->default(true)
                            ->columnSpanFull(),

                        Textarea::make('system_instruction')
                            ->label('System Instruction (Peran Utama AI)')
                            ->required()
                            ->rows(3)
                            ->default($defaults['system_instruction'])
                            ->columnSpanFull(),

                        Textarea::make('user_prompt_template')
                            ->label('User Prompt Template (Instruksi Lengkap)')
                            ->required()
                            ->rows(11)
                            ->default($defaults['user_prompt_template'])
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Template')->searchable()->weight('bold'),
                TextColumn::make('module_code')
                    ->label('Modul')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'media_policy' => 'primary',
                        'ekinerja_bkn' => 'success',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => AnalysisPromptTemplate::availableModules()[$state] ?? $state),
                TextColumn::make('placeholders_hint')->label('Placeholder')->badge()->color('gray'),
                IconColumn::make('is_active')->label('Aktif')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('module_code')
                    ->label('Filter Modul')
                    ->options(AnalysisPromptTemplate::availableModules()),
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
            'index' => ManageAnalysisPromptTemplates::route('/'),
        ];
    }
}
