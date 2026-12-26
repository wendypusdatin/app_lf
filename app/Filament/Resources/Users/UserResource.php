<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Services\System\ModuleAccessRegistry;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string | UnitEnum | null $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Manajemen User & Hak Akses';

    protected static ?string $modelLabel = 'User';

    protected static ?int $navigationSort = 12;

    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas & Tingkatan Role Pengguna')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('email')
                            ->label('Alamat Email (Login)')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(150),

                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(8)
                            ->helperText('Kosongkan saat edit jika tidak ingin mengganti password.'),

                        Select::make('role')
                            ->label('Tingkatan Role')
                            ->options(User::availableRoles())
                            ->default(User::ROLE_USER)
                            ->required()
                            ->live()
                            ->rules([
                                fn (?User $record) => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                                    if (
                                        $record
                                        && $record->isSuperadmin()
                                        && $value !== User::ROLE_SUPERADMIN
                                        && User::activeSuperadminCount() <= 1
                                    ) {
                                        $fail('Tidak dapat menurunkan role karena ini adalah satu-satunya Superadmin aktif.');
                                    }
                                },
                            ]),

                        Toggle::make('is_active')
                            ->label('Status Akun Aktif (Bisa Login)')
                            ->default(true)
                            ->columnSpanFull()
                            ->rules([
                                fn (?User $record) => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                                    if (
                                        $record
                                        && $record->isSuperadmin()
                                        && ! $value
                                        && User::activeSuperadminCount() <= 1
                                    ) {
                                        $fail('Tidak dapat menonaktifkan satu-satunya Superadmin aktif.');
                                    }
                                },
                            ]),
                    ])
                    ->columns(2),

                Section::make('Hak Akses Modul & Menu Aplikasi')
                    ->description('Superadmin otomatis memiliki akses ke seluruh menu. Untuk Admin & User Biasa (default kosong), centang menu yang diizinkan di bawah.')
                    ->visible(fn (Get $get): bool => in_array($get('role'), [User::ROLE_ADMIN, User::ROLE_USER], true))
                    ->schema([
                        CheckboxList::make('allowed_modules')
                            ->label('Daftar Modul & Menu Terdeteksi Otomatis')
                            ->options(fn (): array => ModuleAccessRegistry::getFlatOptions())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(2)
                            ->default([]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Pengguna')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (User $record): string => $record->email),

                TextColumn::make('role')
                    ->label('Tingkatan Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        User::ROLE_SUPERADMIN => 'danger',
                        User::ROLE_ADMIN => 'warning',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        User::ROLE_SUPERADMIN => 'Superadmin',
                        User::ROLE_ADMIN => 'Admin',
                        default => 'User Biasa',
                    })
                    ->sortable(),

                TextColumn::make('allowed_modules')
                    ->label('Cakupan Akses Menu')
                    ->state(function (User $record): string {
                        if ($record->isSuperadmin()) {
                            return 'Semua Modul & Menu (Full Bypass)';
                        }

                        $count = is_array($record->allowed_modules) ? count($record->allowed_modules) : 0;

                        return $count === 0
                            ? '0 Menu (Belum Ada Akses)'
                            : "{$count} Menu Diizinkan";
                    })
                    ->badge()
                    ->color(fn (User $record): string => $record->isSuperadmin() ? 'success' : 'gray'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Filter Role')
                    ->options([
                        User::ROLE_SUPERADMIN => 'Superadmin',
                        User::ROLE_ADMIN => 'Admin',
                        User::ROLE_USER => 'User Biasa',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, User $record): void {
                        if ($record->id === auth()->id()) {
                            Notification::make()
                                ->title('Aksi Ditolak')
                                ->body('Anda tidak dapat menghapus akun Anda sendiri yang sedang login.')
                                ->danger()
                                ->send();
                            $action->cancel();
                            return;
                        }

                        if ($record->isSuperadmin() && User::activeSuperadminCount() <= 1) {
                            Notification::make()
                                ->title('Aksi Ditolak')
                                ->body('Sistem wajib memiliki minimal 1 akun Superadmin aktif.')
                                ->danger()
                                ->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
