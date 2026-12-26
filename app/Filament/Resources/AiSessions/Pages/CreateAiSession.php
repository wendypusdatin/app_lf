<?php

namespace App\Filament\Resources\AiSessions\Pages;

use App\Filament\Resources\AiSessions\AiSessionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAiSession extends CreateRecord
{
    protected static string $resource = AiSessionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
