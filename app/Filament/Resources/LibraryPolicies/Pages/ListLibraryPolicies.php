<?php

namespace App\Filament\Resources\LibraryPolicies\Pages;

use App\Filament\Resources\LibraryPolicies\LibraryPolicyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLibraryPolicies extends ListRecords
{
    protected static string $resource = LibraryPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
