<?php

namespace App\Filament\Resources\MediaSources\Pages;

use App\Filament\Resources\MediaSources\MediaSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMediaSources extends ManageRecords
{
    protected static string $resource = MediaSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
