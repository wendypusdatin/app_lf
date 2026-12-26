<?php

namespace App\Filament\Resources\LibraryPolicies;

use App\Filament\Resources\LibraryPolicies\Pages\CreateLibraryPolicy;
use App\Filament\Resources\LibraryPolicies\Pages\EditLibraryPolicy;
use App\Filament\Resources\LibraryPolicies\Pages\ListLibraryPolicies;
use App\Filament\Resources\LibraryPolicies\Schemas\LibraryPolicyForm;
use App\Filament\Resources\LibraryPolicies\Tables\LibraryPoliciesTable;
use App\Models\LibraryPolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LibraryPolicyResource extends Resource
{
    protected static ?string $model = LibraryPolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return LibraryPolicyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LibraryPoliciesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLibraryPolicies::route('/'),
            'create' => CreateLibraryPolicy::route('/create'),
            'edit' => EditLibraryPolicy::route('/{record}/edit'),
        ];
    }
}
