<?php /* > */

namespace App\Filament\Resources\AiTemplates;

use App\Filament\Resources\AiTemplates\Pages\CreateAiTemplate;
use App\Filament\Resources\AiTemplates\Pages\EditAiTemplate;
use App\Filament\Resources\AiTemplates\Pages\ManageAiTemplates;
use App\Filament\Resources\AiTemplates\Pages\RunAiTemplate;
use App\Filament\Resources\AiTemplates\Schemas\AiTemplateZone1Identity;
use App\Filament\Resources\AiTemplates\Schemas\AiTemplateZone2Variables;
use App\Filament\Resources\AiTemplates\Schemas\AiTemplateZone3Output;
use App\Filament\Resources\AiTemplates\Tables\AiTemplatesTable;
use App\Models\AiTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AiTemplateResource extends Resource
{
    protected static ?string $model = AiTemplate::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Gemini AI';

    protected static ?string $navigationLabel = 'Template Prompt AI';

    protected static ?string $modelLabel = 'Template AI';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                AiTemplateZone1Identity::make(),
                AiTemplateZone2Variables::make(),
                ...AiTemplateZone3Output::make(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return AiTemplatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAiTemplates::route('/'),
            'create' => CreateAiTemplate::route('/create'),
            'edit' => EditAiTemplate::route('/{record}/edit'),
            'run' => RunAiTemplate::route('/{record}/run'),
        ];
    }
}
