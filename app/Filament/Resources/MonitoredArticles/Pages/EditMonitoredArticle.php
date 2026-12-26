<?php

namespace App\Filament\Resources\MonitoredArticles\Pages;

use App\Filament\Resources\MonitoredArticles\MonitoredArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMonitoredArticle extends EditRecord
{
    protected static string $resource = MonitoredArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
