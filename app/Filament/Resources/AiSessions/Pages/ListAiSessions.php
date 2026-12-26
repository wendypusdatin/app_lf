<?php

namespace App\Filament\Resources\AiSessions\Pages;

use App\Filament\Resources\AiSessions\AiSessionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAiSessions extends ListRecords
{
    protected static string $resource = AiSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
