<?php

namespace App\Filament\Resources\MonitoredArticles;

use App\Filament\Resources\MonitoredArticles\Pages\CreateMonitoredArticle;
use App\Filament\Resources\MonitoredArticles\Pages\EditMonitoredArticle;
use App\Filament\Resources\MonitoredArticles\Pages\ListMonitoredArticles;
use App\Filament\Resources\MonitoredArticles\Schemas\MonitoredArticleForm;
use App\Filament\Resources\MonitoredArticles\Tables\MonitoredArticlesTable;
use App\Models\MonitoredArticle;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MonitoredArticleResource extends Resource
{
    protected static ?string $model = MonitoredArticle::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string | UnitEnum | null $navigationGroup = 'Media & Policy Intelligence';

    protected static ?string $navigationLabel = 'Monitoring & Analisis Berita';

    protected static ?string $modelLabel = 'Artikel Monitoring';

    protected static ?string $pluralModelLabel = 'Monitoring & Analisis Berita';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return MonitoredArticleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonitoredArticlesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMonitoredArticles::route('/'),
            'create' => CreateMonitoredArticle::route('/create'),
            'edit' => EditMonitoredArticle::route('/{record}/edit'),
        ];
    }
}
