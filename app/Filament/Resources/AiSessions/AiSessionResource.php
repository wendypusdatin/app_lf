<?php

namespace App\Filament\Resources\AiSessions;

use App\Filament\Resources\AiSessions\Pages\CreateAiSession;
use App\Filament\Resources\AiSessions\Pages\EditAiSession;
use App\Filament\Resources\AiSessions\Pages\ListAiSessions;
use App\Filament\Resources\AiSessions\RelationManagers\MessagesRelationManager;
use App\Filament\Resources\AiSessions\Schemas\AiSessionForm;
use App\Filament\Resources\AiSessions\Tables\AiSessionsTable;
use App\Models\AiSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AiSessionResource extends Resource
{
    protected static ?string $model = AiSession::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Gemini AI';

    protected static ?string $navigationLabel = 'Riwayat Sesi AI';

    protected static ?string $modelLabel = 'Sesi Percakapan AI';

    protected static ?int $navigationSort = 2;

    /**
     * Pembatasan Query Builder (Anti-IDOR): User hanya melihat sesi miliknya sendiri.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return AiSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AiSessionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiSessions::route('/'),
            'create' => CreateAiSession::route('/create'),
            'edit' => EditAiSession::route('/{record}/edit'),
        ];
    }
}
