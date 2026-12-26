<?php

namespace App\Filament\Resources\AiSessions\Pages;

use App\Filament\Resources\AiSessions\AiSessionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAiSession extends EditRecord
{
    protected static string $resource = AiSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
