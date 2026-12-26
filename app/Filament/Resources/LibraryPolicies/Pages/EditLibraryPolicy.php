<?php

namespace App\Filament\Resources\LibraryPolicies\Pages;

use App\Filament\Resources\LibraryPolicies\LibraryPolicyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLibraryPolicy extends EditRecord
{
    protected static string $resource = LibraryPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
