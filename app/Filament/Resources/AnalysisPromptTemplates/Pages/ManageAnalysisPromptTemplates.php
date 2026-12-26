<?php

namespace App\Filament\Resources\AnalysisPromptTemplates\Pages;

use App\Filament\Resources\AnalysisPromptTemplates\AnalysisPromptTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAnalysisPromptTemplates extends ManageRecords
{
    protected static string $resource = AnalysisPromptTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
