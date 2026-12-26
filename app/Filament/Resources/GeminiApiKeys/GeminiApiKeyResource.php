<?php

namespace App\Filament\Resources\GeminiApiKeys;

use App\Filament\Resources\GeminiApiKeys\Pages;
use App\Models\GeminiApiKey;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;
use Throwable;
use UnitEnum;

class GeminiApiKeyResource extends Resource
{
    protected static ?string $model = GeminiApiKey::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedKey;
    protected static string | UnitEnum | null $navigationGroup = 'Pengaturan Sistem';
    protected static ?string $navigationLabel = 'Manajemen API Key Gemini';
    protected static ?string $modelLabel = 'API Key Gemini';
    protected static ?string $pluralModelLabel = 'Pool API Key Gemini';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Label / Nama Akun')
                    ->placeholder('Contoh: Akun Google #1')
                    ->required()
                    ->maxLength(100),

                TextInput::make('account_email')
                    ->label('Email Akun Google (Opsional)')
                    ->email()
                    ->placeholder('nama.akun@gmail.com')
                    ->maxLength(150),

                TextInput::make('api_key')
                    ->label('Gemini API Key (AIza...)')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText('Ambil dari Google AI Studio. Sistem otomatis membagi beban secara merata ke seluruh akun.'),

                TextInput::make('daily_quota_limit')
                    ->label('Batas Kuota Harian (Request/Hari)')
                    ->numeric()
                    ->default(20)
                    ->minValue(1)
                    ->maxValue(10000)
                    ->required()
                    ->helperText('Jika pemakaian hari ini mencapai batas ini, sistem otomatis pindah ke akun berikutnya.'),

                TextInput::make('priority')
                    ->label('Urutan Prioritas (Tie-Breaker)')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->required()
                    ->helperText('Dipakai jika sisa kuota antar akun sama.'),

                Toggle::make('is_active')
                    ->label('Aktifkan Token Ini')
                    ->default(true),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'asc')
            ->headerActions([
                Action::make('reset_all_quotas')
                    ->label('Reset Kuota & Error Hari Ini')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        GeminiApiKey::query()->update([
                            'daily_used' => 0,
                            'quota_date' => now()->toDateString(),
                            'cooldown_until' => null,
                            'last_error' => null,
                        ]);

                        Notification::make()
                            ->title('Seluruh Kuota Harian & Status Error Direset')
                            ->body('Semua akun kembali memiliki sisa kuota penuh dan siap digunakan.')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('priority')
                    ->label('#')
                    ->sortable()
                    ->badge(),

                TextColumn::make('name')
                    ->label('Label Akun')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('masked_key')
                    ->label('API Key')
                    ->fontFamily('mono'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                TextColumn::make('daily_quota_limit')
                    ->label('Kuota / Hari')
                    ->numeric()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('effective_daily_used')
                    ->label('Terpakai')
                    ->numeric()
                    ->badge()
                    ->color('info'),

                TextColumn::make('remaining_quota')
                    ->label('Sisa Kuota')
                    ->numeric()
                    ->badge()
                    ->color(function (GeminiApiKey $record): string {
                        $rem = $record->remaining_quota;
                        if ($rem <= 0) {
                            return 'danger';
                        }
                        if ($rem <= 5) {
                            return 'warning';
                        }

                        return 'success';
                    }),

                TextColumn::make('status_label')
                    ->label('Status')
                    ->badge()
                    ->color(fn (GeminiApiKey $record): string => $record->status_color),

                TextColumn::make('usage_count')
                    ->label('Total Pakai')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('last_used_at')
                    ->label('Terakhir Dipakai')
                    ->since()
                    ->placeholder('Belum pernah')
                    ->toggleable(),

                TextColumn::make('last_error')
                    ->label('Catatan Error Terakhir')
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 280px; max-width: 420px; white-space: normal; word-break: break-word;'])
                    ->placeholder('Normal (Tidak ada error)'),
            ])
            ->recordActions([
                Action::make('test_token')
                    ->label('Test Token')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (GeminiApiKey $record): void {
                        try {
                            $model = str_replace('models/', '', trim((string) (config('gemini.primary_model') ?: env('GEMINI_MODEL', 'gemini-3.5-flash-lite'))));
                            $host = implode('.', ['generativelanguage', 'googleapis', 'com']);
                            $url = "https://{$host}/v1beta/models/{$model}:generateContent";

                            $res = Http::connectTimeout(10)->timeout(20)
                                ->withHeaders([
                                    'x-goog-api-key' => (string) $record->api_key,
                                    'Content-Type' => 'application/json',
                                ])
                                ->post($url, [
                                    'contents' => [['role' => 'user', 'parts' => [['text' => 'Balas dengan kata: OK']]]],
                                ]);

                            if ($res->successful()) {
                                $record->update(['cooldown_until' => null, 'last_error' => null]);
                                Notification::make()
                                    ->title("Token '{$record->name}' Valid & Siap Pakai ({$model})!")
                                    ->success()
                                    ->send();
                            } else {
                                $msg = (string) ($res->json('error.message') ?? 'HTTP ' . $res->status());
                                $record->update(['last_error' => $msg]);
                                Notification::make()
                                    ->title('Token Gagal Terhubung')
                                    ->body($msg)
                                    ->danger()
                                    ->send();
                            }
                        } catch (Throwable $e) {
                            Notification::make()->title('Error Koneksi')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('reset_cooldown')
                    ->label('Reset')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (GeminiApiKey $record): bool => $record->cooldown_until !== null || filled($record->last_error) || $record->effective_daily_used > 0)
                    ->action(function (GeminiApiKey $record): void {
                        $record->update([
                            'daily_used' => 0,
                            'quota_date' => now()->toDateString(),
                            'cooldown_until' => null,
                            'last_error' => null,
                        ]);
                        Notification::make()->title('Kuota & Status Token Direset')->success()->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageGeminiApiKeys::route('/'),
        ];
    }
}
