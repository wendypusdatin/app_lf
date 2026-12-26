<?php

namespace App\Filament\Resources\PolicyTopics\Pages;

use App\Filament\Resources\PolicyTopics\PolicyTopicResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePolicyTopics extends ManageRecords
{
    protected static string $resource = PolicyTopicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
