<?php

namespace App\Filament\Resources\MonitoredArticles\Pages;

use App\Filament\Resources\MonitoredArticles\MonitoredArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMonitoredArticle extends CreateRecord
{
    protected static string $resource = MonitoredArticleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
